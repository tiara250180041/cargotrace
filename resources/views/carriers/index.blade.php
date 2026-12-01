@extends('layouts.app')
@section('title', 'Pengangkut')
@section('heading', 'Pengangkut')

@section('content')
<div class="card">
    <h2 class="mb-3 font-semibold">Tambah pengangkut</h2>
    <form method="POST" action="{{ route('carriers.store') }}" class="grid gap-3 sm:grid-cols-4">
        @csrf
        <div><label class="label">Nama *</label><input name="name" class="input" required value="{{ old('name') }}"></div>
        <div><label class="label">Kode *</label><input name="code" class="input" required value="{{ old('code') }}" placeholder="OCEAN"></div>
        <div><label class="label">Email kontak</label><input type="email" name="contact_email" class="input" value="{{ old('contact_email') }}"></div>
        <div class="flex items-end"><button class="btn-primary w-full">Tambah pengangkut</button></div>
    </form>
</div>
<div class="card">
    <table class="min-w-full divide-y divide-slate-100">
        <thead class="bg-slate-50"><tr><th class="th">Nama</th><th class="th">Kode</th><th class="th">Email</th><th class="th">Pengiriman</th><th class="th"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($carriers as $c)
                <tr>
                    <td class="td font-medium">{{ $c->name }}</td><td class="td">{{ $c->code }}</td><td class="td">{{ $c->contact_email ?? '—' }}</td>
                    <td class="td">{{ $c->shipments_count }}</td>
                    <td class="td text-right">
                        <form method="POST" action="{{ route('carriers.destroy', $c) }}" onsubmit="return confirm('Delete this carrier?')">@csrf @method('DELETE')
                            <button class="text-xs text-red-600 underline">Hapus</button></form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <x-pagination-info :paginator="$carriers" />
</div>
@endsection
