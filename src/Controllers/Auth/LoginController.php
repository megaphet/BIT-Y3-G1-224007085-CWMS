<?php
declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Models\UserModel;
use App\Support\Controller;
use App\Support\Request;

final class LoginController extends Controller
{
    public function show(): void
    {
        require_once APP_ROOT . '/includes/auth.php';

        if (isset($_SESSION['user_id'])) {
            redirect(dashboard_url());
        }

        $error = '';
        $username = '';
        $bookingServiceId = false;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $bookingServiceId = Request::positiveInt($_POST, 'booking_service_id');
            $username = trim(input_string($_POST, 'username') ?? '');
            $password = input_string($_POST, 'password') ?? '';

            if (!valid_text_length($username, 3, 254) || preg_match('/\A.{3,}\z/us', $password) !== 1) {
                $error = 'Enter your username or email and password.';
            } else {
                $users = new UserModel();
                $user = $users->findForLogin($username);
                if ($user && password_verify($password, $user['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION = [
                        'user_id' => (int) $user['user_id'],
                        'username' => $user['username'],
                        'role' => $user['role'],
                        'csrf_token' => bin2hex(random_bytes(32)),
                    ];
                    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                        $users->updatePasswordHash(
                            (int) $user['user_id'],
                            password_hash($password, PASSWORD_DEFAULT)
                        );
                    }
                    if ($user['role'] === 'customer' && $bookingServiceId !== false) {
                        redirect(app_base_path() . 'customer/bookings.php?service_id=' . $bookingServiceId);
                    }
                    redirect(dashboard_url());
                }
                $error = 'Invalid username/email or password.';
            }
        }

        if ($error !== '' && input_string($_POST, 'source') === 'home-modal') {
            set_flash($error, 'error');
            $_SESSION['flash']['old_input'] = [
                'username' => $username,
                'password' => $password,
            ];
            $serviceQuery = $bookingServiceId !== false ? '&service_id=' . $bookingServiceId : '';
            redirect(app_base_path() . '?auth=login' . $serviceQuery . '#auth-modal');
        }

        $flash = take_flash();
        $title = 'Sign in';

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('auth/login', $viewData);
    }
}
