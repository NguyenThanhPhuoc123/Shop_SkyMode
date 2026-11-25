<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\OrderService;

final class DashboardController
{
    public function index(Request $request): Response
    {
        $stats = (new OrderService())->dashboardStats();
        return View::render('admin/dashboard', $request, $stats);
    }
}
