<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\CustomerModel;
use App\Models\AdminDashboardModel;
use App\Models\UserModel;
use PDOException;
use App\Support\Controller;
use App\Support\Request;

final class CustomersController extends Controller
{
    public function show(): void
    {
        require_once APP_ROOT . '/includes/auth.php';
        require_role('admin');

        $error = '';
        $stats = (new AdminDashboardModel())->navigationStats();
        $users = new UserModel();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $action = input_string($_POST, 'action') ?? '';
            try {
                if ($action === 'add_customer' || $action === 'update_customer') {
                    $customerId = Request::positiveInt($_POST, 'customer_id');
                    $username = trim(input_string($_POST, 'username') ?? '');
                    $email = trim(input_string($_POST, 'email') ?? '');
                    $passwordInput = input_string($_POST, 'password');
                    $password = $passwordInput ?? '';
                    $invalidCustomerId = $customerId === false;
                    $invalidPassword = $action === 'add_customer'
                        ? $passwordInput === null || !is_valid_password($password)
                        : $passwordInput === null || ($password !== '' && !is_valid_password($password));
                    $invalidCustomer = $action === 'update_customer' && $invalidCustomerId;
                    if (
                        $invalidCustomer ||
                        !preg_match('/\A[a-zA-Z0-9_]{3,50}\z/', $username) ||
                        !filter_var($email, FILTER_VALIDATE_EMAIL) || \strlen($email) > 254 ||
                        $invalidPassword
                    ) {
                        $error = 'Enter a valid username and email. Passwords need 8+ characters, an uppercase letter, a number, and a symbol.';
                    } elseif ($action === 'add_customer') {
                        $users->createCustomer($username, $email, password_hash($password, PASSWORD_DEFAULT));
                        set_flash('Customer account created.');
                        redirect(app_base_path() . 'admin/customers.php');
                    } else {
                        if (!$users->customerExists($customerId)) {
                            $error = 'The customer no longer exists.';
                        } else {
                            $passwordHash = $password === '' ? null : password_hash($password, PASSWORD_DEFAULT);
                            $users->updateCustomer($customerId, $username, $email, $passwordHash);
                            set_flash('Customer updated.');
                            redirect(app_base_path() . 'admin/customers.php');
                        }
                    }
                } elseif ($action === 'delete_customer') {
                    $customerId = Request::positiveInt($_POST, 'customer_id');
                    if ($customerId === false) {
                        $error = 'Select a valid customer.';
                    } else {
                        $deleteResult = $users->deleteCustomerIfUnlinked($customerId);
                        if ($deleteResult === 'missing') {
                            $error = 'The customer no longer exists.';
                        } elseif ($deleteResult === 'has_vehicles') {
                            $error = 'This customer cannot be deleted while they have vehicles or bookings.';
                        } else {
                            set_flash('Customer deleted.');
                            redirect(app_base_path() . 'admin/customers.php');
                        }
                    }
                } else {
                    http_response_code(400);
                    $error = 'Unknown action.';
                }
            } catch (PDOException $exception) {
                error_log('Admin customers operation failed: ' . $exception->getMessage());
                $sqlState = isset($exception->errorInfo[0]) ? (string) $exception->errorInfo[0] : '';
                if ($sqlState === '23000') {
                    http_response_code(409);
                    $error = 'That username or email is already in use.';
                } else {
                    http_response_code(500);
                    $error = 'We could not complete that request. Please try again later.';
                }
            }
        }

        $allowedSorts = [
            'created_desc',
            'created_asc',
            'bookings_desc',
            'bookings_asc',
            'revenue_desc',
            'revenue_asc',
        ];
        $search = Request::searchTerm($_GET);
        $sort = Request::choice($_GET, 'sort', $allowedSorts, 'created_desc');
        $customers = (new CustomerModel())->forAdmin($search, $sort);
        $searchSortConfig = [
            'search_id' => 'customer-search',
            'search_label' => 'Search username or email',
            'sort_id' => 'customer-sort',
            'sort_options' => [
                'created_desc' => 'Joining date: Latest first',
                'created_asc' => 'Joining date: Earliest first',
                'bookings_desc' => 'Booking count: Highest first',
                'bookings_asc' => 'Booking count: Lowest first',
                'revenue_desc' => 'Revenue: Highest first',
                'revenue_asc' => 'Revenue: Lowest first',
            ],
        ];
        $flash = take_flash();
        $title = 'Manage customers';

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('admin/customers', $viewData);
    }
}
