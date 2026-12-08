<?php

namespace App\Http\Controllers;

use App\Models\Reminder;
use App\Services\DashboardService;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard) {}

    public function index()
    {
        return view('dashboard', [
            'stats' => $this->dashboard->stats(),
            'chart' => $this->dashboard->monthlyChart(),
            'recent' => $this->dashboard->recentTransactions(),
            'upcomingReminders' => Reminder::upcoming()->with('customer')->orderBy('reminder_date')->limit(5)->get(),
            'overdueReminders' => Reminder::overdue()->with('customer')->orderBy('reminder_date')->limit(5)->get(),
        ]);
    }
}
