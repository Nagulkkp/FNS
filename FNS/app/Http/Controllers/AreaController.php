<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Support\SheetContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class AreaController extends Controller
{
    public function index()
    {
        $areas = Area::withCount('customers')->orderBy('sort_order')->orderBy('code')->get();
        return view('areas.index', compact('areas'));
    }

    public function create()
    {
        return view('areas.create');
    }

    public function store(Request $request)
    {
        $sheetId = SheetContext::activeId();
        $data = $request->validate([
            'code'     => ['required', 'string', 'max:20', Rule::unique('areas', 'code')->where('sheet_id', $sheetId)],
            'name'     => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        $data['sort_order'] = (Area::max('sort_order') ?? 0) + 1;
        Area::create($data);

        return redirect()->route('areas.index')->with('success', 'Area created.');
    }

    public function edit(Area $area)
    {
        return view('areas.edit', compact('area'));
    }

    public function update(Request $request, Area $area)
    {
        $sheetId = SheetContext::activeId();
        $data = $request->validate([
            'code'     => ['required', 'string', 'max:20', Rule::unique('areas', 'code')->where('sheet_id', $sheetId)->ignore($area->id)],
            'name'     => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        $area->update($data);

        return redirect()->route('areas.index')->with('success', 'Area updated.');
    }

    public function destroy(Area $area)
    {
        if ($area->customers()->exists()) {
            return back()->with('error', "Cannot delete area \"{$area->code}\" — it has customers assigned. Reassign them first.");
        }

        $area->delete();
        return redirect()->route('areas.index')->with('success', 'Area deleted.');
    }

    public function reorder(Request $request)
    {
        $request->validate(['order' => ['required', 'array']]);

        foreach ($request->order as $position => $id) {
            Area::where('id', $id)->update(['sort_order' => $position + 1]);
        }

        Area::clearCache();

        return response()->json(['ok' => true]);
    }
}
