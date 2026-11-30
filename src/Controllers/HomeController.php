<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\ServiceModel;
use App\Support\Controller;
use App\Support\Request;

final class HomeController extends Controller
{
    public function show(): void
    {
        require_once APP_ROOT . '/includes/auth.php';

        $title = 'Car Wash Management System';
        $requestedServiceSearch = input_string($_GET, 'q');
        $serviceSearch = trim($requestedServiceSearch ?? '');
        $serviceSearchError = '';
        if ($requestedServiceSearch === null) {
            http_response_code(400);
            $serviceSearchError = 'The search query must be a string.';
        } elseif ($serviceSearch !== '' && !valid_text_length($serviceSearch, 1, 100)) {
            http_response_code(422);
            $serviceSearchError = 'Search must be between 1 and 100 characters.';
        }
        $serviceSort = Request::choice(
            $_GET,
            'sort',
            ['price_asc', 'price_desc', 'duration_asc', 'duration_desc', 'maturity_asc', 'maturity_desc'],
            'price_asc'
        );
        $services = $serviceSearchError === ''
            ? (new ServiceModel())->searchPublic($serviceSearch, $serviceSort)
            : [];
        $authRequest = input_string($_GET, 'auth') ?? '';
        $authForm = $authRequest === 'register' ? 'register' : 'login';
        $openAuthModal = \in_array($authRequest, ['login', 'register'], true);
        $bookingServiceId = Request::positiveInt($_GET, 'service_id');
        if ($bookingServiceId === false) {
            $bookingServiceId = null;
        }
        $authFlash = take_flash();

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('home/index', $viewData);
    }
}
