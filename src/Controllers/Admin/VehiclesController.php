<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\VehicleModel;
use App\Models\AdminDashboardModel;
use PDOException;
use App\Support\Controller;
use App\Support\Request;

final class VehiclesController extends Controller
{
    public function show(): void
    {
        require_once APP_ROOT . '/includes/auth.php';
        require_role('admin');

        $vehicleModel = new VehicleModel();
        $stats = (new AdminDashboardModel())->navigationStats();
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $action = input_string($_POST, 'action') ?? '';
            if ($action !== 'delete_vehicle') {
                http_response_code(400);
                $error = 'Unknown action.';
            } else {
                $vehicleId = Request::positiveInt($_POST, 'vehicle_id');
                if ($vehicleId === false) {
                    http_response_code(422);
                    $error = 'Select a valid vehicle.';
                } else {
                    try {
                        if ($vehicleModel->deleteForAdmin($vehicleId) === 1) {
                            set_flash('Vehicle deleted. Its completed or canceled bookings were also deleted.');
                            redirect(app_base_path() . 'admin/vehicles.php');
                        }
                        if (!$vehicleModel->existsForAdmin($vehicleId)) {
                            http_response_code(404);
                            $error = 'That vehicle no longer exists.';
                        } else {
                            $activeBookingCount = $vehicleModel->activeBookingCount($vehicleId);
                            if ($activeBookingCount > 0) {
                                http_response_code(409);
                                $error = 'This vehicle cannot be deleted because it has '
                                    . $activeBookingCount
                                    . ($activeBookingCount === 1 ? ' booking that is' : ' bookings that are')
                                    . ' neither canceled nor completed. Cancel or complete them first.';
                            } else {
                                http_response_code(409);
                                $error = 'The vehicle could not be deleted because its bookings changed. Refresh and try again.';
                            }
                        }
                    } catch (PDOException $exception) {
                        error_log('Admin vehicle deletion failed: ' . $exception->getMessage());
                        http_response_code(500);
                        $error = 'We could not delete that vehicle. Please try again later.';
                    }
                }
            }
        }
        $sortOptions = ['newest', 'earliest'];
        $search = Request::searchTerm($_GET);
        $sort = Request::choice($_GET, 'sort', $sortOptions, 'newest');
        $vehicles = $vehicleModel->forAdmin($search, $sort);
        $flash = take_flash();
        $searchSortConfig = [
            'search_id' => 'vehicle-search',
            'search_label' => 'Search plate, owner, type, or customer',
            'sort_id' => 'vehicle-sort',
            'sort_label' => 'Sort by date added',
            'sort_options' => [
                'newest' => 'Newest first',
                'earliest' => 'Earliest first',
            ],
        ];
        $title = 'View vehicles';

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('admin/vehicles', $viewData);
    }
}
