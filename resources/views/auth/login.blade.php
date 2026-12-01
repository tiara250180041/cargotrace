@extends('layouts.auth')
@section('title', 'Masuk')
@section('card')
<div class="mb-5"><h1 class="text-2xl font-semibold text-slate-800">Selamat datang kembali 👋</h1><p class="text-sm text-slate-500">Masuk untuk melanjutkan pelacakan pengiriman Anda.</p></div>
    <div class="mb-6 text-center lg:hidden">
        <div class="flex justify-center">@include('partials.logo', ['size' => 64])</div>
        <h1 class="mt-2 text-2xl font-semibold text-slate-800">CargoTrace</h1>
        <p class="text-sm text-slate-500">Platform Visibilitas &amp; Pelacakan Pengiriman Global</p>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ url('login') }}" class="space-y-4">
        @csrf
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-600" for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-600 focus:outline-none">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-600" for="password">Kata sandi</label>
            <input id="password" name="password" type="password" required
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-600 focus:outline-none">
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember"> Ingat saya</label>
        <button class="w-full transition active:scale-[.98] rounded-lg bg-gradient-to-r from-blue-600 to-cyan-500 py-2.5 font-semibold text-white shadow hover:brightness-110">Masuk</button>
    </form>

    <p class="mt-4 text-center text-sm text-slate-500">Belum punya akun? <a class="text-sky-700 underline" href="{{ route('register') }}">Daftar sebagai pelanggan</a></p>

    @if (! app()->isProduction() || config('app.debug'))
        <div class="mt-6 rounded-lg bg-slate-50 p-3 text-xs text-slate-500">
            <strong>Akun demo</strong> (kata sandi: <code>password</code>)<br>
            admin@cargotrace.test · operator@cargotrace.test · customer@cargotrace.test
        </div>
    @endif

@endsection
