<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Support\Controller;

final class HomeController extends Controller
{
    public function show(): void
    {
        require_once APP_ROOT . '/includes/auth.php';

        $title = 'Car Wash Management System';
        $services = (new \App\Models\ServiceModel())->allForPublicPage();
        $authRequest = input_string($_GET, 'auth') ?? '';
        $authForm = $authRequest === 'register' ? 'register' : 'login';
        $openAuthModal = \in_array($authRequest, ['login', 'register'], true);
        $authFlash = take_flash();

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('home/index', $viewData);
    }
}
