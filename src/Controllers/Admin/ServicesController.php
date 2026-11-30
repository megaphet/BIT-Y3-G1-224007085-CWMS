<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\ServiceModel;
use App\Models\AdminDashboardModel;
use PDOException;
use App\Support\Controller;
use App\Support\Request;

final class ServicesController extends Controller
{
    public function show(): void
    {
        require_once APP_ROOT . '/includes/auth.php';
        require_role('admin');

        $error = '';
        $serviceModel = new ServiceModel();
        $stats = (new AdminDashboardModel())->navigationStats();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $action = input_string($_POST, 'action') ?? '';
            try {
                if ($action === 'add_service' || $action === 'update_service') {
                    $serviceId = Request::positiveInt($_POST, 'service_id');
                    $name = trim(input_string($_POST, 'name') ?? '');
                    $price = trim(input_string($_POST, 'price') ?? '');
                    $duration = Request::positiveInt($_POST, 'duration_minutes');
                    $invalidServiceId = $serviceId === false;
                    $invalidService = $action === 'update_service' && $invalidServiceId;
                    if (
                        $invalidService ||
                        !valid_text_length($name, 3, 100) ||
                        !preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/', $price) ||
                        $duration === false || $duration > 1440
                    ) {
                        $error = 'Enter a service name of at least 3 characters, a non-negative price (up to 2 decimals), and a duration from 1 to 1440 minutes.';
                    } elseif ($action === 'add_service') {
                        $serviceModel->create($name, $price, $duration);
                        set_flash('Service added.');
                        redirect(app_base_path() . 'admin/services.php');
                    } else {
                        $updated = $serviceModel->update($serviceId, $name, $price, $duration);
                        if ($updated === 0 && !$serviceModel->exists($serviceId)) {
                            $error = 'The service no longer exists.';
                        } else {
                            set_flash('Service updated.');
                            redirect(app_base_path() . 'admin/services.php');
                        }
                    }
                } elseif ($action === 'delete_service') {
                    $serviceId = Request::positiveInt($_POST, 'service_id');
                    if ($serviceId === false) {
                        $error = 'Select a valid service.';
                    } else {
                        if ($serviceModel->hasBookings($serviceId)) {
                            $error = 'This service cannot be deleted because it has bookings.';
                        } else {
                            $deleted = $serviceModel->delete($serviceId);
                            set_flash($deleted === 1 ? 'Service deleted.' : 'The service no longer exists.');
                            redirect(app_base_path() . 'admin/services.php');
                        }
                    }
                } else {
                    http_response_code(400);
                    $error = 'Unknown action.';
                }
            } catch (PDOException $exception) {
                error_log('Admin services operation failed: ' . $exception->getMessage());
                $sqlState = isset($exception->errorInfo[0]) ? (string) $exception->errorInfo[0] : '';
                if ($sqlState === '23000') {
                    http_response_code(409);
                    $error = 'This service cannot be deleted because it has bookings.';
                } else {
                    http_response_code(500);
                    $error = 'We could not complete that request. Please try again later.';
                }
            }
        }

        $sortOptions = [
            'maturity_desc',
            'maturity_asc',
            'price_desc',
            'price_asc',
            'requests_desc',
            'requests_asc',
        ];
        $search = Request::searchTerm($_GET);
        $sort = Request::choice($_GET, 'sort', $sortOptions, 'maturity_desc');
        $services = $serviceModel->forAdmin($search, $sort);
        $searchSortConfig = [
            'search_id' => 'service-search',
            'search_label' => 'Search by name',
            'sort_id' => 'service-sort',
            'sort_options' => [
                'maturity_desc' => 'When added: Latest first',
                'maturity_asc' => 'When added: Earliest first',
                'price_desc' => 'Price: Highest first',
                'price_asc' => 'Price: Lowest first',
                'requests_desc' => 'Request count: Highest first',
                'requests_asc' => 'Request count: Lowest first',
            ],
        ];
        $flash = take_flash();
        $title = 'Manage services';

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('admin/services', $viewData);
    }
}
