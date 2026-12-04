<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Supir - PT. Erickman Sarana Abadi</title>
    <link rel="icon" type="image/png" href="{{ asset('/images/favicon.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased min-h-screen pb-10">

    <!-- Clean Light Top Bar -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-2xl mx-auto px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <img src="{{ asset('/images/logo-erickman.png') }}" alt="PT. Erickman" class="h-7 w-auto object-contain">
                <div>
                    <div class="text-xs font-bold text-slate-900">{{ Auth::user()->name }}</div>
                    <div class="text-[11px] text-slate-400">Portal Supir Operasional</div>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-rose-50 hover:text-rose-700 text-slate-600 font-bold text-xs transition">
                    Keluar
                </button>
            </form>
        </div>
    </header>

    <main class="max-w-2xl mx-auto px-4 pt-5 space-y-5">

        @if(session('success'))
        <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
            {{ session('success') }}
        </div>
        @endif

        @if($errors->any())
        <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            @foreach($errors->all() as $error)
                <div>&bull; {{ $error }}</div>
            @endforeach
        </div>
        @endif

        @if($activeTrip)
        <!-- TAHAP 2: TIBA DI LOKASI -->
        <div class="bg-white rounded-2xl border border-emerald-200 shadow-sm p-5 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">Sedang Dalam Perjalanan</span>
                    <h2 class="text-lg font-extrabold text-slate-900 mt-1">Konfirmasi Tiba di Lokasi</h2>
                    <p class="text-xs text-slate-500">
                        Plat: <strong>{{ $activeTrip->plate_number }}</strong>
                        @if($activeTrip->destination) &bull; Tujuan: <strong>{{ $activeTrip->destination }}</strong> @endif
                        &bull; Spedo Awal: <strong>{{ number_format($activeTrip->km_start) }} km</strong>
                    </p>
                </div>
            </div>

            <form action="{{ route('driver.trips.complete', $activeTrip->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="end_latitude" id="end_latitude">
                <input type="hidden" name="end_longitude" id="end_longitude">

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tanggal &amp; Jam Tiba *</label>
                    <input type="datetime-local" name="ended_at" value="{{ old('ended_at', now()->format('Y-m-d\TH:i')) }}" required class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-mono font-bold text-xs">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Angka Speedometer Akhir (Km) *</label>
                    <input type="number" name="km_end" required min="{{ $activeTrip->km_start + 1 }}" placeholder="Contoh: {{ $activeTrip->km_start + 120 }}" class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-300 font-mono font-bold text-base">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tarik Storage</label>
                        <input type="text" name="tarik_storage" value="{{ old('tarik_storage', $activeTrip->tarik_storage) }}" placeholder="Contoh: 201" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Biaya Toll (Rp)</label>
                        <input type="number" name="toll_amount" value="{{ old('toll_amount', 0) }}" min="0" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-mono font-bold">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Retribusi (Rp)</label>
                        <input type="number" name="retribusi_amount" value="{{ old('retribusi_amount', 0) }}" min="0" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-mono font-bold">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Cor / Lainnya (Rp)</label>
                        <input type="number" name="cor_amount" value="{{ old('cor_amount', 0) }}" min="0" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-mono font-bold">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Foto Lokasi (Tiba) *</label>
                        <input type="file" name="end_location_photo" accept="image/*" capture="environment" required class="w-full text-xs file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:text-emerald-700 file:font-bold">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Foto Speedometer Akhir *</label>
                        <input type="file" name="end_speedometer_photo" accept="image/*" capture="environment" required class="w-full text-xs file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:text-emerald-700 file:font-bold">
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                    <div>
                        <div class="font-bold text-slate-700">Tagging Lokasi GPS Device</div>
                        <div id="gps-end-status" class="font-mono text-slate-500">Mencari koordinat GPS...</div>
                    </div>
                    <button type="button" onclick="getLocation('end')" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white font-bold">Refresh GPS</button>
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-md">
                    ✓ Selesai &amp; Kirim Laporan Perjalanan
                </button>
            </form>
        </div>
        @else
        <!-- TAHAP 1: KEBERANGKATAN -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-800 text-[11px] font-bold">Tahap 1 &bull; Keberangkatan</span>
                <h2 class="text-lg font-extrabold text-slate-900 mt-1">Input Keberangkatan Armada</h2>
                <p class="text-xs text-slate-500">Tarif per km saat ini: <strong class="text-emerald-700">Rp {{ number_format($ratePerKm, 0, ',', '.') }}/km</strong></p>
            </div>

            <form action="{{ route('driver.trips.start') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="start_latitude" id="start_latitude">
                <input type="hidden" name="start_longitude" id="start_longitude">

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Supir</label>
                    <input type="text" name="driver_name" value="{{ old('driver_name', Auth::user()->name) }}" required class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-bold">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Pilih Plat Nomor Truck *</label>
                    <select name="fleet_id" id="fleet_select" required onchange="suggestStartKm(this)" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-bold">
                        <option value="">-- Pilih Armada --</option>
                        @foreach($fleets as $fleet)
                        <option value="{{ $fleet->id }}" data-last-km="{{ $lastKmByFleet[$fleet->id] ?? '' }}">{{ $fleet->plate_number }} &mdash; {{ $fleet->vehicle_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Customer / Tujuan Project</label>
                    <input type="text" name="destination" value="{{ old('destination') }}" placeholder="Contoh: APM 2 - PA / Pulang ke Pool" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-medium">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">NO DN (Surat Jalan)</label>
                        <input type="text" name="no_dn" value="{{ old('no_dn') }}" placeholder="126120128 - 126120129" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Storage</label>
                        <input type="text" name="storage_code" value="{{ old('storage_code') }}" placeholder="Contoh: 113" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Pengisian</label>
                        <input type="text" name="pengisian" value="{{ old('pengisian') }}" placeholder="Contoh: PSJ" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-medium">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tanggal &amp; Jam Berangkat *</label>
                    <input type="datetime-local" name="started_at" value="{{ old('started_at', now()->format('Y-m-d\TH:i')) }}" required class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-mono font-bold text-xs">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Angka Speedometer Awal (Km) *</label>
                    <input type="number" name="km_start" id="km_start_input" required min="0" placeholder="Contoh: 124500" class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-300 font-mono font-bold text-base">
                    <span id="km-suggest-hint" class="hidden text-[11px] text-emerald-700 font-semibold mt-1 block"></span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Foto Lokasi Awal *</label>
                        <input type="file" name="start_location_photo" accept="image/*" capture="environment" required class="w-full text-xs file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:font-bold">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Foto Speedometer Awal *</label>
                        <input type="file" name="start_speedometer_photo" accept="image/*" capture="environment" required class="w-full text-xs file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:font-bold">
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                    <div>
                        <div class="font-bold text-slate-700">Tagging Lokasi GPS Awal</div>
                        <div id="gps-start-status" class="font-mono text-slate-500">Mencari koordinat GPS...</div>
                    </div>
                    <button type="button" onclick="getLocation('start')" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white font-bold">Refresh GPS</button>
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-indigo-900 hover:bg-indigo-800 text-white font-bold text-sm shadow-md">
                    Mulai Jalan &amp; Aktifkan Tracking →
                </button>
            </form>
        </div>
        @endif

        <!-- Riwayat Perjalanan Supir -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
            <h3 class="text-sm font-bold text-slate-900">Riwayat Perjalanan Saya</h3>
            @forelse($trips as $t)
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between text-xs">
                <div>
                    <div class="font-bold text-slate-900">
                        {{ $t->plate_number }} &bull; {{ $t->distance_km ? number_format($t->distance_km) . ' km' : 'Berjalan' }}
                        @if($t->destination)
                            <span class="text-indigo-700 font-semibold">&mdash; {{ $t->destination }}</span>
                        @endif
                    </div>
                    <div class="text-slate-500 font-mono">Berangkat: {{ $t->started_at?->format('d/m/Y H:i') }} &bull; Tiba: {{ $t->ended_at ? $t->ended_at->format('d/m/Y H:i') : 'Di Jalan' }}</div>
                </div>
                <div class="text-right">
                    <div class="font-bold font-mono text-emerald-700">{{ $t->total_amount > 0 ? 'Rp ' . number_format($t->total_amount, 0, ',', '.') : '-' }}</div>
                    <span class="text-[10px] font-bold uppercase text-slate-500">{{ $t->status }}</span>
                </div>
            </div>
            @empty
            <p class="text-xs text-slate-400">Belum ada riwayat perjalanan.</p>
            @endforelse
        </div>
    </main>

    <script>
        function suggestStartKm(selectEl) {
            const opt = selectEl.options[selectEl.selectedIndex];
            const lastKm = opt ? opt.getAttribute('data-last-km') : '';
            const kmInput = document.getElementById('km_start_input');
            const hint = document.getElementById('km-suggest-hint');
            if (lastKm && kmInput) {
                kmInput.value = lastKm;
                if (hint) {
                    hint.textContent = '✓ Diisi otomatis dari speedometer akhir perjalanan sebelumnya (' + Number(lastKm).toLocaleString('id-ID') + ' km).';
                    hint.classList.remove('hidden');
                }
            } else if (hint) {
                hint.classList.add('hidden');
            }
        }

        function getLocation(mode) {
            const statusEl = document.getElementById('gps-' + mode + '-status');
            if (!statusEl) return;
            if (!navigator.geolocation) {
                statusEl.textContent = 'Browser tidak mendukung GPS.';
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const lat = pos.coords.latitude.toFixed(6);
                    const lng = pos.coords.longitude.toFixed(6);
                    document.getElementById(mode + '_latitude').value = lat;
                    document.getElementById(mode + '_longitude').value = lng;
                    statusEl.textContent = `${lat}, ${lng} (Siap)`;
                },
                () => {
                    statusEl.textContent = 'Aktifkan izin lokasi/GPS pada HP Anda.';
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        }

        document.addEventListener('DOMContentLoaded', () => {
            getLocation('{{ $activeTrip ? "end" : "start" }}');
        });
    </script>
</body>
</html>
