<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReminderRequest;
use App\Models\Customer;
use App\Models\Reminder;
use App\Notifications\PaymentReminderNotification;
use Illuminate\Http\RedirectResponse;

class ReminderController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $dir = strtolower((string) $request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        return view('reminders.index', [
            'upcoming' => Reminder::upcoming()->with('customer')->orderBy('reminder_date', $dir)->orderBy('id', $dir)->paginate(per_page(), ['*'], 'upcoming')->withQueryString(),
            'overdue'  => Reminder::overdue()->with('customer')->orderBy('reminder_date', $dir)->orderBy('id', $dir)->paginate(per_page(), ['*'], 'overdue')->withQueryString(),
            'sortDir'  => $dir,
        ]);
    }

    public function create()
    {
        return view('reminders.create', [
            'customers' => Customer::active()->orderBy('name')->get(),
            'presetCustomer' => request('customer_id'),
        ]);
    }

    public function store(ReminderRequest $request): RedirectResponse
    {
        Reminder::create([
            ...$request->validated(),
            'status' => $request->input('status', 'pending'),
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('reminders.index')
            ->with('success', 'Reminder created successfully.');
    }

    public function send(Reminder $reminder): RedirectResponse
    {
        $reminder->loadMissing('customer');

        // Dispatch the notification only when the customer has an email on file.
        if ($reminder->customer->email) {
            $reminder->customer->notify(new PaymentReminderNotification($reminder));
        }

        $reminder->update(['status' => 'sent']);

        return back()->with('success', 'Payment reminder marked as sent for ' . $reminder->customer->name . '.');
    }

    public function destroy(Reminder $reminder): RedirectResponse
    {
        $reminder->delete();

        return back()->with('success', 'Reminder deleted successfully.');
    }
}
