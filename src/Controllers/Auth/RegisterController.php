<?php
declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Models\UserModel;
use PDOException;
use App\Support\Controller;

final class RegisterController extends Controller
{
    public function show(): void
    {
        require_once APP_ROOT . '/includes/auth.php';

        if (isset($_SESSION['user_id'])) {
            redirect(dashboard_url());
        }

        $error = '';
        $username = '';
        $email = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $username = trim(input_string($_POST, 'username') ?? '');
            $email = trim(input_string($_POST, 'email') ?? '');
            $password = input_string($_POST, 'password');
            $confirmation = input_string($_POST, 'confirm_password');

            if (!preg_match('/\A[a-zA-Z0-9_]{3,50}\z/', $username)) {
                $error = 'Username must be 3–50 characters using only letters, numbers, and underscores.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || \strlen($email) > 254) {
                $error = 'Enter a valid email address.';
            } elseif ($password === null || !is_valid_password($password)) {
                $error = 'Use at least 8 characters, including an uppercase letter, a number, and a symbol.';
            } elseif ($confirmation === null || $password !== $confirmation) {
                $error = 'The passwords do not match.';
            } else {
                try {
                    (new UserModel())->createCustomer(
                        $username,
                        $email,
                        password_hash($password, PASSWORD_DEFAULT)
                    );
                    set_flash('Your account is ready. Sign in to book a wash.');
                    if (input_string($_POST, 'source') === 'home-modal') {
                        redirect(app_base_path() . '?auth=login#auth-modal');
                    }
                    redirect(app_base_path() . 'auth/login.php');
                } catch (PDOException $exception) {
                    error_log('Customer registration failed: ' . $exception->getMessage());
                    $sqlState = isset($exception->errorInfo[0]) ? (string) $exception->errorInfo[0] : '';
                    if ($sqlState === '23000') {
                        $error = 'That username or email is already registered.';
                    } else {
                        http_response_code(500);
                        $error = 'We could not create your account right now. Please try again later.';
                    }
                }
            }
        }

        if ($error !== '' && input_string($_POST, 'source') === 'home-modal') {
            set_flash($error, 'error');
            $_SESSION['flash']['old_input'] = [
                'username' => $username,
                'email' => $email,
                'password' => $password,
                'confirm_password' => $confirmation,
            ];
            http_response_code(303);
            redirect(app_base_path() . '?auth=register#auth-modal');
        }

        $title = 'Create account';

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('auth/register', $viewData);
    }
}
