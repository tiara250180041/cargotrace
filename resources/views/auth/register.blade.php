<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - CargoTrace</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="flex min-h-screen items-center justify-center bg-gradient-to-br from-[#0a1c36] to-[#1d4f7c] p-4">
<div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl">
    <h1 class="mb-1 text-2xl font-semibold text-slate-800">Create customer account</h1>
    <p class="mb-5 text-sm text-slate-500">Customers can follow their own shipments. Staff accounts are created by an administrator.</p>

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ url('register') }}" class="space-y-3">
        @csrf
        @foreach ([['name','Full name','text'],['email','Email','email'],['company','Company (optional)','text'],['password','Password (min 8 characters)','password'],['password_confirmation','Confirm password','password']] as [$n,$l,$t])
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-600" for="{{ $n }}">{{ $l }}</label>
                <input id="{{ $n }}" name="{{ $n }}" type="{{ $t }}" value="{{ $t === 'password' ? '' : old($n) }}" @if($n !== 'company') required @endif
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-sky-600 focus:outline-none">
            </div>
        @endforeach
        <button class="w-full rounded-lg bg-sky-700 py-2.5 font-medium text-white hover:bg-sky-800">Register</button>
    </form>
    <p class="mt-4 text-center text-sm text-slate-500">Already registered? <a class="text-sky-700 underline" href="{{ route('login') }}">Sign in</a></p>
</div>
</body>
</html>
