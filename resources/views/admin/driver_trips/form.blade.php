@extends('layouts.admin')

@section('title', isset($trip) ? 'Edit Perjalanan & Saldo Supir' : 'Input Perjalanan & Saldo Supir')
@section('page_title', isset($trip) ? 'Edit Data Perjalanan & Saldo Supir' : 'Input Data Perjalanan & Saldo Supir')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div>
        <a href="{{ route('admin.driver_trips.index') }}" class="text-xs font-semibold text-slate-500 hover:text-navy-900 inline-flex items-center gap-1.5 mb-2">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Rekap Perjalanan Supir</span>
        </a>
        <h1 class="text-2xl font-bold text-navy-900">
            {{ isset($trip) ? 'Edit Data Jalan & Uang Saldo Supir' : 'Input Data Jalan & Uang Saldo Supir' }}
        </h1>
        <p class="text-xs text-slate-500">Isi data operasional CNG (NO DN, Storage, Pengisian), biaya jalan (Toll, Retribusi, Cor), dan Saldo Awal supir.</p>
    </div>

    @if($errors->any())
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
        @foreach($errors->all() as $error)
        <div>&bull; {{ $error }}</div>
        @endforeach
    </div>
    @endif

    <form action="{{ isset($trip) ? route('admin.driver_trips.update', $trip->id) : route('admin.driver_trips.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6 text-xs">
        @csrf
        @if(isset($trip))
            @method('PUT')
        @endif

        <!-- Bagian 1: Identitas Supir & Armada -->
        <div class="space-y-4">
            <h2 class="text-sm font-bold text-navy-900 border-b border-slate-100 pb-2">1. Identitas Supir &amp; Armada</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Akun Supir (Opsional)</label>
                    <select name="user_id" id="user_select" onchange="syncDriverName(this)" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white">
                        <option value="">-- Pilih Akun Supir --</option>
                        @foreach($drivers as $drv)
                        <option value="{{ $drv->id }}" data-name="{{ $drv->name }}" {{ old('user_id', $trip->user_id ?? '') == $drv->id ? 'selected' : '' }}>
                            {{ $drv->name }} ({{ $drv->phone ?? $drv->email }})
                        </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Supir *</label>
                    <input type="text" name="driver_name" id="driver_name_input" value="{{ old('driver_name', $trip->driver_name ?? '') }}" required placeholder="Contoh: Ari" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Plat Nomor Truck *</label>
                    <select name="fleet_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white font-bold">
                        <option value="">-- Pilih Armada --</option>
                        @foreach($fleets as $fleet)
                        <option value="{{ $fleet->id }}" {{ old('fleet_id', $trip->fleet_id ?? '') == $fleet->id ? 'selected' : '' }}>
                            {{ $fleet->plate_number }} &mdash; {{ $fleet->vehicle_name }}
                        </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Bagian 2: Operasional Pengiriman CNG -->
        <div class="space-y-4">
            <h2 class="text-sm font-bold text-navy-900 border-b border-slate-100 pb-2">2. Data Surat Jalan (NO DN) &amp; Storage</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">NO DN (Surat Jalan)</label>
                    <input type="text" name="no_dn" value="{{ old('no_dn', $trip->no_dn ?? '') }}" placeholder="Contoh: 126120128 - 126120129" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Customer / Tujuan</label>
                    <input type="text" name="destination" value="{{ old('destination', $trip->destination ?? '') }}" placeholder="Contoh: APM 2 - PA" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Pengisian (Mother Station)</label>
                    <input type="text" name="pengisian" value="{{ old('pengisian', $trip->pengisian ?? '') }}" placeholder="Contoh: PSJ" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Storage (Tabung Diantar)</label>
                    <input type="text" name="storage_code" list="gtm-list" value="{{ old('storage_code', $trip->storage_code ?? '') }}" placeholder="Contoh: 113" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tarik Storage (Ditarik Pulang)</label>
                    <input type="text" name="tarik_storage" list="gtm-list" value="{{ old('tarik_storage', $trip->tarik_storage ?? '') }}" placeholder="Contoh: 201" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Status Perjalanan</label>
                    <select name="status" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white font-bold">
                        <option value="berjalan" {{ old('status', $trip->status ?? '') == 'berjalan' ? 'selected' : '' }}>Di Jalan</option>
                        <option value="selesai" {{ old('status', $trip->status ?? 'selesai') == 'selesai' ? 'selected' : '' }}>Tiba (Menunggu Verifikasi)</option>
                        <option value="disetujui" {{ old('status', $trip->status ?? '') == 'disetujui' ? 'selected' : '' }}>Disetujui</option>
                        <option value="ditolak" {{ old('status', $trip->status ?? '') == 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                </div>
            </div>
            <datalist id="gtm-list">
                @foreach($gtms as $gtm)
                <option value="{{ $gtm->tube_code }}">{{ $gtm->tube_brand }} ({{ $gtm->capacity }})</option>
                @endforeach
            </datalist>
        </div>

        <!-- Bagian 3: Tanggal & Speedometer -->
        <div class="space-y-4">
            <h2 class="text-sm font-bold text-navy-900 border-b border-slate-100 pb-2">3. Waktu &amp; Angka Speedometer</h2>
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tanggal Berangkat</label>
                    <input type="datetime-local" name="started_at" value="{{ old('started_at', isset($trip->started_at) ? $trip->started_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tanggal Tiba</label>
                    <input type="datetime-local" name="ended_at" value="{{ old('ended_at', isset($trip->ended_at) ? $trip->ended_at->format('Y-m-d\TH:i') : '') }}" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Km Awal *</label>
                    <input type="number" name="km_start" id="f-km-start" oninput="recalcPreview()" value="{{ old('km_start', $trip->km_start ?? 0) }}" required min="0" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Km Akhir</label>
                    <input type="number" name="km_end" id="f-km-end" oninput="recalcPreview()" value="{{ old('km_end', $trip->km_end ?? '') }}" min="0" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono font-bold">
                </div>
            </div>
        </div>

        <!-- Bagian 4: Biaya Jalan & Saldo Awal (Keuangan) -->
        <div class="space-y-4">
            <h2 class="text-sm font-bold text-navy-900 border-b border-slate-100 pb-2">4. Rincian Biaya &amp; Saldo Supir (Rp)</h2>
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Biaya Toll (Rp)</label>
                    <input type="number" name="toll_amount" id="f-toll" oninput="recalcPreview()" value="{{ old('toll_amount', (int) ($trip->toll_amount ?? 0)) }}" min="0" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Retribusi (Rp)</label>
                    <input type="number" name="retribusi_amount" id="f-retribusi" oninput="recalcPreview()" value="{{ old('retribusi_amount', (int) ($trip->retribusi_amount ?? 0)) }}" min="0" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Cor / Lainnya (Rp)</label>
                    <input type="number" name="cor_amount" id="f-cor" oninput="recalcPreview()" value="{{ old('cor_amount', (int) ($trip->cor_amount ?? 0)) }}" min="0" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono font-bold">
                </div>
                <div>
                    <label class="block font-bold text-indigo-800 mb-1">Saldo Awal Supir (Rp)</label>
                    <input type="number" name="initial_balance" id="f-saldo" oninput="recalcPreview()" value="{{ old('initial_balance', (int) ($trip->initial_balance ?? 0)) }}" min="0" class="w-full px-3.5 py-2.5 rounded-xl border-2 border-indigo-300 bg-indigo-50/40 font-mono font-extrabold text-indigo-900">
                </div>
            </div>

            <!-- Live Calculation Box -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div>
                    <span class="text-[11px] text-slate-500 block">Biaya Jarak (<span id="p-km">0</span> km &times; Rp {{ number_format($ratePerKm, 0, ',', '.') }})</span>
                    <span id="p-km-cost" class="font-mono font-bold text-slate-900 text-sm">Rp 0</span>
                </div>
                <div>
                    <span class="text-[11px] text-slate-500 block">Total Biaya (Grand Total)</span>
                    <span id="p-grand-total" class="font-mono font-extrabold text-navy-900 text-sm">Rp 0</span>
                </div>
                <div>
                    <span class="text-[11px] text-slate-500 block">Saldo Awal</span>
                    <span id="p-saldo-awal" class="font-mono font-bold text-indigo-700 text-sm">Rp 0</span>
                </div>
                <div>
                    <span id="p-diff-label" class="text-[11px] font-bold block">Sisa / Minus Saldo</span>
                    <span id="p-diff-val" class="font-mono font-extrabold text-sm">Rp 0</span>
                </div>
            </div>
        </div>

        <div>
            <label class="block font-bold text-slate-700 mb-1">Catatan Tambahan</label>
            <textarea name="admin_notes" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300">{{ old('admin_notes', $trip->admin_notes ?? '') }}</textarea>
        </div>

        <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
            <a href="{{ route('admin.driver_trips.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-600 font-bold">Batal</a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold shadow-md">
                {{ isset($trip) ? 'Simpan Perubahan' : 'Simpan Data Perjalanan & Saldo' }}
            </button>
        </div>
    </form>
</div>

<script>
    const ratePerKm = {{ (float) $ratePerKm }};
    function fmt(n) { return 'Rp ' + Math.abs(Math.round(n)).toLocaleString('id-ID'); }
    function syncDriverName(sel) {
        const opt = sel.options[sel.selectedIndex];
        const nm = opt ? opt.getAttribute('data-name') : '';
        if (nm) document.getElementById('driver_name_input').value = nm;
    }
    function recalcPreview() {
        const s = Number(document.getElementById('f-km-start').value || 0);
        const e = Number(document.getElementById('f-km-end').value || 0);
        const km = e >= s && e > 0 ? (e - s) : 0;
        const kmCost = km * ratePerKm;
        const toll = Number(document.getElementById('f-toll').value || 0);
        const ret = Number(document.getElementById('f-retribusi').value || 0);
        const cor = Number(document.getElementById('f-cor').value || 0);
        const grand = kmCost + toll + ret + cor;
        const saldo = Number(document.getElementById('f-saldo').value || 0);
        const diff = saldo - grand;

        document.getElementById('p-km').textContent = km.toLocaleString('id-ID');
        document.getElementById('p-km-cost').textContent = fmt(kmCost);
        document.getElementById('p-grand-total').textContent = fmt(grand);
        document.getElementById('p-saldo-awal').textContent = fmt(saldo);
        const lbl = document.getElementById('p-diff-label');
        const val = document.getElementById('p-diff-val');
        if (diff < 0) {
            lbl.textContent = 'Minus Saldo (Kurang Bayar)';
            lbl.className = 'text-[11px] font-bold text-rose-600 block';
            val.textContent = fmt(diff);
            val.className = 'font-mono font-extrabold text-rose-600 text-sm';
        } else {
            lbl.textContent = 'Sisa Saldo';
            lbl.className = 'text-[11px] font-bold text-emerald-700 block';
            val.textContent = fmt(diff);
            val.className = 'font-mono font-extrabold text-emerald-700 text-sm';
        }
    }
    document.addEventListener('DOMContentLoaded', recalcPreview);
</script>
@endsection
