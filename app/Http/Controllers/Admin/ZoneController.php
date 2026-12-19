<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\SubZone;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ZoneController extends Controller
{
    public function index()
    {
        return view('admin.zones.index', [
            'zones' => Zone::withCount(['branches', 'customers'])->orderBy('name')->paginate(20),
        ]);
    }

    public function create()
    {
        return view('admin.zones.create');
    }

    public function store(Request $request)
    {
        Zone::create($this->validated($request));

        return redirect()->route('admin.zones.index')->with('success', 'Zone created.');
    }

    public function show(Zone $zone)
    {
        return view('admin.zones.show', [
            'zone' => $zone->load(['branches.subZones'])->loadCount('customers'),
        ]);
    }

    public function edit(Zone $zone)
    {
        return view('admin.zones.edit', ['zone' => $zone]);
    }

    public function update(Request $request, Zone $zone)
    {
        $zone->update($this->validated($request, $zone->id));

        return redirect()->route('admin.zones.index')->with('success', 'Zone updated.');
    }

    public function destroy(Zone $zone)
    {
        if ($zone->customers()->exists()) {
            return back()->withErrors(['delete' => 'Zone has customers assigned. Reassign them first.']);
        }

        $zone->delete();

        return redirect()->route('admin.zones.index')->with('success', 'Zone deleted.');
    }

    /** Branch create inside a zone. */
    public function storeBranch(Request $request, Zone $zone)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:branches,name,NULL,id,zone_id,' . $zone->id,
            'name_bn' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:500',
        ]);

        $zone->branches()->create($data);

        return back()->with('success', 'Branch created.');
    }

    public function destroyBranch(Branch $branch)
    {
        if ($branch->customers()->exists()) {
            return back()->withErrors(['delete' => 'Branch has customers assigned.']);
        }

        $branch->delete();

        return back()->with('success', 'Branch deleted.');
    }

    /** Sub-zone create inside a branch. */
    public function storeSubZone(Request $request, Branch $branch)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'name_bn' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:500',
        ]);

        $branch->subZones()->create($data);

        return back()->with('success', 'Sub-zone created.');
    }

    public function destroySubZone(SubZone $subZone)
    {
        if ($subZone->customers()->exists()) {
            return back()->withErrors(['delete' => 'Sub-zone has customers assigned.']);
        }

        $subZone->delete();

        return back()->with('success', 'Sub-zone deleted.');
    }

    protected function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', $ignoreId ? Rule::unique('zones', 'name')->ignore($ignoreId) : 'unique:zones,name'],
            'name_bn' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);
    }
}
