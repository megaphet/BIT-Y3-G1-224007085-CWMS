<?php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Models\VehicleModel;
use App\Models\CustomerDashboardModel;
use PDOException;
use App\Support\Controller;
use App\Support\Request;

final class VehiclesController extends Controller
{
    public function show(): void
    {
        require_once APP_ROOT . '/includes/auth.php';
        require_role('customer');

        $userId = (int) $_SESSION['user_id'];
        $customerNavCounts = (new CustomerDashboardModel())->navigationCounts($userId);
        $username = (string) $_SESSION['username'];
        $vehicleModel = new VehicleModel();
        $vehicleTypes = ['Sedan', 'SUV', 'Hatchback', 'Coupe', 'Wagon', 'Van', 'Pickup', 'Truck', 'Motorcycle', 'Bus'];
        $plate = '';
        $owner = $username;
        $lastPhone = $vehicleModel->lastPhone($userId);
        $phone = $lastPhone === false ? '' : (string) $lastPhone;
        $vehicleType = '';
        $error = '';
        $showVehicleModal = false;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $action = input_string($_POST, 'action') ?? '';
            if ($action !== 'add_vehicle') {
                http_response_code(400);
                $error = 'Unknown action.';
            } else {
                $showVehicleModal = true;
                $plate = strtoupper(trim(input_string($_POST, 'plate_no') ?? ''));
                $owner = trim(input_string($_POST, 'owner_name') ?? '');
                $phone = trim(input_string($_POST, 'phone') ?? '');
                $vehicleType = trim(input_string($_POST, 'type') ?? '');
                if (
                    !valid_text_length($plate, 3, 20) || !valid_text_length($owner, 3, 100) ||
                    !preg_match('/\A(?=(?:[^0-9]*[0-9]){3})[0-9+().\s-]{3,20}\z/u', $phone) ||
                    !\in_array($vehicleType, $vehicleTypes, true)
                ) {
                    $error = 'Enter a valid plate, owner name, phone number, and vehicle type.';
                } else {
                    try {
                        $vehicleModel->create($userId, $plate, $owner, $phone, $vehicleType);
                        set_flash('Vehicle added to your account.');
                        redirect(app_base_path() . 'customer/vehicles.php');
                    } catch (PDOException $exception) {
                        error_log('Customer vehicle creation failed: ' . $exception->getMessage());
                        $sqlState = isset($exception->errorInfo[0]) ? (string) $exception->errorInfo[0] : '';
                        if ($sqlState === '23000') {
                            http_response_code(409);
                            $error = 'A vehicle with that plate number is already registered.';
                        } else {
                            http_response_code(500);
                            $error = 'We could not add that vehicle. Please try again later.';
                        }
                    }
                }
            }
        }

        $sortOptions = ['newest', 'plate', 'type'];
        $type = Request::searchTerm($_GET, 'type', 3, 50);
        $search = Request::searchTerm($_GET);
        $sort = Request::choice($_GET, 'sort', $sortOptions, 'newest');
        $promptLabels = [
            'plate' => 'Plate number',
            'type' => 'Vehicle type',
        ];
        $requestedFilterBy = input_string($_GET, 'filter_by') ?? '';
        $filterValue = trim(input_string($_GET, 'filter_value') ?? '');
        $filterBy = '';
        $filterPromptError = '';
        if ($requestedFilterBy !== '') {
            if (!isset($promptLabels[$requestedFilterBy]) || $requestedFilterBy !== $sort) {
                $filterPromptError = 'Choose a matching vehicle sort option.';
            } elseif (!valid_text_length($filterValue, 3, 254)) {
                $filterPromptError = 'Enter at least 3 characters to filter vehicles.';
            } else {
                $filterBy = $requestedFilterBy;
            }
        }
        if ($filterPromptError !== '') {
            $filterValue = '';
        }
        $showFilterPrompt = $requestedFilterBy !== '' && isset($promptLabels[$sort]) && $filterBy === '';
        $promptFilterBy = $showFilterPrompt ? $sort : $filterBy;

        $vehicles = $vehicleModel->forCustomer($userId, $type, $search, $sort, $filterBy, $filterValue);
        $clearSortFilterUrl = '?' . http_build_query([
            'type' => $type,
            'search' => $search,
            'sort' => 'newest',
        ]);
        $flash = take_flash();

        $title = 'My vehicles';

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('customer/vehicles', $viewData);
    }
}
