<?php

namespace App\Http\Controllers;

use App\Models\Reminder;
use App\Services\DashboardService;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard) {}

    public function index()
    {
        $today = today()->toDateString();
        $pendingReminders = Reminder::where('status', 'pending')
            ->with('customer')
            ->orderBy('reminder_date')
            ->get();

        $upcomingReminders = $pendingReminders
            ->filter(fn ($r) => $r->reminder_date && $r->reminder_date->toDateString() >= $today)
            ->take(5)
            ->values();

        $overdueReminders = $pendingReminders
            ->filter(fn ($r) => $r->reminder_date && $r->reminder_date->toDateString() < $today)
            ->take(5)
            ->values();

        return view('dashboard', [
            'stats' => $this->dashboard->stats(),
            'chart' => $this->dashboard->monthlyChart(),
            'recent' => $this->dashboard->recentTransactions(),
            'dueLoans' => $this->dashboard->dueLoans(),
            'upcomingReminders' => $upcomingReminders,
            'overdueReminders' => $overdueReminders,
        ]);
    }
}
