<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\SubZone;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ZonesImport;
use App\Exports\ZonesExport;

class ZoneController extends Controller
{
    public function index()
    {
        return view('admin.zones.index', [
            'zones' => Zone::withCount(['branches', 'customers'])->orderBy('name')->paginate(50),
        ]);
    }

    public function create()
    {
        return view('admin.zones.create');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $zone = Zone::create($data);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => 'Zone created.', 'zone' => $zone]);
        }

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
        $data = $this->validated($request, $zone->id);
        $zone->update($data);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => 'Zone updated.', 'zone' => $zone]);
        }

        return redirect()->route('admin.zones.index')->with('success', 'Zone updated.');
    }

    public function destroy(Zone $zone)
    {
        if ($zone->customers()->exists()) {
            if (request()->wantsJson()) {
                return response()->json(['ok' => false, 'message' => 'Zone has customers assigned. Reassign them first.'], 422);
            }
            return back()->withErrors(['delete' => 'Zone has customers assigned. Reassign them first.']);
        }

        $zone->delete();

        if (request()->wantsJson()) {
            return response()->json(['ok' => true, 'message' => 'Zone deleted.']);
        }

        return redirect()->route('admin.zones.index')->with('success', 'Zone deleted.');
    }

    /** Get customers in a zone (for count click). */
    public function zoneCustomers(Zone $zone)
    {
        $customers = $zone->customers()
            ->with('package')
            ->orderBy('full_name')
            ->get(['id', 'customer_id', 'full_name', 'pppoe_username', 'phone_primary', 'status', 'expiration_date', 'previous_due', 'package_id']);

        return response()->json(['ok' => true, 'zone' => $zone->name, 'customers' => $customers]);
    }

    /** Export zones to Excel. */
    public function export()
    {
        return Excel::download(new ZonesExport, 'zones_' . now()->format('Ymd_His') . '.xlsx');
    }

    /** Import zones from Excel. */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:2048',
        ]);

        try {
            Excel::import(new ZonesImport, $request->file('file'));
            return response()->json(['ok' => true, 'message' => 'Zones imported successfully.']);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => 'Import failed: ' . $e->getMessage()], 422);
        }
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
