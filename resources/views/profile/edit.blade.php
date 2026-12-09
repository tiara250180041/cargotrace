
@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Profil Saya</h1>
        <p class="mt-1 text-sm text-slate-500">
            Kelola informasi akun dan kata sandi kamu.
        </p>
    </div>

    @if (session('status'))
        <div class="rounded-lg bg-green-50 p-4 text-sm text-green-700">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900">
            Informasi Akun
        </h2>

        <form method="POST" action="{{ route('profile.update') }}"
              class="mt-5 space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="mb-1 block text-sm font-medium text-slate-700">
                    Nama Lengkap
                </label>
                <input id="name" name="name" type="text"
                       value="{{ old('name', $user->name) }}"
                       required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-slate-700">
                    Email
                </label>
                <input id="email" name="email" type="email"
                       value="{{ old('email', $user->email) }}"
                       required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <hr class="border-slate-200">

            <h2 class="text-lg font-semibold text-slate-900">
                Ganti Kata Sandi
            </h2>
            <p class="text-sm text-slate-500">
                Kosongkan bagian ini jika tidak ingin mengganti kata sandi.
            </p>

            <div>
                <label for="current_password"
                       class="mb-1 block text-sm font-medium text-slate-700">
                    Kata Sandi Saat Ini
                </label>
                <input id="current_password" name="current_password"
                       type="password" autocomplete="current-password"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div>
                <label for="password"
                       class="mb-1 block text-sm font-medium text-slate-700">
                    Kata Sandi Baru
                </label>
                <input id="password" name="password" type="password"
                       autocomplete="new-password"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div>
                <label for="password_confirmation"
                       class="mb-1 block text-sm font-medium text-slate-700">
                    Konfirmasi Kata Sandi Baru
                </label>
                <input id="password_confirmation"
                       name="password_confirmation" type="password"
                       autocomplete="new-password"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div class="flex justify-end">
                <button type="submit"
                        class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
