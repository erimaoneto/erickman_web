@extends('layouts.admin')

@section('title', 'Perjalanan Supir & GPS - PT Erickman')
@section('page_title', 'Monitoring Perjalanan Supir & Tarif/Km')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-800 border border-indigo-200">
                    Web &amp; Mobile APK Sync
                </span>
                <span class="text-xs text-slate-400">Total: {{ $stats['total'] }} Perjalanan</span>
            </div>
            <h1 class="text-2xl font-bold text-navy-900 mt-1">Rekap Perjalanan &amp; Uang Jalan Supir</h1>
            <p class="text-xs text-slate-500">Pantau data keberangkatan, NO DN, Storage, biaya jalan (Toll/Retribusi/Cor), Saldo Awal &amp; tracking rute supir.</p>
        </div>

        <a href="{{ route('admin.driver_trips.create') }}" class="px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-md shadow-brand-600/20 inline-flex items-center gap-2 transition shrink-0">
            <i class="fa-solid fa-plus"></i>
            <span>Input Jalan / Saldo Supir</span>
        </a>
    </div>

    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between shadow-sm">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
            <span>{{ session('success') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    @endif

    <!-- Top Grid: Summary Cards + Setting Tarif per Km -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        <div class="lg:col-span-8 grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm flex flex-col justify-between">
                <span class="text-xs text-slate-500 font-medium">Total Trip</span>
                <span class="text-2xl font-extrabold text-navy-900 mt-2">{{ $stats['total'] }}</span>
            </div>
            <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm flex flex-col justify-between">
                <span class="text-xs text-slate-500 font-medium">Sedang Di Jalan</span>
                <span class="text-2xl font-extrabold text-amber-600 mt-2">{{ $stats['berjalan'] }}</span>
            </div>
            <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm flex flex-col justify-between">
                <span class="text-xs text-slate-500 font-medium">Menunggu Verifikasi</span>
                <span class="text-2xl font-extrabold text-blue-600 mt-2">{{ $stats['selesai'] }}</span>
            </div>
            <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm flex flex-col justify-between">
                <span class="text-xs text-slate-500 font-medium">Disetujui</span>
                <span class="text-2xl font-extrabold text-emerald-600 mt-2">{{ $stats['disetujui'] }}</span>
            </div>
        </div>

        <!-- Setting Tarif per Km -->
        <div class="lg:col-span-4 p-5 rounded-2xl bg-white border border-indigo-200/80 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-800">Tarif Per Km Saat Ini</span>
                <i class="fa-solid fa-sliders text-indigo-600"></i>
            </div>
            @if(Auth::user()->role === 'superadmin')
            <form action="{{ route('admin.driver_trips.rate.update') }}" method="POST" class="flex items-center gap-2">
                @csrf
                @method('PUT')
                <div class="relative flex-1">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-500">Rp</span>
                    <input type="number" name="driver_rate_per_km" value="{{ (int) $ratePerKm }}" min="0" step="100" required class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-300 text-sm font-mono font-bold text-navy-900 focus:ring-2 focus:ring-brand-600 focus:outline-none">
                </div>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-sm transition shrink-0">
                    Simpan
                </button>
            </form>
            @else
            <div class="text-2xl font-extrabold font-mono text-indigo-900">Rp {{ number_format($ratePerKm, 0, ',', '.') }} / km</div>
            @endif
            <p class="text-[11px] text-slate-400">Dikalikan otomatis dengan selisih angka speedometer supir.</p>
        </div>
    </div>

    <!-- Ringkasan Total Akumulasi Keseluruhan (Sesuai Filter) -->
    @if(isset($summary))
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl bg-slate-900 text-white shadow-sm">
            <span class="text-[11px] text-slate-300 font-semibold uppercase tracking-wider block">Total Jarak Keseluruhan</span>
            <span class="text-xl font-extrabold font-mono mt-1 block">{{ number_format($summary['total_distance_km'], 0, ',', '.') }} km</span>
        </div>
        <div class="p-4 rounded-2xl bg-emerald-600 text-white shadow-sm">
            <span class="text-[11px] text-emerald-100 font-semibold uppercase tracking-wider block">Total Biaya (Grand Total)</span>
            <span class="text-xl font-extrabold font-mono mt-1 block">Rp {{ number_format($summary['total_grand_amount'], 0, ',', '.') }}</span>
        </div>
        <div class="p-4 rounded-2xl bg-indigo-700 text-white shadow-sm">
            <span class="text-[11px] text-indigo-100 font-semibold uppercase tracking-wider block">Total Saldo Awal</span>
            <span class="text-xl font-extrabold font-mono mt-1 block">Rp {{ number_format($summary['total_initial_balance'], 0, ',', '.') }}</span>
        </div>
        <div class="p-4 rounded-2xl {{ $summary['total_balance_difference'] < 0 ? 'bg-rose-600 text-white' : 'bg-white border border-slate-200 text-emerald-700' }} shadow-sm">
            <span class="text-[11px] {{ $summary['total_balance_difference'] < 0 ? 'text-rose-100' : 'text-slate-500' }} font-semibold uppercase tracking-wider block">
                {{ $summary['total_balance_difference'] < 0 ? 'Total Minus Saldo' : 'Total Sisa Saldo' }}
            </span>
            <span class="text-xl font-extrabold font-mono mt-1 block">Rp {{ number_format(abs($summary['total_balance_difference']), 0, ',', '.') }}</span>
        </div>
    </div>
    @endif

    <!-- Search & Filter -->
    <div class="p-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm">
        <form action="{{ route('admin.driver_trips.index') }}" method="GET" class="flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
            <div class="relative w-full sm:w-80">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari supir, plat nomor, atau tujuan..." class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-slate-300 text-xs bg-slate-50 focus:bg-white focus:ring-2 focus:ring-brand-600 focus:outline-none">
            </div>

            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto justify-end">
                <input type="date" name="date_from" value="{{ request('date_from') }}" title="Dari Tanggal" class="px-3 py-2.5 rounded-xl border border-slate-300 text-xs bg-white font-medium">
                <input type="date" name="date_to" value="{{ request('date_to') }}" title="Sampai Tanggal" class="px-3 py-2.5 rounded-xl border border-slate-300 text-xs bg-white font-medium">
                <select name="status" class="px-3 py-2.5 rounded-xl border border-slate-300 text-xs bg-white font-medium">
                    <option value="">-- Semua Status --</option>
                    <option value="berjalan" {{ request('status') == 'berjalan' ? 'selected' : '' }}>Sedang Di Jalan</option>
                    <option value="selesai" {{ request('status') == 'selesai' ? 'selected' : '' }}>Tiba (Menunggu Verifikasi)</option>
                    <option value="disetujui" {{ request('status') == 'disetujui' ? 'selected' : '' }}>Disetujui</option>
                    <option value="ditolak" {{ request('status') == 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                </select>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-navy-900 hover:bg-navy-800 text-white font-bold text-xs transition">
                    Filter
                </button>
                @if(request()->hasAny(['search', 'status', 'date_from', 'date_to']))
                <a href="{{ route('admin.driver_trips.index') }}" class="px-3 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs transition">
                    Reset
                </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table View -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        @if($trips->isEmpty())
        <div class="p-12 text-center text-slate-500">
            <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                <i class="fa-solid fa-route text-2xl"></i>
            </div>
            <h3 class="font-bold text-navy-900 text-sm">Belum Ada Laporan Perjalanan Supir</h3>
            <p class="text-xs text-slate-400 mt-1 max-w-md mx-auto">
                Data perjalanan yang dikirim oleh role Supir dari Aplikasi Android atau Web akan otomatis tampil dalam tabel ini.
            </p>
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs divide-y divide-slate-200">
                <thead class="bg-slate-50/80 font-bold text-slate-600 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="p-3.5">Tanggal Berangkat</th>
                        <th class="p-3.5">Tanggal Tiba</th>
                        <th class="p-3.5">Nama Supir</th>
                        <th class="p-3.5">Plat Nomor &amp; Tujuan</th>
                        <th class="p-3.5">Speedometer (Km)</th>
                        <th class="p-3.5">Total Biaya</th>
                        <th class="p-3.5">Saldo &amp; Selisih</th>
                        <th class="p-3.5 text-center">Status</th>
                        <th class="p-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @foreach($trips as $trip)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="p-3.5 font-mono text-slate-600 whitespace-nowrap">
                            {{ $trip->started_at ? $trip->started_at->format('d/m/Y H:i') : $trip->created_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="p-3.5 font-mono text-slate-600 whitespace-nowrap">
                            {{ $trip->ended_at ? $trip->ended_at->format('d/m/Y H:i') : '-' }}
                        </td>
                        <td class="p-3.5 font-bold text-navy-900">
                            {{ $trip->driver_name }}
                        </td>
                        <td class="p-3.5">
                            <span class="font-mono font-bold text-slate-800 bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200 inline-block">
                                {{ $trip->plate_number }}
                            </span>
                            @if($trip->destination)
                            <div class="text-[11px] text-indigo-700 font-semibold mt-1">{{ $trip->destination }}</div>
                            @endif
                        </td>
                        <td class="p-3.5 font-mono">
                            <div>{{ number_format($trip->km_start, 0, ',', '.') }} &rarr; {{ $trip->km_end ? number_format($trip->km_end, 0, ',', '.') : 'Berjalan' }}</div>
                            <div class="text-[11px] text-slate-500">{{ $trip->distance_km !== null ? number_format($trip->distance_km, 0, ',', '.') . ' km' : '-' }}</div>
                        </td>
                        <td class="p-3.5 font-mono">
                            @php
                                $displayTotal = $trip->grand_total > 0 ? $trip->grand_total : $trip->total_amount;
                            @endphp
                            <div class="font-bold text-navy-900">{{ $displayTotal > 0 ? 'Rp ' . number_format($displayTotal, 0, ',', '.') : '-' }}</div>
                            @if($trip->no_dn)
                            <div class="text-[10px] text-slate-400">DN: {{ $trip->no_dn }}</div>
                            @endif
                        </td>
                        <td class="p-3.5 font-mono text-[11px]">
                            <div>Awal: Rp {{ number_format($trip->initial_balance ?? 0, 0, ',', '.') }}</div>
                            @if(($trip->balance_difference ?? 0) < 0)
                            <div class="font-bold text-rose-600">Minus: Rp {{ number_format(abs($trip->balance_difference), 0, ',', '.') }}</div>
                            @else
                            <div class="font-bold text-emerald-700">Sisa: Rp {{ number_format($trip->balance_difference ?? 0, 0, ',', '.') }}</div>
                            @endif
                        </td>
                        <td class="p-3.5 text-center whitespace-nowrap">
                            @if($trip->status === 'berjalan')
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Di Jalan</span>
                            @elseif($trip->status === 'selesai')
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">Tiba (Pending)</span>
                            @elseif($trip->status === 'disetujui')
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Disetujui</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">Ditolak</span>
                            @endif
                        </td>
                        <td class="p-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('admin.driver_trips.edit', $trip->id) }}" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-amber-100 text-slate-700 font-bold text-xs transition" title="Edit / Isi Saldo">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <a href="{{ route('admin.driver_trips.show', $trip->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-navy-900 hover:bg-brand-600 text-white font-bold text-xs transition shadow-sm">
                                    <i class="fa-solid fa-map-location-dot text-[11px]"></i>
                                    <span>Detail</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($trips->hasPages())
        <div class="p-4 border-t border-slate-200">
            {{ $trips->links() }}
        </div>
        @endif
        @endif
    </div>

</div>
@endsection
