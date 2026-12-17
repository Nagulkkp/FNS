<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\Sheet;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('sheets')
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim($request->search);
                $q->where(fn ($w) => $w->whereLike('name', "%{$search}%")->orWhereLike('email', "%{$search}%"));
            })
            ->latest()
            ->paginate(per_page())
            ->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        $sheets = Sheet::active()->orderByDesc('is_default')->orderBy('name')->get();

        return view('users.create', compact('sheets'));
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $sheetIds = $data['sheet_ids'] ?? [];
        unset($data['sheet_ids']);

        $user = User::create($data);
        $user->sheets()->sync($user->role === 'staff' ? $sheetIds : []);

        return redirect()->route('users.index')
            ->with('success', 'User created successfully.');
    }

    public function edit(User $user)
    {
        if ($user->isSuperAdmin() && ! auth()->user()?->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can edit a Super Admin user.');
        }

        $sheets = Sheet::active()->orderByDesc('is_default')->orderBy('name')->get();
        $assignedSheetIds = $user->sheets()->pluck('sheets.id')->all();

        return view('users.edit', compact('user', 'sheets', 'assignedSheetIds'));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        if ($user->isSuperAdmin() && ! auth()->user()?->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can edit a Super Admin user.');
        }

        $data = $request->validated();
        $sheetIds = $data['sheet_ids'] ?? [];
        unset($data['sheet_ids']);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);
        $user->sheets()->sync($user->role === 'staff' ? $sheetIds : []);

        return redirect()->route('users.index')
            ->with('success', 'User updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->isSuperAdmin() && ! auth()->user()?->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can delete a Super Admin user.');
        }

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'User deleted successfully.');
    }
}
