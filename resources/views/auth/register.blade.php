@extends('layouts.auth')
@section('title', 'Daftar')
@section('card')
    <h1 class="mb-1 text-2xl font-semibold text-slate-800">Buat akun pelanggan</h1>
    <p class="mb-5 text-sm text-slate-500">Pelanggan dapat memantau pengiriman miliknya sendiri. Akun staf dibuat oleh administrator.</p>

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ url('register') }}" class="space-y-3">
        @csrf
        @foreach ([['name','Nama lengkap','text'],['email','Email','email'],['company','Perusahaan (opsional)','text'],['password','Kata sandi (min. 8 karakter)','password'],['password_confirmation','Konfirmasi kata sandi','password']] as [$n,$l,$t])
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-600" for="{{ $n }}">{{ $l }}</label>
                <input id="{{ $n }}" name="{{ $n }}" type="{{ $t }}" value="{{ $t === 'password' ? '' : old($n) }}" @if($n !== 'company') required @endif
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-600 focus:outline-none">
            </div>
        @endforeach
        <button class="w-full rounded-lg bg-gradient-to-r from-blue-600 to-cyan-500 py-2.5 font-semibold text-white shadow hover:brightness-110">Daftar</button>
    </form>
    <p class="mt-4 text-center text-sm text-slate-500">Sudah punya akun? <a class="text-sky-700 underline" href="{{ route('login') }}">Masuk</a></p>

@endsection
