<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use DateTimeImmutable;
use App\Models\BookingModel;
use App\Models\AdminDashboardModel;
use PDOException;
use App\Support\Controller;
use App\Support\Request;

final class BookingsController extends Controller
{
    public function show(): void
    {
        require_once APP_ROOT . '/includes/auth.php';
        require_role('admin');

        $bookingModel = new BookingModel();
        $stats = (new AdminDashboardModel())->navigationStats();
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $action = input_string($_POST, 'action') ?? '';
            try {
                if ($action === 'add_booking') {
                    $vehicleId = Request::positiveInt($_POST, 'vehicle_id');
                    $serviceId = Request::positiveInt($_POST, 'service_id');
                    $timeInput = trim(input_string($_POST, 'booking_time') ?? '');
                    $time = Request::localDateTime($_POST, 'booking_time');
                    if (
                        $vehicleId === false || $serviceId === false ||
                        !$time || $time->format('Y-m-d\TH:i') !== $timeInput ||
                        $time <= new DateTimeImmutable()
                    ) {
                        $error = 'Choose a vehicle, a service, and a future appointment time.';
                    } else {
                        if (!$bookingModel->createAsAdmin(
                            $vehicleId,
                            $serviceId,
                            $time->format('Y-m-d H:i:s')
                        )) {
                            $error = 'The selected vehicle or service is no longer available.';
                        } else {
                            set_flash('Booking created.');
                            redirect(app_base_path() . 'admin/bookings.php');
                        }
                    }
                } elseif ($action === 'update_booking_status') {
                    $bookingId = Request::positiveInt($_POST, 'booking_id');
                    $status = input_string($_POST, 'status') ?? '';
                    $allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
                    if ($bookingId === false || !\in_array($status, $allowedStatuses, true)) {
                        $error = 'Choose a valid booking status.';
                    } else {
                        $currentStatus = $bookingModel->currentStatus($bookingId);
                        if ($currentStatus === false) {
                            $error = 'The booking no longer exists.';
                        } else {
                            $returnStatus = Request::choice($_POST, 'filter_status', $allowedStatuses, '');
                            $returnSearch = Request::searchTerm($_POST);
                            $returnSort = Request::choice(
                                $_POST,
                                'sort',
                                ['schedule_asc', 'schedule_desc', 'status'],
                                'schedule_desc'
                            );
                            $returnUrl = app_base_path() . 'admin/bookings.php?' . http_build_query([
                                'status' => $returnStatus,
                                'search' => $returnSearch,
                                'sort' => $returnSort,
                            ]) . '#bookings';
                            if ($currentStatus === $status) {
                                set_flash('Booking status is unchanged.');
                                redirect($returnUrl);
                            }
                            if ($bookingModel->updateStatus($bookingId, $status) !== 1) {
                                $error = 'The booking status changed before it could be saved. Refresh and try again.';
                            } else {
                                set_flash('Booking status updated.');
                                redirect($returnUrl);
                            }
                        }
                    }
                } elseif ($action === 'update_booking') {
                    $bookingId = Request::positiveInt($_POST, 'booking_id');
                    $status = input_string($_POST, 'status') ?? '';
                    $timeInput = trim(input_string($_POST, 'booking_time') ?? '');
                    $time = Request::localDateTime($_POST, 'booking_time');
                    $allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
                    if (
                        $bookingId === false || !\in_array($status, $allowedStatuses, true) ||
                        !$time || $time->format('Y-m-d\TH:i') !== $timeInput
                    ) {
                        $error = 'Choose a valid booking status and a future appointment time.';
                    } else {
                        $currentTime = $bookingModel->currentTime($bookingId);
                        if ($currentTime === false) {
                            $error = 'The booking no longer exists.';
                        } else {
                            $currentDate = new DateTimeImmutable((string) $currentTime);
                            $currentTimeInput = $currentDate->format('Y-m-d\TH:i');
                            if ($timeInput !== $currentTimeInput && $time <= new DateTimeImmutable()) {
                                $error = 'A changed appointment time must be in the future.';
                            } else {
                                $bookingTime = $timeInput === $currentTimeInput
                                    ? (string) $currentTime
                                    : $time->format('Y-m-d H:i:s');
                                $bookingModel->updateStatusAndTime($bookingId, $status, $bookingTime);
                                set_flash('Booking updated.');
                                redirect(app_base_path() . 'admin/bookings.php');
                            }
                        }
                    }
                } elseif ($action === 'delete_booking') {
                    $bookingId = Request::positiveInt($_POST, 'booking_id');
                    if ($bookingId === false) {
                        $error = 'Select a valid booking.';
                    } else {
                        $deleted = $bookingModel->delete($bookingId);
                        set_flash($deleted === 1 ? 'Booking deleted.' : 'The booking no longer exists.');
                        redirect(app_base_path() . 'admin/bookings.php');
                    }
                } else {
                    http_response_code(400);
                    $error = 'Unknown action.';
                }
            } catch (PDOException $exception) {
                error_log('Admin bookings operation failed: ' . $exception->getMessage());
                http_response_code(500);
                $error = 'We could not complete that request. Please try again later.';
            }
        }

        $allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
        $status = Request::choice($_GET, 'status', $allowedStatuses, '');
        $statusCounts = array_fill_keys($allowedStatuses, 0);
        foreach ($bookingModel->statusCounts() as $statusCount) {
            $statusCounts[$statusCount['status']] = (int) $statusCount['booking_count'];
        }
        $statusOptions = ['' => 'All statuses (' . array_sum($statusCounts) . ')'];
        foreach ($allowedStatuses as $bookingStatus) {
            $statusOptions[$bookingStatus] = ucfirst($bookingStatus) . ' (' . $statusCounts[$bookingStatus] . ')';
        }
        $sortOptions = ['schedule_asc', 'schedule_desc', 'status'];
        $search = Request::searchTerm($_GET);
        $sort = Request::choice($_GET, 'sort', $sortOptions, 'schedule_desc');
        $bookings = $bookingModel->forAdmin($status, $search, $sort);
        $searchSortConfig = [
            'search_id' => 'booking-search',
            'search_label' => 'Search customer, plate, or service',
            'sort_id' => 'booking-sort',
            'sort_options' => [
                'schedule_desc' => 'Newest schedule first',
                'schedule_asc' => 'Earliest schedule first',
                'status' => 'Status',
            ],
            'filters' => [[
                'id' => 'booking-status',
                'name' => 'status',
                'label' => 'Status',
                'value' => $status,
                'options' => $statusOptions,
            ]],
        ];
        $vehicles = $bookingModel->adminVehicleOptions();
        $services = $bookingModel->adminServiceOptions();
        $minimumBookingTime = new DateTimeImmutable();
        $flash = take_flash();
        $title = 'Manage bookings';

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('admin/bookings', $viewData);
    }
}
