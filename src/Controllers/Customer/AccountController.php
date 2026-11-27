<?php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Models\UserModel;
use App\Models\CustomerDashboardModel;
use PDOException;
use App\Support\Controller;

final class AccountController extends Controller
{
    public function show(): void
    {
        require_once APP_ROOT . '/includes/auth.php';
        require_role('customer');

        $userId = (int) $_SESSION['user_id'];
        $customerNavCounts = (new CustomerDashboardModel())->navigationCounts($userId);
        $users = new UserModel();
        $account = $users->customerAccount($userId);
        if (!$account) {
            http_response_code(404);
            exit('Your customer account could not be found.');
        }

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $usernameInput = input_string($_POST, 'username');
            $emailInput = input_string($_POST, 'email');
            $currentPasswordInput = input_string($_POST, 'current_password');
            $newPasswordInput = input_string($_POST, 'new_password');
            $confirmationInput = input_string($_POST, 'confirm_password');
            $username = trim($usernameInput ?? '');
            $email = trim($emailInput ?? '');
            $currentPassword = $currentPasswordInput ?? '';
            $newPassword = $newPasswordInput ?? '';
            $confirmation = $confirmationInput ?? '';

            if (
                $usernameInput === null || $emailInput === null || $currentPasswordInput === null ||
                $newPasswordInput === null || $confirmationInput === null
            ) {
                $error = 'Enter text in each account field.';
            } elseif ($currentPassword !== '' && preg_match('/\A.{3,}\z/us', $currentPassword) !== 1) {
                $error = 'Enter at least 3 characters for your current password.';
            } elseif (!preg_match('/\A[a-zA-Z0-9_]{3,50}\z/', $username)) {
                $error = 'Username must be 3–50 characters using only letters, numbers, and underscores.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || \strlen($email) > 254) {
                $error = 'Enter a valid email address.';
            } elseif ($newPassword !== '' && !is_valid_password($newPassword)) {
                $error = 'Use at least 8 characters, including an uppercase letter, a number, and a symbol.';
            } elseif ($newPassword !== $confirmation) {
                $error = 'The new passwords do not match.';
            } elseif ($newPassword !== '' && !password_verify($currentPassword, $account['password_hash'])) {
                $error = 'Enter your current password to change it.';
            } elseif (
                $username === $account['username'] &&
                $email === $account['email'] &&
                $newPassword === ''
            ) {
                $error = 'Make a change before saving your account.';
            } else {
                try {
                    $passwordHash = $newPassword === '' ? null : password_hash($newPassword, PASSWORD_DEFAULT);
                    $users->updateCustomer($userId, $username, $email, $passwordHash);
                    if ($newPassword !== '') {
                        session_regenerate_id(true);
                    }
                    $_SESSION['username'] = $username;
                    set_flash('Your account details have been updated.');
                    redirect(app_base_path() . 'customer/account.php');
                } catch (PDOException $exception) {
                    error_log('Customer account update failed: ' . $exception->getMessage());
                    $sqlState = isset($exception->errorInfo[0]) ? (string) $exception->errorInfo[0] : '';
                    if ($sqlState === '23000') {
                        http_response_code(409);
                        $error = 'That username or email is already in use.';
                    } else {
                        http_response_code(500);
                        $error = 'We could not update your account right now. Please try again later.';
                    }
                }
            }

            $account['username'] = $username;
            $account['email'] = $email;
        }

        $flash = take_flash();
        $title = 'My account';

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('customer/account', $viewData);
    }
}
