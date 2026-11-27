<?php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Models\BookingModel;
use App\Models\VehicleModel;
use App\Models\CustomerDashboardModel;
use DateTimeImmutable;
use PDOException;
use App\Support\Controller;
use App\Support\Request;

final class DashboardController extends Controller
{
    public function show(): void
    {
        require_once APP_ROOT . '/includes/auth.php';
        require_role('customer');

        $userId = (int) $_SESSION['user_id'];
        $customerNavCounts = (new CustomerDashboardModel())->navigationCounts($userId);
        $bookingModel = new BookingModel();
        $vehicleModel = new VehicleModel();
        $vehicleCounts = [];
        foreach ($vehicleModel->typeCountsForCustomer($userId) as $vehicleCount) {
            $vehicleCounts[(string) $vehicleCount['type']] = (int) $vehicleCount['vehicle_count'];
        }
        $allowedVehicleType = array_keys($vehicleCounts);
        $allowedBookingStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
        $bookingCounts = array_fill_keys($allowedBookingStatuses, 0);
        foreach ($bookingModel->customerStatusCounts($userId) as $bookingCount) {
            if (isset($bookingCounts[$bookingCount['status']])) {
                $bookingCounts[$bookingCount['status']] = (int) $bookingCount['booking_count'];
            }
        }
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $action = input_string($_POST, 'action') ?? '';
            if ($action === 'reschedule_booking') {
                $bookingId = Request::positiveInt($_POST, 'booking_id');
                $timeInput = trim(input_string($_POST, 'booking_time') ?? '');
                $time = Request::localDateTime($_POST, 'booking_time');
                if (
                    $bookingId === false || !$time ||
                    $time->format('Y-m-d\TH:i') !== $timeInput || $time <= new DateTimeImmutable()
                ) {
                    $error = 'Choose a valid future appointment time.';
                } else {
                    try {
                        $currentBooking = $bookingModel->customerBooking($bookingId, $userId);
                        if (!$currentBooking || $currentBooking['status'] !== 'pending') {
                            $error = 'Only your pending bookings can be rescheduled.';
                        } else {
                            $currentTimeInput = (new DateTimeImmutable($currentBooking['booking_time']))->format('Y-m-d\TH:i');
                            if ($currentTimeInput !== $timeInput) {
                                if ($bookingModel->rescheduleForCustomer(
                                    $bookingId,
                                    $userId,
                                    $time->format('Y-m-d H:i:s')
                                ) !== 1) {
                                    $error = 'The booking changed before it could be rescheduled. Refresh and try again.';
                                }
                            }
                            if ($error === '') {
                                set_flash($currentTimeInput === $timeInput ? 'No schedule changes were made.' : 'Booking rescheduled.');
                                redirect(app_base_path() . 'customer/dashboard.php');
                            }
                        }
                    } catch (PDOException $exception) {
                        error_log('Customer booking reschedule failed: ' . $exception->getMessage());
                        http_response_code(500);
                        $error = 'We could not reschedule that booking. Please try again later.';
                    }
                }
            } elseif ($action === 'cancel_booking') {
                $bookingId = Request::positiveInt($_POST, 'booking_id');
                if ($bookingId === false) {
                    $error = 'Select a valid booking.';
                } else {
                    try {
                        if ($bookingModel->cancelForCustomer($bookingId, $userId) !== 1) {
                            $error = 'Only your pending bookings can be cancelled.';
                        } else {
                            set_flash('Booking cancelled.');
                            redirect(app_base_path() . 'customer/dashboard.php');
                        }
                    } catch (PDOException $exception) {
                        error_log('Customer booking cancellation failed: ' . $exception->getMessage());
                        http_response_code(500);
                        $error = 'We could not cancel that booking. Please try again later.';
                    }
                }
            } else {
                http_response_code(400);
                $error = 'Unknown action.';
            }
        }

        $vehicles = $vehicleModel->recentForCustomer($userId);
        $bookings = $bookingModel->recentForCustomer($userId);
        $minimumBookingTime = new DateTimeImmutable();
        $flash = take_flash();
        $title = 'Customer dashboard';

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('customer/dashboard', $viewData);
    }
}
