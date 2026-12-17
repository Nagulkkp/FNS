<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Sheet;
use App\Support\AppCache;
use App\Support\SheetContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SheetController extends Controller
{
    public function index()
    {
        $sheets = Sheet::query()
            ->withCount([
                'customers' => fn ($q) => $q->withoutGlobalScope('sheet'),
                'suppliers' => fn ($q) => $q->withoutGlobalScope('sheet'),
                'areas'     => fn ($q) => $q->withoutGlobalScope('sheet'),
                'ledgers'   => fn ($q) => $q->withoutGlobalScope('sheet')->where('is_loan', true),
            ])
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        return view('sheets.index', compact('sheets'));
    }

    public function switch(Request $request, Sheet $sheet): RedirectResponse
    {
        SheetContext::switchTo($sheet, $request->user());
        Area::clearCache($sheet->id);

        return redirect()->route('dashboard')
            ->with('success', "Switched to sheet \"{$sheet->name}\".");
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100', Rule::unique('sheets', 'name')],
            'code'        => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $sheet = Sheet::create([
            'name'        => trim($data['name']),
            'code'        => ! empty($data['code']) ? strtoupper(trim($data['code'])) : null,
            'description' => $data['description'] ?? null,
            'is_default'  => false,
            'status'      => 'active',
            'created_by'  => auth()->id(),
        ]);

        if ($request->boolean('switch_after', true)) {
            SheetContext::switchTo($sheet, $request->user());
        }

        AppCache::bump();

        return redirect()->route('dashboard')
            ->with('success', "Sheet \"{$sheet->name}\" created with a fresh Area Master.");
    }

    public function update(Request $request, Sheet $sheet): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100', Rule::unique('sheets', 'name')->ignore($sheet->id)],
            'code'        => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:255'],
            'status'      => ['nullable', Rule::in(['active', 'archived'])],
        ]);

        $status = $sheet->is_default ? 'active' : ($data['status'] ?? $sheet->status);

        $sheet->update([
            'name'        => trim($data['name']),
            'code'        => ! empty($data['code']) ? strtoupper(trim($data['code'])) : null,
            'description' => $data['description'] ?? null,
            'status'      => $status,
        ]);

        if ($status !== 'active' && SheetContext::activeId() === $sheet->id) {
            $fallback = SheetContext::ensureDefaultSheet();
            SheetContext::switchTo($fallback, $request->user());
        }

        AppCache::bump();

        return back()->with('success', "Sheet \"{$sheet->name}\" updated.");
    }

    public function destroy(Request $request, Sheet $sheet): RedirectResponse
    {
        if ($sheet->is_default) {
            return back()->with('error', 'The default FNS sheet cannot be deleted.');
        }

        if (Sheet::where('status', 'active')->count() <= 1) {
            return back()->with('error', 'At least one active sheet must remain.');
        }

        $name = $sheet->name;
        if (SheetContext::activeId() === $sheet->id) {
            $fallback = SheetContext::ensureDefaultSheet();
            SheetContext::switchTo($fallback, $request->user());
        }

        $sheet->delete();
        AppCache::bump();

        return redirect()->route('sheets.index')
            ->with('success', "Sheet \"{$name}\" and all its data deleted.");
    }
}
