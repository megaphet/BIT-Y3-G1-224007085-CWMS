<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\VehicleModel;
use App\Models\AdminDashboardModel;
use App\Support\Controller;
use App\Support\Request;

final class VehiclesController extends Controller
{
    public function show(): void
    {
        require_once APP_ROOT . '/includes/auth.php';
        require_role('admin');

        $vehicleModel = new VehicleModel();
        $stats = (new AdminDashboardModel())->navigationStats();
        $sortOptions = ['newest', 'plate', 'customer', 'type'];
        $search = Request::searchTerm($_GET);
        $sort = Request::choice($_GET, 'sort', $sortOptions, 'newest');
        $promptLabels = [
            'customer' => 'Customer name',
            'type' => 'Vehicle type',
            'plate' => 'Plate number',
        ];
        $requestedFilterBy = input_string($_GET, 'filter_by') ?? '';
        $filterValue = trim(input_string($_GET, 'filter_value') ?? '');
        $filterBy = '';
        $filterPromptError = '';
        if ($requestedFilterBy !== '') {
            if (!isset($promptLabels[$requestedFilterBy]) || $requestedFilterBy !== $sort) {
                $filterPromptError = 'Choose a matching vehicle sort option.';
            } elseif (!valid_text_length($filterValue, 3, 254)) {
                $filterPromptError = 'Enter at least 3 characters to filter vehicles.';
            } else {
                $filterBy = $requestedFilterBy;
            }
        }
        if ($filterPromptError !== '') {
            $filterValue = '';
        }
        $showFilterPrompt = $requestedFilterBy !== '' && isset($promptLabels[$sort]) && $filterBy === '';
        $promptFilterBy = $showFilterPrompt ? $sort : $filterBy;
        $vehicles = $vehicleModel->forAdmin($search, $sort, $filterBy, $filterValue);
        $clearFilterUrl = '?' . http_build_query(['search' => $search, 'sort' => 'newest']);
        $title = 'View vehicles';

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('admin/vehicles', $viewData);
    }
}
