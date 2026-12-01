@extends('layouts.app')
@section('title', 'Pembayaran')
@section('heading', 'Pembayaran')

@section('content')
<div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
    <strong>Mode simulasi.</strong> Tidak ada uang sungguhan yang diproses. Nomor kartu lengkap dan CVV tidak disimpan — hanya 4 digit terakhir.
    Untuk mencoba kartu ditolak, pakai nomor <code>4000 0000 0000 0002</code>; untuk kartu berhasil pakai <code>4242 4242 4242 4242</code>.
</div>

@if ($shipments->isEmpty())
    <div class="card text-center text-slate-500">Belum ada data pengiriman yang bisa dibayar.</div>
@else
<form method="POST" action="{{ route('payments.store') }}" class="card space-y-5" id="payForm" autocomplete="off">
    @csrf
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="label">Pengiriman *</label>
            <select name="shipment_id" id="pay-shipment" class="input" required>
                @foreach ($shipments as $s)
                    <option value="{{ $s->id }}" data-weight="{{ $s->weight_kg }}" @selected((int) old('shipment_id', $selected) === $s->id)>{{ $s->shipment_number }} — {{ \App\Support\Label::of($s->cargo_type) }} · {{ number_format((float) $s->weight_kg, 0, ',', '.') }} kg</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Jumlah bayar (Rp) *</label>
            <input name="amount" id="pay-amount" class="input" inputmode="numeric" required value="{{ old('amount') }}" placeholder="mis. 1500000">
            <p class="mt-1 text-xs text-slate-500" id="pay-hint"></p>
        </div>
    </div>

    <div>
        <label class="label">Metode pembayaran *</label>
        @php $m = old('method', 'CARD'); @endphp
        <div class="grid gap-3 sm:grid-cols-3">
            @foreach (['CARD' => ['Kartu Kredit/Debit', 'Visa, Mastercard, JCB, Amex'], 'BANK_TRANSFER' => ['Transfer Bank', 'Virtual account BCA, Mandiri, BNI, BRI, Permata'], 'QRIS' => ['QRIS', 'Scan dengan e-wallet atau m-banking']] as $code => [$name, $desc])
                <label class="cursor-pointer rounded-xl border border-slate-300 p-3 text-sm transition has-[:checked]:border-brand-500 has-[:checked]:bg-sky-50 has-[:checked]:ring-1 has-[:checked]:ring-brand-500">
                    <input type="radio" name="method" value="{{ $code }}" class="mr-2" @checked($m === $code)>
                    <span class="font-semibold">{{ $name }}</span>
                    <span class="mt-1 block text-xs text-slate-500">{{ $desc }}</span>
                </label>
            @endforeach
        </div>
    </div>

    <div data-method="CARD" class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2"><label class="label">Nomor kartu</label>
            <input name="card_number" id="card-number" class="input" inputmode="numeric" maxlength="23" placeholder="1234 5678 9012 3456" value="{{ old('card_number') }}"><span id="card-brand" class="mt-1 block text-xs text-slate-500"></span></div>
        <div class="sm:col-span-2"><label class="label">Nama pemegang kartu</label>
            <input name="card_name" class="input" maxlength="100" placeholder="Sesuai yang tertera di kartu" value="{{ old('card_name') }}"></div>
        <div><label class="label">Masa berlaku (BB/TT)</label>
            <input name="card_expiry" id="card-expiry" class="input" inputmode="numeric" maxlength="5" placeholder="08/29" value="{{ old('card_expiry') }}"></div>
        <div><label class="label">CVV</label>
            <input name="card_cvv" type="password" class="input" inputmode="numeric" maxlength="4" placeholder="123" autocomplete="off"></div>
    </div>

    <div data-method="BANK_TRANSFER" class="grid gap-4 sm:grid-cols-2" hidden>
        <div><label class="label">Pilih bank</label>
            <select name="bank_name" class="input">@foreach ($banks as $b)<option @selected(old('bank_name') === $b)>{{ $b }}</option>@endforeach</select></div>
        <p class="self-end text-sm text-slate-500">Nomor virtual account akan dibuat setelah kamu menekan tombol bayar. Berlaku 24 jam.</p>
    </div>

    <div data-method="QRIS" hidden>
        <p class="text-sm text-slate-500">Kode QRIS akan ditampilkan di halaman detail transaksi setelah kamu menekan tombol bayar. Berlaku 30 menit.</p>
    </div>

    <div class="flex items-center gap-3">
        <button class="btn-primary">Bayar sekarang</button>
        <a href="{{ route('payments.index') }}" class="text-sm text-slate-500 underline">Lihat transaksi</a>
    </div>
</form>

<script>
(function () {
    var form = document.getElementById('payForm'); if (!form) return;
    function sync() {
        var m = form.querySelector('input[name=method]:checked').value;
        form.querySelectorAll('[data-method]').forEach(function (el) { el.hidden = el.dataset.method !== m; });
    }
    form.querySelectorAll('input[name=method]').forEach(function (r) { r.addEventListener('change', sync); });
    sync();
    var num = document.getElementById('card-number'), brand = document.getElementById('card-brand');
    num.addEventListener('input', function () {
        var d = num.value.replace(/\D/g, '').slice(0, 19);
        num.value = d.replace(/(.{4})/g, '$1 ').trim();
        brand.textContent = /^4/.test(d) ? 'Visa' : /^(5[1-5]|2[2-7])/.test(d) ? 'Mastercard' : /^3[47]/.test(d) ? 'American Express' : /^35/.test(d) ? 'JCB' : '';
    });
    var exp = document.getElementById('card-expiry');
    exp.addEventListener('input', function () {
        var d = exp.value.replace(/\D/g, '').slice(0, 4);
        exp.value = d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d;
    });
    var sel = document.getElementById('pay-shipment'), amt = document.getElementById('pay-amount'), hint = document.getElementById('pay-hint');
    function suggest() {
        var o = sel.options[sel.selectedIndex]; if (!o) return;
        var est = Math.max(1000, Math.round(parseFloat(o.dataset.weight || '0') * 5000 / 1000) * 1000);
        hint.textContent = 'Perkiraan biaya: Rp ' + est.toLocaleString('id-ID') + ' (berat × Rp 5.000/kg, hanya contoh).';
        if (!amt.value) amt.value = est;
    }
    sel.addEventListener('change', function () { amt.value = ''; suggest(); });
    suggest();
})();
</script>
@endif
@endsection
