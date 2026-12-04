<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DriverTrip;
use App\Models\DriverTripLog;
use App\Models\Fleet;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class DriverTripApiController extends Controller
{
    public function fleets()
    {
        $fleets = Fleet::select('id', 'order_number', 'plate_number', 'vehicle_name', 'type', 'status')
            ->orderByRaw('COALESCE(order_number, 999999) ASC')
            ->orderBy('id', 'asc')
            ->get();

        $lastKmByFleet = DriverTrip::whereNotNull('fleet_id')
            ->whereNotNull('km_end')
            ->orderByDesc('ended_at')
            ->orderByDesc('id')
            ->get()
            ->unique('fleet_id')
            ->pluck('km_end', 'fleet_id');

        $fleets->transform(function ($fleet) use ($lastKmByFleet) {
            $fleet->last_km_end = $lastKmByFleet[$fleet->id] ?? null;
            return $fleet;
        });

        return response()->json([
            'success' => true,
            'data' => $fleets,
        ]);
    }

    public function getRate()
    {
        $rate = (float) (SiteSetting::where('key', 'driver_rate_per_km')->value('value') ?? 2500);

        return response()->json([
            'success' => true,
            'driver_rate_per_km' => $rate,
        ]);
    }

    public function updateRate(Request $request)
    {
        if ($request->user()->role !== 'superadmin') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Khusus Admin.'], 403);
        }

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

        return response()->json([
            'success' => true,
            'message' => 'Tarif per km berhasil diperbarui.',
            'driver_rate_per_km' => (float) $validated['driver_rate_per_km'],
        ]);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $query = DriverTrip::with(['fleet:id,plate_number,vehicle_name', 'driver:id,name,email']);

        if ($user->role === 'supir') {
            $query->where('user_id', $user->id);
        } elseif ($user->role !== 'superadmin' && $user->role !== 'keuangan') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $summary = [
            'total_distance_km' => (int) (clone $query)->sum('distance_km'),
            'total_grand_amount' => (float) (clone $query)->selectRaw('COALESCE(SUM(CASE WHEN grand_total > 0 THEN grand_total ELSE total_amount END), 0) as agg')->value('agg'),
            'total_initial_balance' => (float) (clone $query)->sum('initial_balance'),
            'total_balance_difference' => (float) (clone $query)->sum('balance_difference'),
        ];

        $trips = $query->latest()->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $trips,
            'summary' => $summary,
        ]);
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();
        $trip = DriverTrip::with(['fleet', 'driver:id,name,email,phone', 'routeLogs'])->findOrFail($id);

        if ($user->role === 'supir' && $trip->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $trip,
        ]);
    }

    public function start(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'driver_name' => 'nullable|string|max:120',
            'fleet_id' => 'nullable|exists:fleets,id',
            'plate_number' => 'required_without:fleet_id|nullable|string|max:30',
            'destination' => 'nullable|string|max:180',
            'no_dn' => 'nullable|string|max:100',
            'storage_code' => 'nullable|string|max:100',
            'tarik_storage' => 'nullable|string|max:100',
            'pengisian' => 'nullable|string|max:100',
            'km_start' => 'required|integer|min:0',
            'started_at' => 'nullable|date',
            'start_latitude' => 'required|numeric|between:-90,90',
            'start_longitude' => 'required|numeric|between:-180,180',
            'start_location_photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:10240',
            'start_speedometer_photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:10240',
        ]);

        $plateNumber = $validated['plate_number'] ?? '';
        if (!empty($validated['fleet_id'])) {
            $fleet = Fleet::find($validated['fleet_id']);
            if ($fleet) {
                $plateNumber = $fleet->plate_number;
            }
        }

        $uploadDir = public_path('uploads/driver_trips');
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $locFile = $request->file('start_location_photo');
        $locName = 'start_loc_' . $user->id . '_' . time() . '_' . uniqid() . '.' . $locFile->getClientOriginalExtension();
        $locFile->move($uploadDir, $locName);

        $kmFile = $request->file('start_speedometer_photo');
        $kmName = 'start_km_' . $user->id . '_' . time() . '_' . uniqid() . '.' . $kmFile->getClientOriginalExtension();
        $kmFile->move($uploadDir, $kmName);

        $ratePerKm = (float) (SiteSetting::where('key', 'driver_rate_per_km')->value('value') ?? 2500);

        $trip = DriverTrip::create([
            'user_id' => $user->id,
            'fleet_id' => $validated['fleet_id'] ?? null,
            'driver_name' => $validated['driver_name'] ?: $user->name,
            'plate_number' => strtoupper($plateNumber),
            'destination' => $validated['destination'] ?? null,
            'no_dn' => $validated['no_dn'] ?? null,
            'storage_code' => $validated['storage_code'] ?? null,
            'tarik_storage' => $validated['tarik_storage'] ?? null,
            'pengisian' => $validated['pengisian'] ?? null,
            'km_start' => $validated['km_start'],
            'start_location_photo' => '/uploads/driver_trips/' . $locName,
            'start_speedometer_photo' => '/uploads/driver_trips/' . $kmName,
            'start_latitude' => $validated['start_latitude'],
            'start_longitude' => $validated['start_longitude'],
            'started_at' => !empty($validated['started_at']) ? \Carbon\Carbon::parse($validated['started_at']) : now(),
            'rate_per_km' => $ratePerKm,
            'status' => 'berjalan',
        ]);

        // Initial GPS log point
        DriverTripLog::create([
            'driver_trip_id' => $trip->id,
            'latitude' => $validated['start_latitude'],
            'longitude' => $validated['start_longitude'],
            'speed_kmh' => 0,
            'recorded_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Perjalanan dimulai. Tracking GPS aktif.',
            'data' => $trip->load('routeLogs'),
        ], 201);
    }

    public function track(Request $request, $id)
    {
        $trip = DriverTrip::findOrFail($id);
        if ($request->user()->role === 'supir' && $trip->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if ($trip->status !== 'berjalan') {
            return response()->json(['success' => false, 'message' => 'Perjalanan sudah selesai.'], 422);
        }

        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'speed_kmh' => 'nullable|numeric|min:0|max:250',
        ]);

        $log = DriverTripLog::create([
            'driver_trip_id' => $trip->id,
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'speed_kmh' => $validated['speed_kmh'] ?? null,
            'recorded_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $log,
        ]);
    }

    public function complete(Request $request, $id)
    {
        $trip = DriverTrip::findOrFail($id);
        if ($request->user()->role === 'supir' && $trip->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'km_end' => 'required|integer|gt:' . $trip->km_start,
            'ended_at' => 'nullable|date',
            'tarik_storage' => 'nullable|string|max:100',
            'toll_amount' => 'nullable|numeric|min:0',
            'retribusi_amount' => 'nullable|numeric|min:0',
            'cor_amount' => 'nullable|numeric|min:0',
            'end_latitude' => 'required|numeric|between:-90,90',
            'end_longitude' => 'required|numeric|between:-180,180',
            'end_location_photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:10240',
            'end_speedometer_photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:10240',
        ], [
            'km_end.gt' => 'Angka speedometer akhir harus lebih besar dari speedometer awal (' . $trip->km_start . ' km).',
        ]);

        $uploadDir = public_path('uploads/driver_trips');
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $locFile = $request->file('end_location_photo');
        $locName = 'end_loc_' . $trip->user_id . '_' . time() . '_' . uniqid() . '.' . $locFile->getClientOriginalExtension();
        $locFile->move($uploadDir, $locName);

        $kmFile = $request->file('end_speedometer_photo');
        $kmName = 'end_km_' . $trip->user_id . '_' . time() . '_' . uniqid() . '.' . $kmFile->getClientOriginalExtension();
        $kmFile->move($uploadDir, $kmName);

        $ratePerKm = (float) (SiteSetting::where('key', 'driver_rate_per_km')->value('value') ?? $trip->rate_per_km ?? 2500);

        $trip->fill([
            'km_end' => $validated['km_end'],
            'tarik_storage' => $validated['tarik_storage'] ?? $trip->tarik_storage,
            'toll_amount' => $validated['toll_amount'] ?? 0,
            'retribusi_amount' => $validated['retribusi_amount'] ?? 0,
            'cor_amount' => $validated['cor_amount'] ?? 0,
            'end_location_photo' => '/uploads/driver_trips/' . $locName,
            'end_speedometer_photo' => '/uploads/driver_trips/' . $kmName,
            'end_latitude' => $validated['end_latitude'],
            'end_longitude' => $validated['end_longitude'],
            'ended_at' => !empty($validated['ended_at']) ? \Carbon\Carbon::parse($validated['ended_at']) : now(),
            'rate_per_km' => $ratePerKm,
            'status' => 'selesai',
        ]);
        $trip->recalculateFinancials();
        $trip->save();

        DriverTripLog::create([
            'driver_trip_id' => $trip->id,
            'latitude' => $validated['end_latitude'],
            'longitude' => $validated['end_longitude'],
            'speed_kmh' => 0,
            'recorded_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Perjalanan selesai! Jarak dan total klaim telah dihitung otomatis.',
            'data' => $trip->fresh(['fleet', 'routeLogs']),
        ]);
    }

    public function store(Request $request)
    {
        if (!in_array($request->user()->role, ['superadmin', 'keuangan'])) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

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
            'toll_amount' => 'nullable|numeric|min:0',
            'retribusi_amount' => 'nullable|numeric|min:0',
            'cor_amount' => 'nullable|numeric|min:0',
            'initial_balance' => 'nullable|numeric|min:0',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $plateNumber = $validated['plate_number'] ?? '';
        if (!empty($validated['fleet_id'])) {
            $fleet = Fleet::find($validated['fleet_id']);
            if ($fleet) $plateNumber = $fleet->plate_number;
        }

        $ratePerKm = (float) (SiteSetting::where('key', 'driver_rate_per_km')->value('value') ?? 2500);
        $trip = new DriverTrip([
            'user_id' => $validated['user_id'] ?? $request->user()->id,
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
            'started_at' => now(),
            'ended_at' => !empty($validated['km_end']) ? now() : null,
            'rate_per_km' => $ratePerKm,
            'toll_amount' => $validated['toll_amount'] ?? 0,
            'retribusi_amount' => $validated['retribusi_amount'] ?? 0,
            'cor_amount' => $validated['cor_amount'] ?? 0,
            'initial_balance' => $validated['initial_balance'] ?? 0,
            'status' => !empty($validated['km_end']) ? 'selesai' : 'berjalan',
            'admin_notes' => $validated['admin_notes'] ?? null,
        ]);
        $trip->recalculateFinancials();
        $trip->save();

        return response()->json([
            'success' => true,
            'message' => 'Data perjalanan & saldo berhasil ditambahkan.',
            'data' => $trip,
        ], 201);
    }

    public function updateFinance(Request $request, $id)
    {
        if (!in_array($request->user()->role, ['superadmin', 'keuangan'])) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $trip = DriverTrip::findOrFail($id);
        $validated = $request->validate([
            'no_dn' => 'nullable|string|max:100',
            'storage_code' => 'nullable|string|max:100',
            'tarik_storage' => 'nullable|string|max:100',
            'pengisian' => 'nullable|string|max:100',
            'destination' => 'nullable|string|max:180',
            'toll_amount' => 'nullable|numeric|min:0',
            'retribusi_amount' => 'nullable|numeric|min:0',
            'cor_amount' => 'nullable|numeric|min:0',
            'initial_balance' => 'nullable|numeric|min:0',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $trip->fill($validated);
        $trip->recalculateFinancials();
        $trip->save();

        return response()->json([
            'success' => true,
            'message' => 'Saldo & rincian biaya perjalanan berhasil diperbarui.',
            'data' => $trip->fresh(['fleet', 'driver', 'routeLogs']),
        ]);
    }

    public function verify(Request $request, $id)
    {
        if (!in_array($request->user()->role, ['superadmin', 'keuangan'])) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $trip = DriverTrip::findOrFail($id);
        $validated = $request->validate([
            'status' => 'required|in:disetujui,ditolak',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $trip->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Status perjalanan berhasil diperbarui.',
            'data' => $trip,
        ]);
    }
}
