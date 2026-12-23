<?php

namespace App\Http\Controllers;

use App\Services\Dashboard\AdminDashboardService;
use App\Services\Dashboard\DirectorDashboardService;
use App\Services\Dashboard\FieldDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function administrasi(Request $request, AdminDashboardService $service): View
    {
        return view('administrasi.dashboard', [
            'user' => $request->user(),
            'dashboard' => $service->build($request->user()),
        ]);
    }

    public function direktur(Request $request, DirectorDashboardService $service): View
    {
        return view('direktur.dashboard', [
            'user' => $request->user(),
            'dashboard' => $service->build($request->user()),
        ]);
    }

    public function lapangan(Request $request, FieldDashboardService $service): View
    {
        return view('lapangan.dashboard', [
            'user' => $request->user(),
            'dashboard' => $service->build($request->user()),
        ]);
    }
}
