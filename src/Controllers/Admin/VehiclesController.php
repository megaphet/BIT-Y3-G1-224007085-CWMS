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
        $sortOptions = ['newest', 'earliest'];
        $search = Request::searchTerm($_GET);
        $sort = Request::choice($_GET, 'sort', $sortOptions, 'newest');
        $vehicles = $vehicleModel->forAdmin($search, $sort);
        $searchSortConfig = [
            'search_id' => 'vehicle-search',
            'search_label' => 'Search plate, owner, type, or customer',
            'sort_id' => 'vehicle-sort',
            'sort_label' => 'Sort by date added',
            'sort_options' => [
                'newest' => 'Newest first',
                'earliest' => 'Earliest first',
            ],
        ];
        $title = 'View vehicles';

        $viewData = get_defined_vars();
        unset($viewData['this']);
        $this->render('admin/vehicles', $viewData);
    }
}
