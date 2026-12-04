<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\DriverTrip;
use App\Models\DriverTripLog;
use App\Models\Fleet;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TripController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $trips = DriverTrip::with('fleet')
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(15);

        $activeTrip = DriverTrip::where('user_id', $user->id)
            ->where('status', 'berjalan')
            ->latest()
            ->first();

        $fleets = Fleet::orderByRaw('COALESCE(order_number, 999999) ASC')->get();
        $ratePerKm = (float) (SiteSetting::where('key', 'driver_rate_per_km')->value('value') ?? 2500);

        $lastKmByFleet = DriverTrip::whereNotNull('fleet_id')
            ->whereNotNull('km_end')
            ->orderByDesc('ended_at')
            ->orderByDesc('id')
            ->get()
            ->unique('fleet_id')
            ->pluck('km_end', 'fleet_id');

        return view('driver.trips.index', compact('trips', 'activeTrip', 'fleets', 'ratePerKm', 'lastKmByFleet'));
    }

    public function start(Request $request)
    {
        $user = Auth::user();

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

        DriverTripLog::create([
            'driver_trip_id' => $trip->id,
            'latitude' => $validated['start_latitude'],
            'longitude' => $validated['start_longitude'],
            'speed_kmh' => 0,
            'recorded_at' => now(),
        ]);

        return redirect()->route('driver.trips.index')->with('success', 'Keberangkatan tercatat! GPS Tracking rute aktif.');
    }

    public function complete(Request $request, $id)
    {
        $trip = DriverTrip::where('user_id', Auth::id())->findOrFail($id);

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
        $locName = 'end_loc_' . Auth::id() . '_' . time() . '_' . uniqid() . '.' . $locFile->getClientOriginalExtension();
        $locFile->move($uploadDir, $locName);

        $kmFile = $request->file('end_speedometer_photo');
        $kmName = 'end_km_' . Auth::id() . '_' . time() . '_' . uniqid() . '.' . $kmFile->getClientOriginalExtension();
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

        return redirect()->route('driver.trips.index')->with('success', 'Perjalanan selesai! Jarak: ' . number_format($trip->distance_km) . ' km • Total: Rp ' . number_format($trip->grand_total, 0, ',', '.'));
    }
}
