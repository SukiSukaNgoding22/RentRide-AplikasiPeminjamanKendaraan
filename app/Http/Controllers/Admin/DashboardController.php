<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\ReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService
    ) {}

    public function index(): View
    {
        $stats = $this->reportService->getAdminDashboardStats();
        $topVehicles = $this->reportService->getTopVehicles(limit: 5);
        $recentBookings = Booking::query()
            ->with(['user', 'vehicle'])
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'topVehicles', 'recentBookings'));
    }
}
