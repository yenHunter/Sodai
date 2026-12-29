<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\DashboardService;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __construct(
        private DashboardService $dashboardService,
    ) {}

    public function index()
    {
        $admin = Auth::guard('admin')->user();

        return view('admin.main.index', array_merge(
            ['admin' => $admin],
            $this->dashboardService->getData($admin),
        ));
    }
}
