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

        $sortOptions = ['name', 'price_asc', 'price_desc'];
        $search = Request::searchTerm($_GET);
        $sort = Request::choice($_GET, 'sort', $sortOptions, 'name');
        $promptLabels = ['name' => 'Service name'];
        $requestedFilterBy = input_string($_GET, 'filter_by') ?? '';
        $filterValue = trim(input_string($_GET, 'filter_value') ?? '');
        $filterBy = '';
        $filterPromptError = '';
        if ($requestedFilterBy !== '') {
            if (!isset($promptLabels[$requestedFilterBy]) || $requestedFilterBy !== $sort) {
                $filterPromptError = 'Choose a matching service sort option.';
            } elseif (!valid_text_length($filterValue, 3, 254)) {
                $filterPromptError = 'Enter at least 3 characters to filter services.';
            } else {
                $filterBy = $requestedFilterBy;
            }
        }
        if ($filterPromptError !== '') {
            $filterValue = '';
        }
        $showFilterPrompt = $requestedFilterBy !== '' && isset($promptLabels[$sort]) && $filterBy === '';
        $promptFilterBy = $showFilterPrompt ? $sort : $filterBy;
        $services = $serviceModel->forAdmin($search, $sort, $filterBy === '' ? '' : $filterValue);
        $searchSortConfig = [
            'search_id' => 'service-search',
            'search_label' => 'Search by name',
            'sort_id' => 'service-sort',
            'sort_options' => [
                'name' => 'Name',
                'price_asc' => 'Price: low to high',
                'price_desc' => 'Price: high to low',
            ],
            'sort_prompt_target' => 'service-name-filter-trigger',
            'sort_prompt_options' => [
                'name' => [
                    'label' => 'Service name',
                    'placeholder' => 'Enter a service name',
                ],
            ],
        ];
        $clearSortFilterUrl = '?' . http_build_query(['search' => $search, 'sort' => 'name']);
        $flash = take_flash();
        $title = 'Manage services';

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('admin/services', $viewData);
    }
}
