<?php

namespace App\Http\Controllers;

use App\Models\Reminder;
use App\Services\DashboardService;
use App\Support\AppCache;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard) {}

    public function index()
    {
        return view('dashboard', [
            'stats'    => $this->dashboard->stats(),
            'recent'   => $this->dashboard->recentTransactions(),
            'dueLoans' => $this->dashboard->dueLoans(),
        ]);
    }

    /**
     * Deferred secondary analytics (12-month cashflow chart & pending reminders)
     * fetched asynchronously in background after initial Dashboard paint.
     */
    public function secondary(): JsonResponse
    {
        $today = today()->toDateString();

        $remindersHtml = AppCache::remember("dashboard:reminders:{$today}", 120, function () use ($today) {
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

            return view('dashboard._reminders', compact('upcomingReminders', 'overdueReminders'))->render();
        });

        return response()->json([
            'chart'          => $this->dashboard->monthlyChart(),
            'reminders_html' => $remindersHtml,
        ]);
    }
}
