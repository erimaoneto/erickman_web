<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DriverTrip;
use App\Models\Fleet;
use App\Models\GtmModule;
use App\Models\SiteSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DriverTripController extends Controller
{
    public function index(Request $request)
    {
        $query = DriverTrip::with(['fleet:id,plate_number,vehicle_name', 'driver:id,name,email,phone']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('driver_name', 'like', "%{$search}%")
                  ->orWhere('plate_number', 'like', "%{$search}%")
                  ->orWhere('destination', 'like', "%{$search}%")
                  ->orWhere('no_dn', 'like', "%{$search}%")
                  ->orWhere('storage_code', 'like', "%{$search}%")
                  ->orWhere('tarik_storage', 'like', "%{$search}%")
                  ->orWhere('pengisian', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('started_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('started_at', '<=', $request->date_to);
        }

        $summaryQuery = clone $query;
        $summary = [
            'total_distance_km' => (int) $summaryQuery->sum('distance_km'),
            'total_grand_amount' => (float) $summaryQuery->selectRaw('COALESCE(SUM(CASE WHEN grand_total > 0 THEN grand_total ELSE total_amount END), 0) as agg')->value('agg'),
            'total_initial_balance' => (float) (clone $query)->sum('initial_balance'),
            'total_balance_difference' => (float) (clone $query)->sum('balance_difference'),
        ];

        $trips = $query->latest()->paginate(20);
        $ratePerKm = (float) (SiteSetting::where('key', 'driver_rate_per_km')->value('value') ?? 2500);

        $stats = [
            'total' => DriverTrip::count(),
            'berjalan' => DriverTrip::where('status', 'berjalan')->count(),
            'selesai' => DriverTrip::where('status', 'selesai')->count(),
            'disetujui' => DriverTrip::where('status', 'disetujui')->count(),
        ];

        return view('admin.driver_trips.index', compact('trips', 'ratePerKm', 'stats', 'summary'));
    }

    public function create()
    {
        $drivers = User::where('role', 'supir')->orderBy('name')->get();
        $fleets = Fleet::orderByRaw('COALESCE(order_number, 999999) ASC')->get();
        $gtms = GtmModule::orderBy('tube_code')->get();
        $ratePerKm = (float) (SiteSetting::where('key', 'driver_rate_per_km')->value('value') ?? 2500);

        return view('admin.driver_trips.form', compact('drivers', 'fleets', 'gtms', 'ratePerKm'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'driver_name' => 'required|string|max:120',
            'fleet_id' => 'nullable|exists:fleets,id',
            'plate_number' => 'required_without:fleet_id|nullable|string|max:30',
            'destination' => 'nullable|string|max:180',
            'no_dn' => 'nullable|string|max:100',
            'storage_code' => 'nullable|string|max:100',
            'tarik_storage' => 'nullable|string|max:100',
            'pengisian' => 'nullable|string|max:100',
            'km_start' => 'required|integer|min:0',
            'km_end' => 'nullable|integer|gte:km_start',
            'started_at' => 'nullable|date',
            'ended_at' => 'nullable|date',
            'toll_amount' => 'nullable|numeric|min:0',
            'retribusi_amount' => 'nullable|numeric|min:0',
            'cor_amount' => 'nullable|numeric|min:0',
            'initial_balance' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:berjalan,selesai,disetujui,ditolak',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $plateNumber = $validated['plate_number'] ?? '';
        if (!empty($validated['fleet_id'])) {
            $fleet = Fleet::find($validated['fleet_id']);
            if ($fleet) {
                $plateNumber = $fleet->plate_number;
            }
        }

        $userId = $validated['user_id'] ?? $request->user()->id;
        $ratePerKm = (float) (SiteSetting::where('key', 'driver_rate_per_km')->value('value') ?? 2500);

        $trip = new DriverTrip([
            'user_id' => $userId,
            'fleet_id' => $validated['fleet_id'] ?? null,
            'driver_name' => $validated['driver_name'],
            'plate_number' => strtoupper($plateNumber),
            'destination' => $validated['destination'] ?? null,
            'no_dn' => $validated['no_dn'] ?? null,
            'storage_code' => $validated['storage_code'] ?? null,
            'tarik_storage' => $validated['tarik_storage'] ?? null,
            'pengisian' => $validated['pengisian'] ?? null,
            'km_start' => $validated['km_start'],
            'km_end' => $validated['km_end'] ?? null,
            'started_at' => !empty($validated['started_at']) ? Carbon::parse($validated['started_at']) : now(),
            'ended_at' => !empty($validated['ended_at']) ? Carbon::parse($validated['ended_at']) : (!empty($validated['km_end']) ? now() : null),
            'rate_per_km' => $ratePerKm,
            'toll_amount' => $validated['toll_amount'] ?? 0,
            'retribusi_amount' => $validated['retribusi_amount'] ?? 0,
            'cor_amount' => $validated['cor_amount'] ?? 0,
            'initial_balance' => $validated['initial_balance'] ?? 0,
            'status' => $validated['status'] ?? (!empty($validated['km_end']) ? 'selesai' : 'berjalan'),
            'admin_notes' => $validated['admin_notes'] ?? null,
        ]);

        $trip->recalculateFinancials();
        $trip->save();

        return redirect()->route('admin.driver_trips.show', $trip->id)->with('success', 'Data perjalanan & saldo supir berhasil disimpan.');
    }

    public function show($id)
    {
        $trip = DriverTrip::with(['fleet', 'driver', 'routeLogs'])->findOrFail($id);

        return view('admin.driver_trips.show', compact('trip'));
    }

    public function edit($id)
    {
        $trip = DriverTrip::findOrFail($id);
        $drivers = User::where('role', 'supir')->orderBy('name')->get();
        $fleets = Fleet::orderByRaw('COALESCE(order_number, 999999) ASC')->get();
        $gtms = GtmModule::orderBy('tube_code')->get();
        $ratePerKm = (float) ($trip->rate_per_km ?: SiteSetting::where('key', 'driver_rate_per_km')->value('value') ?: 2500);

        return view('admin.driver_trips.form', compact('trip', 'drivers', 'fleets', 'gtms', 'ratePerKm'));
    }

    public function update(Request $request, $id)
    {
        $trip = DriverTrip::findOrFail($id);

        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'driver_name' => 'required|string|max:120',
            'fleet_id' => 'nullable|exists:fleets,id',
            'plate_number' => 'required_without:fleet_id|nullable|string|max:30',
            'destination' => 'nullable|string|max:180',
            'no_dn' => 'nullable|string|max:100',
            'storage_code' => 'nullable|string|max:100',
            'tarik_storage' => 'nullable|string|max:100',
            'pengisian' => 'nullable|string|max:100',
            'km_start' => 'required|integer|min:0',
            'km_end' => 'nullable|integer|gte:km_start',
            'started_at' => 'nullable|date',
            'ended_at' => 'nullable|date',
            'toll_amount' => 'nullable|numeric|min:0',
            'retribusi_amount' => 'nullable|numeric|min:0',
            'cor_amount' => 'nullable|numeric|min:0',
            'initial_balance' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:berjalan,selesai,disetujui,ditolak',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $plateNumber = $validated['plate_number'] ?? $trip->plate_number;
        if (!empty($validated['fleet_id'])) {
            $fleet = Fleet::find($validated['fleet_id']);
            if ($fleet) {
                $plateNumber = $fleet->plate_number;
            }
        }

        $trip->fill([
            'user_id' => $validated['user_id'] ?? $trip->user_id,
            'fleet_id' => $validated['fleet_id'] ?? $trip->fleet_id,
            'driver_name' => $validated['driver_name'],
            'plate_number' => strtoupper($plateNumber),
            'destination' => $validated['destination'] ?? null,
            'no_dn' => $validated['no_dn'] ?? null,
            'storage_code' => $validated['storage_code'] ?? null,
            'tarik_storage' => $validated['tarik_storage'] ?? null,
            'pengisian' => $validated['pengisian'] ?? null,
            'km_start' => $validated['km_start'],
            'km_end' => $validated['km_end'] ?? null,
            'started_at' => !empty($validated['started_at']) ? Carbon::parse($validated['started_at']) : $trip->started_at,
            'ended_at' => !empty($validated['ended_at']) ? Carbon::parse($validated['ended_at']) : $trip->ended_at,
            'toll_amount' => $validated['toll_amount'] ?? 0,
            'retribusi_amount' => $validated['retribusi_amount'] ?? 0,
            'cor_amount' => $validated['cor_amount'] ?? 0,
            'initial_balance' => $validated['initial_balance'] ?? 0,
            'status' => $validated['status'] ?? $trip->status,
            'admin_notes' => $validated['admin_notes'] ?? null,
        ]);

        $trip->recalculateFinancials();
        $trip->save();

        return redirect()->route('admin.driver_trips.show', $trip->id)->with('success', 'Data perjalanan & saldo supir berhasil diperbarui.');
    }

    public function updateRate(Request $request)
    {
        $validated = $request->validate([
            'driver_rate_per_km' => 'required|numeric|min:0',
        ]);

        SiteSetting::updateOrCreate(
            ['key' => 'driver_rate_per_km'],
            [
                'value' => (string) $validated['driver_rate_per_km'],
                'group' => 'driver',
                'type' => 'number',
                'label' => 'Tarif Perjalanan Supir per Km (Rp)',
            ]
        );

        return redirect()->route('admin.driver_trips.index')->with('success', 'Tarif perjalanan supir per km berhasil diperbarui menjadi Rp ' . number_format($validated['driver_rate_per_km'], 0, ',', '.'));
    }

    public function verify(Request $request, $id)
    {
        $trip = DriverTrip::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:disetujui,ditolak',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $trip->update($validated);

        return redirect()->route('admin.driver_trips.show', $trip->id)->with('success', 'Status laporan perjalanan berhasil diperbarui.');
    }
}
