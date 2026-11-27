<?php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Models\BookingModel;
use App\Models\CustomerDashboardModel;
use App\Models\ServiceModel;
use DateTimeImmutable;
use PDOException;
use App\Support\Controller;
use App\Support\Request;

final class BookingsController extends Controller
{
    public function show(): void
    {
        require_once APP_ROOT . '/includes/auth.php';
        require_role('customer');

        $userId = (int) $_SESSION['user_id'];
        $customerNavCounts = (new CustomerDashboardModel())->navigationCounts($userId);
        $bookingModel = new BookingModel();
        $allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
        $bookingCounts = array_fill_keys($allowedStatuses, 0);
        foreach ($bookingModel->customerStatusCounts($userId) as $bookingCount) {
            if (isset($bookingCounts[$bookingCount['status']])) {
                $bookingCounts[$bookingCount['status']] = (int) $bookingCount['booking_count'];
            }
        }

        $error = '';
        $showBookingModal = false;
        $bookingVehicleId = null;
        $bookingServiceId = null;
        $bookingTimeInput = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $action = input_string($_POST, 'action') ?? '';
            if ($action === 'request_booking') {
                $showBookingModal = true;
                $vehicleId = Request::positiveInt($_POST, 'vehicle_id');
                $serviceId = Request::positiveInt($_POST, 'service_id');
                $timeInput = trim(input_string($_POST, 'booking_time') ?? '');
                $bookingVehicleId = $vehicleId === false ? null : $vehicleId;
                $bookingServiceId = $serviceId === false ? null : $serviceId;
                $bookingTimeInput = $timeInput;
                $time = Request::localDateTime($_POST, 'booking_time');
                if (
                    $vehicleId === false || $serviceId === false ||
                    !$time || $time->format('Y-m-d\TH:i') !== $timeInput ||
                    $time <= new DateTimeImmutable()
                ) {
                    $error = 'Choose one of your vehicles, an available service, and a future appointment time.';
                } else {
                    try {
                        if (!$bookingModel->createForCustomer(
                            $userId,
                            $vehicleId,
                            $serviceId,
                            $time->format('Y-m-d H:i:s')
                        )) {
                            $error = 'The selected vehicle or service is no longer available.';
                        } else {
                            set_flash('Your booking has been submitted.');
                            redirect(app_base_path() . 'customer/bookings.php?status=pending#bookings');
                        }
                    } catch (PDOException $exception) {
                        error_log('Customer booking creation failed: ' . $exception->getMessage());
                        http_response_code(500);
                        $error = 'We could not submit that booking. Please try again later.';
                    }
                }
            } elseif ($action === 'reschedule_booking') {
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
                                $statusAfterUpdate = Request::choice($_POST, 'status_filter', $allowedStatuses, '');
                                $searchAfterUpdate = Request::searchTerm($_POST);
                                $sortAfterUpdate = Request::choice(
                                    $_POST,
                                    'sort',
                                    ['schedule_desc', 'schedule_asc', 'amount_asc', 'amount_desc', 'status'],
                                    'schedule_desc'
                                );
                                $query = http_build_query([
                                    'status' => $statusAfterUpdate,
                                    'search' => $searchAfterUpdate,
                                    'sort' => $sortAfterUpdate,
                                ]);
                                set_flash($currentTimeInput === $timeInput ? 'No schedule changes were made.' : 'Booking rescheduled.');
                                redirect(app_base_path() . 'customer/bookings.php?' . $query . '#bookings');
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
                            $searchAfterCancel = Request::searchTerm($_POST);
                            $sortAfterCancel = Request::choice(
                                $_POST,
                                'sort',
                                ['schedule_desc', 'schedule_asc', 'amount_asc', 'amount_desc', 'status'],
                                'schedule_desc'
                            );
                            $query = http_build_query([
                                'status' => 'cancelled',
                                'search' => $searchAfterCancel,
                                'sort' => $sortAfterCancel,
                            ]);
                            set_flash('Booking cancelled.');
                            redirect(app_base_path() . 'customer/bookings.php?' . $query . '#bookings');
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

        $sortOptions = ['schedule_desc', 'schedule_asc', 'amount_asc', 'amount_desc', 'status'];
        $status = Request::choice($_GET, 'status', $allowedStatuses, '');
        $search = Request::searchTerm($_GET);
        $sort = Request::choice($_GET, 'sort', $sortOptions, 'schedule_desc');

        $bookings = $bookingModel->forCustomer($userId, $status, $search, $sort);
        $vehicles = $bookingModel->customerVehicleOptions($userId);
        $services = (new ServiceModel())->allForPublicPage();
        $selectedServiceId = Request::positiveInt($_GET, 'service_id');
        if ($selectedServiceId === false) {
            $selectedServiceId = null;
        }
        if ($selectedServiceId !== null) {
            $showBookingModal = true;
        }
        $minimumBookingTime = new DateTimeImmutable();
        $flash = take_flash();
        $title = 'My bookings';

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('customer/bookings', $viewData);
    }
}
