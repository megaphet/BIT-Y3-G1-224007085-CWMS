<?php
declare(strict_types=1);

namespace App\Support;

final class Router
{
    private const ROUTES = [
        'home/index' => \App\Controllers\HomeController::class,
        'auth/login' => \App\Controllers\Auth\LoginController::class,
        'auth/register' => \App\Controllers\Auth\RegisterController::class,
        'auth/logout' => \App\Controllers\Auth\LogoutController::class,
        'api/services' => \App\Controllers\Api\ServicesController::class,
        'admin/dashboard' => \App\Controllers\Admin\DashboardController::class,
        'admin/bookings' => \App\Controllers\Admin\BookingsController::class,
        'admin/customers' => \App\Controllers\Admin\CustomersController::class,
        'admin/services' => \App\Controllers\Admin\ServicesController::class,
        'admin/vehicles' => \App\Controllers\Admin\VehiclesController::class,
        'customer/dashboard' => \App\Controllers\Customer\DashboardController::class,
        'customer/bookings' => \App\Controllers\Customer\BookingsController::class,
        'customer/vehicles' => \App\Controllers\Customer\VehiclesController::class,
        'customer/account' => \App\Controllers\Customer\AccountController::class,
    ];

    public static function dispatch(string $route): void
    {
        $controller = self::ROUTES[$route] ?? null;
        if ($controller === null) {
            http_response_code(404);
            exit('Page not found.');
        }

        (new $controller())->show();
    }
}
