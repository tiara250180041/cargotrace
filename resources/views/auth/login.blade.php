<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in - CargoTrace</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="flex min-h-screen items-center justify-center bg-gradient-to-br from-[#0a1c36] to-[#1d4f7c] p-4">
<div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl">
    <div class="mb-6 text-center">
        <div class="text-4xl">📦</div>
        <h1 class="mt-2 text-2xl font-semibold text-slate-800">CargoTrace</h1>
        <p class="text-sm text-slate-500">Global Shipment Visibility &amp; Tracking Platform</p>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ url('login') }}" class="space-y-4">
        @csrf
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-600" for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-sky-600 focus:outline-none">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-600" for="password">Password</label>
            <input id="password" name="password" type="password" required
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-sky-600 focus:outline-none">
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember"> Remember me</label>
        <button class="w-full rounded-lg bg-sky-700 py-2.5 font-medium text-white hover:bg-sky-800">Sign in</button>
    </form>

    <p class="mt-4 text-center text-sm text-slate-500">No account? <a class="text-sky-700 underline" href="{{ route('register') }}">Register as customer</a></p>

    @if (! app()->isProduction() || config('app.debug'))
        <div class="mt-6 rounded-lg bg-slate-50 p-3 text-xs text-slate-500">
            <strong>Demo accounts</strong> (password: <code>password</code>)<br>
            admin@cargotrace.test · operator@cargotrace.test · customer@cargotrace.test
        </div>
    @endif
</div>
</body>
</html>
