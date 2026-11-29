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
            } elseif (!valid_text_length($filterValue, 1, 254)) {
                $filterPromptError = 'Enter at least 1 character to filter vehicles.';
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
        $searchSortConfig = [
            'search_id' => 'vehicle-search',
            'search_label' => 'Search plate, owner, type, or customer',
            'sort_id' => 'vehicle-sort',
            'sort_options' => [
                'newest' => 'Recently added',
                'customer' => 'Customer',
                'type' => 'Vehicle type',
                'plate' => 'Plate number',
            ],
            'sort_prompt_target' => 'vehicle-filter-prompt-trigger',
            'sort_prompt_options' => [
                'customer' => [
                    'label' => 'Customer name',
                    'placeholder' => 'Enter a customer name',
                ],
                'type' => [
                    'label' => 'Vehicle type',
                    'placeholder' => 'Enter a vehicle type',
                ],
                'plate' => [
                    'label' => 'Plate number',
                    'placeholder' => 'Enter a plate number',
                ],
            ],
        ];
        $clearFilterUrl = '?' . http_build_query(['search' => $search, 'sort' => 'newest']);
        $title = 'View vehicles';

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('admin/vehicles', $viewData);
    }
}
