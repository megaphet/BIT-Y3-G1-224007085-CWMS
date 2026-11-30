<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Models\ServiceModel;
use App\Support\Controller;
use App\Support\Request;
use PDOException;

final class ServicesController extends Controller
{
    public function show(): void
    {
        require_once APP_ROOT . '/includes/auth.php';

        $search = input_string($_GET, 'q');
        if ($search === null) {
            $this->respond(400, ['error' => 'The search query must be a string.']);
        }

        $search = trim($search);
        if ($search !== '' && !valid_text_length($search, 1, 100)) {
            $this->respond(422, ['error' => 'Search must be between 1 and 100 characters.']);
        }
        $sort = Request::choice(
            $_GET,
            'sort',
            ['price_asc', 'price_desc', 'duration_asc', 'duration_desc', 'maturity_asc', 'maturity_desc'],
            'price_asc'
        );

        try {
            $services = (new ServiceModel())->searchPublic($search, $sort);
        } catch (PDOException $exception) {
            error_log('Public service search failed: ' . $exception->getMessage());
            $this->respond(500, ['error' => 'Services are temporarily unavailable.']);
        }

        $isCustomer = isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'customer';
        $isAdmin = isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin';
        $bookingBase = app_base_path();
        $appendServiceId = false;
        if ($isCustomer) {
            $bookingBase .= 'customer/bookings.php?service_id=';
            $appendServiceId = true;
        } elseif ($isAdmin) {
            $bookingBase .= 'admin/bookings.php';
        } else {
            $bookingBase .= '?auth=login&service_id=';
            $appendServiceId = true;
        }

        $services = array_map(static function (array $service) use ($bookingBase, $appendServiceId): array {
            return [
                'id' => (int) $service['service_id'],
                'name' => (string) $service['name'],
                'price' => (string) $service['price'],
                'durationMinutes' => (int) $service['duration_minutes'],
                'bookingUrl' => $bookingBase . ($appendServiceId ? (int) $service['service_id'] : ''),
            ];
        }, $services);

        $this->respond(200, ['services' => $services]);
    }

    private function respond(int $status, array $payload): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}
