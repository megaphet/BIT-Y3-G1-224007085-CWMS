<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\AdminDashboardModel;
use App\Models\BookingModel;
use App\Support\Controller;
use App\Support\Request;
use DateTimeImmutable;
use PDOException;

final class DashboardController extends Controller
{
    public function show(): void
    {
        require_role('admin');

        $dashboardModel = new AdminDashboardModel();
        $bookingModel = new BookingModel();
        $error = '';
        $isDashboardRequest = basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'dashboard.php';
        if ($isDashboardRequest && $_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $action = input_string($_POST, 'action') ?? '';
            try {
                if ($action === 'update_booking_status') {
                    $allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
                    $bookingId = Request::positiveInt($_POST, 'booking_id');
                    $status = Request::choice($_POST, 'status', $allowedStatuses, '');
                    if ($bookingId === false || $status === '') {
                        $error = 'Choose a valid booking status.';
                    } else {
                        $currentStatus = $bookingModel->currentStatus($bookingId);
                        if ($currentStatus === false) {
                            $error = 'The booking no longer exists.';
                        } elseif ($currentStatus === $status) {
                            set_flash('Booking status is unchanged.');
                            redirect(app_base_path() . 'admin/dashboard.php');
                        } elseif ($bookingModel->updateStatus($bookingId, $status) !== 1) {
                            $error = 'The booking status changed before it could be saved. Refresh and try again.';
                        } else {
                            set_flash('Booking status updated.');
                            redirect(app_base_path() . 'admin/dashboard.php');
                        }
                    }
                } elseif ($action === 'update_booking') {
                    $bookingId = Request::positiveInt($_POST, 'booking_id');
                    $timeInput = trim(input_string($_POST, 'booking_time') ?? '');
                    $allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
                    $status = Request::choice($_POST, 'status', $allowedStatuses, '');
                    $time = Request::localDateTime($_POST, 'booking_time');
                    if (
                        $bookingId === false || $status === '' ||
                        !$time || $time->format('Y-m-d\TH:i') !== $timeInput
                    ) {
                        $error = 'Choose a valid booking status and appointment time.';
                    } else {
                        $currentTime = $bookingModel->currentTime($bookingId);
                        if ($currentTime === false) {
                            $error = 'The booking no longer exists.';
                        } else {
                            $currentTimeInput = (new DateTimeImmutable((string) $currentTime))->format('Y-m-d\TH:i');
                            if ($timeInput !== $currentTimeInput && $time <= new DateTimeImmutable()) {
                                $error = 'A changed appointment time must be in the future.';
                            } else {
                                $bookingTime = $timeInput === $currentTimeInput
                                    ? (string) $currentTime
                                    : $time->format('Y-m-d H:i:s');
                                $bookingModel->updateStatusAndTime($bookingId, $status, $bookingTime);
                                set_flash('Booking updated.');
                                redirect(app_base_path() . 'admin/dashboard.php');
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
                        redirect(app_base_path() . 'admin/dashboard.php');
                    }
                } else {
                    http_response_code(400);
                    $error = 'Unknown action.';
                }
            } catch (PDOException $exception) {
                error_log('Admin dashboard operation failed: ' . $exception->getMessage());
                http_response_code(500);
                $error = 'We could not complete that request. Please try again later.';
            }
        }

        $stats = $dashboardModel->navigationStats();
        $bookings = $dashboardModel->recentBookings();
        $recentCustomers = $dashboardModel->recentCustomers();
        $recentVehicles = $dashboardModel->recentVehicles();
        $flash = take_flash();
        $title = 'Admin dashboard';

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('admin/dashboard', $viewData);
    }
}
