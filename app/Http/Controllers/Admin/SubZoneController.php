<?php

namespace App\Http\Controllers\Admin;

use App\Exports\SubZonesExport;
use App\Http\Controllers\Controller;
use App\Imports\SubZonesImport;
use App\Models\SubZone;
use App\Models\Zone;
use App\Support\SubZoneSchema;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class SubZoneController extends Controller
{
    public function index()
    {
        return view('admin.subzones.index', [
            'subZones' => SubZone::with('zone')->withCount('customers')->orderBy('name')->paginate(50),
            'zones' => Zone::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'zone_id' => 'required|exists:zones,id',
            'name' => ['required', 'string', 'max:255', 'unique:sub_zones,name'],
            'name_bn' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        SubZoneSchema::ensureReady();
        $subZone = SubZone::create($data);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => 'Sub Zone created.', 'subZone' => $subZone]);
        }

        return redirect()->route('admin.subzones.index')->with('success', 'Sub Zone created.');
    }

    public function update(Request $request, SubZone $subZone)
    {
        $data = $request->validate([
            'zone_id' => 'required|exists:zones,id',
            'name' => ['required', 'string', 'max:255', Rule::unique('sub_zones', 'name')->ignore($subZone->id)],
            'name_bn' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        SubZoneSchema::ensureReady();
        $subZone->update($data);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => 'Sub Zone updated.', 'subZone' => $subZone]);
        }

        return redirect()->route('admin.subzones.index')->with('success', 'Sub Zone updated.');
    }

    public function destroy(SubZone $subZone)
    {
        if ($subZone->customers()->exists()) {
            if (request()->wantsJson()) {
                return response()->json(['ok' => false, 'message' => 'Sub Zone has customers assigned. Reassign them first.'], 422);
            }

            return back()->withErrors(['delete' => 'Sub Zone has customers assigned. Reassign them first.']);
        }

        $subZone->delete();

        if (request()->wantsJson()) {
            return response()->json(['ok' => true, 'message' => 'Sub Zone deleted.']);
        }

        return redirect()->route('admin.subzones.index')->with('success', 'Sub Zone deleted.');
    }

    /** Get customers in a sub zone (for count click). */
    public function subZoneCustomers(SubZone $subZone)
    {
        $customers = $subZone->customers()
            ->with('package')
            ->orderBy('full_name')
            ->get(['id', 'customer_id', 'full_name', 'pppoe_username', 'phone_primary', 'status', 'expiration_date', 'previous_due', 'package_id']);

        return response()->json(['ok' => true, 'subZone' => $subZone->name, 'customers' => $customers]);
    }

    /** Export sub zones to Excel. */
    public function export()
    {
        return Excel::download(new SubZonesExport, 'sub_zones_'.now()->format('Ymd_His').'.xlsx');
    }

    /** Import sub zones from Excel. */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:2048',
        ]);

        try {
            SubZoneSchema::ensureReady();
            Excel::import(new SubZonesImport, $request->file('file'));

            return response()->json(['ok' => true, 'message' => 'Sub Zones imported successfully.']);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => 'Import failed: '.$e->getMessage()], 422);
        }
    }
}
