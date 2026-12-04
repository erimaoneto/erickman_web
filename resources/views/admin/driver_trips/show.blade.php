@extends('layouts.admin')

@section('title', 'Detail Perjalanan Supir - PT Erickman')
@section('page_title', 'Detail Perjalanan & Tracking Peta Supir')

@section('content')
<div class="space-y-6">

    <!-- Back & Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <a href="{{ route('admin.driver_trips.index') }}" class="text-xs font-semibold text-slate-500 hover:text-navy-900 inline-flex items-center gap-1.5 mb-2">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali ke Tabel Perjalanan Supir</span>
            </a>
            <h1 class="text-2xl font-bold text-navy-900">{{ $trip->driver_name }} &mdash; {{ $trip->plate_number }}</h1>
            <p class="text-xs text-slate-500">
                @if($trip->destination)
                    Tujuan / Project: <strong class="text-indigo-700">{{ $trip->destination }}</strong> &bull;
                @endif
                Berangkat: {{ $trip->started_at ? $trip->started_at->format('d M Y, H:i') : '-' }}
                @if($trip->ended_at)
                    &bull; Tiba: {{ $trip->ended_at->format('d M Y, H:i') }}
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="copyWaRecap()" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm inline-flex items-center gap-1.5 transition">
                <i class="fa-brands fa-whatsapp text-sm"></i>
                <span id="btn-wa-text">Salin Rekap WA</span>
            </button>
            <a href="{{ route('admin.driver_trips.edit', $trip->id) }}" class="px-3.5 py-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-sm inline-flex items-center gap-1.5 transition">
                <i class="fa-solid fa-pen"></i>
                <span>Edit / Isi Saldo</span>
            </a>
            @if($trip->status === 'berjalan')
                <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">Sedang Di Jalan (Live)</span>
            @elseif($trip->status === 'selesai')
                <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800 border border-blue-200">Tiba &bull; Menunggu Verifikasi</span>
            @elseif($trip->status === 'disetujui')
                <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">Disetujui</span>
            @else
                <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">Ditolak</span>
            @endif
        </div>
    </div>

    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
        <i class="fa-solid fa-circle-check text-emerald-600"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-sm">
            <span class="text-xs text-slate-500 block">Speedometer Awal</span>
            <span class="text-xl font-extrabold font-mono text-navy-900 mt-1 block">{{ number_format($trip->km_start, 0, ',', '.') }} km</span>
            <span class="text-[11px] text-slate-400 block mt-0.5">Berangkat: {{ $trip->started_at ? $trip->started_at->format('d/m/Y H:i') : '-' }}</span>
        </div>
        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-sm">
            <span class="text-xs text-slate-500 block">Speedometer Akhir</span>
            <span class="text-xl font-extrabold font-mono text-navy-900 mt-1 block">{{ $trip->km_end ? number_format($trip->km_end, 0, ',', '.') . ' km' : 'Belum Tiba' }}</span>
            <span class="text-[11px] text-slate-400 block mt-0.5">Tiba: {{ $trip->ended_at ? $trip->ended_at->format('d/m/Y H:i') : 'Dalam Perjalanan' }}</span>
        </div>
        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-sm">
            <span class="text-xs text-slate-500 block">Selisih Jarak &times; Tarif/Km</span>
            <span class="text-xl font-extrabold font-mono text-indigo-700 mt-1 block">
                {{ $trip->distance_km !== null ? number_format($trip->distance_km, 0, ',', '.') . ' km' : '-' }}
            </span>
            <span class="text-[11px] text-slate-400">Tarif: Rp {{ number_format($trip->rate_per_km, 0, ',', '.') }}/km</span>
        </div>
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 shadow-sm">
            <span class="text-xs text-emerald-700 font-semibold block">Total Biaya (Grand Total)</span>
            <span class="text-xl font-extrabold font-mono text-emerald-800 mt-1 block">
                Rp {{ number_format($trip->grand_total > 0 ? $trip->grand_total : $trip->total_amount, 0, ',', '.') }}
            </span>
            <span class="text-[11px] text-emerald-700 block mt-0.5">Km: Rp {{ number_format($trip->total_amount, 0, ',', '.') }}</span>
        </div>
    </div>

    <!-- Rincian Operasional CNG & Saldo Keuangan -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 text-xs">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
            <h3 class="text-sm font-bold text-navy-900 border-b border-slate-100 pb-2">Data Pengiriman CNG</h3>
            <div class="grid grid-cols-2 gap-3">
                <div><span class="text-slate-400 block">NO DN</span><span class="font-mono font-bold text-slate-900">{{ $trip->no_dn ?: '-' }}</span></div>
                <div><span class="text-slate-400 block">Customer / Tujuan</span><span class="font-bold text-slate-900">{{ $trip->destination ?: '-' }}</span></div>
                <div><span class="text-slate-400 block">Storage</span><span class="font-mono font-bold text-slate-900">{{ $trip->storage_code ?: '-' }}</span></div>
                <div><span class="text-slate-400 block">Tarik Storage</span><span class="font-mono font-bold text-slate-900">{{ $trip->tarik_storage ?: '-' }}</span></div>
                <div><span class="text-slate-400 block">Pengisian</span><span class="font-bold text-slate-900">{{ $trip->pengisian ?: '-' }}</span></div>
                <div><span class="text-slate-400 block">No. HP Supir</span><span class="font-mono font-bold text-slate-900">{{ $trip->driver?->phone ?? '-' }}</span></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
            <h3 class="text-sm font-bold text-navy-900 border-b border-slate-100 pb-2">Rekap Biaya &amp; Saldo Supir</h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 font-mono">
                <div><span class="text-slate-400 font-sans block">Biaya Km</span><span class="font-bold text-slate-900">Rp {{ number_format($trip->total_amount, 0, ',', '.') }}</span></div>
                <div><span class="text-slate-400 font-sans block">Toll</span><span class="font-bold text-slate-900">Rp {{ number_format($trip->toll_amount ?? 0, 0, ',', '.') }}</span></div>
                <div><span class="text-slate-400 font-sans block">Retribusi</span><span class="font-bold text-slate-900">Rp {{ number_format($trip->retribusi_amount ?? 0, 0, ',', '.') }}</span></div>
                <div><span class="text-slate-400 font-sans block">Cor</span><span class="font-bold text-slate-900">Rp {{ number_format($trip->cor_amount ?? 0, 0, ',', '.') }}</span></div>
                <div><span class="text-slate-400 font-sans block">Saldo Awal</span><span class="font-bold text-indigo-700">Rp {{ number_format($trip->initial_balance ?? 0, 0, ',', '.') }}</span></div>
                <div>
                    @if(($trip->balance_difference ?? 0) < 0)
                    <span class="text-rose-600 font-sans font-bold block">Minus Saldo</span>
                    <span class="font-extrabold text-rose-600">Rp {{ number_format(abs($trip->balance_difference), 0, ',', '.') }}</span>
                    @else
                    <span class="text-emerald-700 font-sans font-bold block">Sisa Saldo</span>
                    <span class="font-extrabold text-emerald-700">Rp {{ number_format($trip->balance_difference ?? 0, 0, ',', '.') }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Map & Route Tracking + Photos -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Interactive Leaflet Map -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-navy-900">Peta Lokasi Supir &amp; Tracking Jalan</h2>
                    <p class="text-xs text-slate-500">Menampilkan titik awal, jalur tracking GPS yang dilalui supir, dan posisi terkini/tiba.</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">
                    {{ $trip->routeLogs->count() }} Titik GPS
                </span>
            </div>

            <div id="trip-map" class="w-full h-80 sm:h-96 rounded-2xl border border-slate-200 z-0"></div>

            <div class="flex flex-wrap items-center gap-4 text-xs text-slate-500 pt-1">
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-blue-600 inline-block"></span> Lokasi Keberangkatan</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-4 h-1 bg-indigo-600 inline-block rounded"></span> Jalur Tracking Jalan Supir</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-emerald-600 inline-block"></span> Posisi Supir / Tiba</span>
            </div>
        </div>

        <!-- 4 Proof Photos & Admin Verification -->
        <div class="lg:col-span-5 space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
                <h2 class="text-sm font-bold text-navy-900">Bukti Foto Lapangan</h2>
                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="space-y-1.5">
                        <span class="font-bold text-slate-600 block">1. Foto Lokasi Awal</span>
                        @if($trip->start_location_photo)
                            <a href="{{ asset($trip->start_location_photo) }}" target="_blank" class="block aspect-video rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                                <img src="{{ asset($trip->start_location_photo) }}" alt="Lokasi Awal" class="w-full h-full object-cover">
                            </a>
                        @else
                            <div class="aspect-video rounded-xl bg-slate-50 border border-dashed border-slate-300 flex items-center justify-center text-slate-400">Tidak ada foto</div>
                        @endif
                    </div>

                    <div class="space-y-1.5">
                        <span class="font-bold text-slate-600 block">2. Foto Spedo Awal</span>
                        @if($trip->start_speedometer_photo)
                            <a href="{{ asset($trip->start_speedometer_photo) }}" target="_blank" class="block aspect-video rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                                <img src="{{ asset($trip->start_speedometer_photo) }}" alt="Speedometer Awal" class="w-full h-full object-cover">
                            </a>
                        @else
                            <div class="aspect-video rounded-xl bg-slate-50 border border-dashed border-slate-300 flex items-center justify-center text-slate-400">Tidak ada foto</div>
                        @endif
                    </div>

                    <div class="space-y-1.5">
                        <span class="font-bold text-slate-600 block">3. Foto Lokasi Tiba</span>
                        @if($trip->end_location_photo)
                            <a href="{{ asset($trip->end_location_photo) }}" target="_blank" class="block aspect-video rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                                <img src="{{ asset($trip->end_location_photo) }}" alt="Lokasi Tiba" class="w-full h-full object-cover">
                            </a>
                        @else
                            <div class="aspect-video rounded-xl bg-slate-50 border border-dashed border-slate-300 flex items-center justify-center text-slate-400">Belum tiba</div>
                        @endif
                    </div>

                    <div class="space-y-1.5">
                        <span class="font-bold text-slate-600 block">4. Foto Spedo Akhir</span>
                        @if($trip->end_speedometer_photo)
                            <a href="{{ asset($trip->end_speedometer_photo) }}" target="_blank" class="block aspect-video rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                                <img src="{{ asset($trip->end_speedometer_photo) }}" alt="Speedometer Akhir" class="w-full h-full object-cover">
                            </a>
                        @else
                            <div class="aspect-video rounded-xl bg-slate-50 border border-dashed border-slate-300 flex items-center justify-center text-slate-400">Belum tiba</div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Admin Verification Box -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
                <h2 class="text-sm font-bold text-navy-900">Verifikasi Laporan Admin</h2>
                <form action="{{ route('admin.driver_trips.verify', $trip->id) }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="block font-semibold text-slate-600 mb-1">Catatan Admin (Opsional)</label>
                        <textarea name="admin_notes" rows="2" placeholder="Catatan verifikasi..." class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:ring-2 focus:ring-brand-600 focus:outline-none">{{ old('admin_notes', $trip->admin_notes) }}</textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="submit" name="status" value="disetujui" class="py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-sm transition">
                            ✓ Setujui Laporan
                        </button>
                        <button type="submit" name="status" value="ditolak" class="py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold shadow-sm transition">
                            ✕ Tolak Laporan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

<!-- Leaflet CSS & JS (OpenStreetMap) -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const startLat = {{ $trip->start_latitude ?? -6.2914 }};
        const startLng = {{ $trip->start_longitude ?? 106.7982 }};
        const endLat = {{ $trip->end_latitude ?? 'null' }};
        const endLng = {{ $trip->end_longitude ?? 'null' }};
        const logs = @json($trip->routeLogs->map(fn($l) => [$l->latitude, $l->longitude, $l->recorded_at->format('H:i')]));

        const map = L.map('trip-map').setView([startLat, startLng], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        const boundsPoints = [];

        // Start Marker
        if (startLat && startLng) {
            const startMarker = L.circleMarker([startLat, startLng], {
                radius: 8,
                fillColor: '#2563eb',
                color: '#ffffff',
                weight: 2,
                fillOpacity: 1
            }).addTo(map).bindPopup('<strong>Lokasi Keberangkatan</strong><br>Speedometer: {{ number_format($trip->km_start) }} km');
            boundsPoints.push([startLat, startLng]);
        }

        // Route Polyline (Tracking Jalan)
        if (logs.length > 0) {
            const latlngs = logs.map(p => [p[0], p[1]]);
            L.polyline(latlngs, { color: '#4f46e5', weight: 4, opacity: 0.85 }).addTo(map);
            latlngs.forEach(pt => boundsPoints.push(pt));
        }

        // End / Last Known Marker
        const lastLog = logs.length > 0 ? logs[logs.length - 1] : null;
        const finalLat = endLat || (lastLog ? lastLog[0] : null);
        const finalLng = endLng || (lastLog ? lastLog[1] : null);

        if (finalLat && finalLng) {
            L.circleMarker([finalLat, finalLng], {
                radius: 9,
                fillColor: '#059669',
                color: '#ffffff',
                weight: 2,
                fillOpacity: 1
            }).addTo(map).bindPopup('<strong>{{ $trip->end_latitude ? "Lokasi Tiba" : "Posisi Terakhir Supir" }}</strong>');
            boundsPoints.push([finalLat, finalLng]);
        }

        if (boundsPoints.length > 1) {
            map.fitBounds(boundsPoints, { padding: [30, 30] });
        }
        setTimeout(() => map.invalidateSize(), 250);
    });

    function copyWaRecap() {
        const text = [
            @json($trip->plate_number),
            'Drv : ' + @json($trip->driver_name . ($trip->driver?->phone ? ' ' . $trip->driver->phone : '')),
            'NO DN : ' + @json($trip->no_dn ?: '-'),
            'Storage : ' + @json($trip->storage_code ?: '-'),
            'Customer : ' + @json($trip->destination ?: '-'),
            '',
            'Tarik Storage : ' + @json($trip->tarik_storage ?: '-'),
            'Pengisian : ' + @json($trip->pengisian ?: '-'),
            '',
            'Km Awal {{ number_format($trip->km_start, 0, ',', '.') }}',
            'Km Akhir {{ $trip->km_end ? number_format($trip->km_end, 0, ',', '.') : '-' }}',
            'Total Km {{ $trip->distance_km ?? 0 }}×{{ (int)$trip->rate_per_km }}= {{ number_format($trip->total_amount, 0, ',', '.') }}',
            'Toll {{ number_format($trip->toll_amount ?? 0, 0, ',', '.') }}',
            'Retribusi {{ number_format($trip->retribusi_amount ?? 0, 0, ',', '.') }}',
            'Cor {{ number_format($trip->cor_amount ?? 0, 0, ',', '.') }}',
            '',
            'Total {{ number_format($trip->grand_total > 0 ? $trip->grand_total : $trip->total_amount, 0, ',', '.') }}',
            '',
            'Saldo Awal {{ number_format($trip->initial_balance ?? 0, 0, ',', '.') }}',
            '',
            '{{ ($trip->balance_difference ?? 0) < 0 ? "Minus Saldo" : "Sisa Saldo" }} {{ number_format(abs($trip->balance_difference ?? 0), 0, ',', '.') }}'
        ].join('\n');

        navigator.clipboard.writeText(text).then(() => {
            const btn = document.getElementById('btn-wa-text');
            btn.textContent = '✓ Tersalin!';
            setTimeout(() => btn.textContent = 'Salin Rekap WA', 2500);
        });
    }
</script>
@endsection
