<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DriverTrip;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class DriverTripController extends Controller
{
    public function index(Request $request)
    {
        $query = DriverTrip::with(['fleet:id,plate_number,vehicle_name', 'driver:id,name,email']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('driver_name', 'like', "%{$search}%")
                  ->orWhere('plate_number', 'like', "%{$search}%")
                  ->orWhere('destination', 'like', "%{$search}%");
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

        $trips = $query->latest()->paginate(20);
        $ratePerKm = (float) (SiteSetting::where('key', 'driver_rate_per_km')->value('value') ?? 2500);

        $stats = [
            'total' => DriverTrip::count(),
            'berjalan' => DriverTrip::where('status', 'berjalan')->count(),
            'selesai' => DriverTrip::where('status', 'selesai')->count(),
            'disetujui' => DriverTrip::where('status', 'disetujui')->count(),
        ];

        return view('admin.driver_trips.index', compact('trips', 'ratePerKm', 'stats'));
    }

    public function show($id)
    {
        $trip = DriverTrip::with(['fleet', 'driver', 'routeLogs'])->findOrFail($id);

        return view('admin.driver_trips.show', compact('trip'));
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
