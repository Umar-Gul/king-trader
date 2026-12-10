<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | {{ config('kingtrader.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased">
<div class="grid min-h-screen lg:grid-cols-2">
    <div class="relative hidden overflow-hidden flex-col justify-between p-12 text-white lg:flex kt-sidebar">
        <span class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-gold-400/25 blur-3xl" aria-hidden="true"></span>
        <span class="pointer-events-none absolute -bottom-32 -left-20 h-96 w-96 rounded-full bg-navy-500/30 blur-3xl" aria-hidden="true"></span>
        <div class="relative flex items-center gap-3">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-linear-to-br from-gold-300 to-gold-500 text-xl font-bold text-navy-950 shadow-lg shadow-gold-900/40">KT</span>
            <span class="text-lg font-semibold">King Trader Surgical Supplier</span>
        </div>
        <div class="relative">
            <p class="kt-eyebrow">Wholesale · Surgical · Pharmacy</p>
            <h2 class="kt-title mt-3 max-w-md text-5xl leading-tight">Every batch accounted for, every balance exact.</h2>
            <p class="mt-5 max-w-md text-navy-200">Wholesale medicines and surgical supplies: stock, expiry, invoices and accounts in one place.</p>
        </div>
        <p class="relative text-sm text-navy-300">&copy; {{ date('Y') }} King Trader Surgical Supplier</p>
    </div>

    <div class="flex items-center justify-center p-6">
        <div class="card w-full max-w-sm p-8">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-linear-to-br from-gold-300 to-gold-500 font-bold text-navy-950">KT</span>
                <span class="font-semibold text-navy-900">King Trader Surgical Supplier</span>
            </div>
            <h1 class="kt-page-title text-3xl font-bold tracking-tight">Sign in</h1>
            <p class="mt-1.5 text-sm text-slate-600">Use your staff or administrator account.</p>

            <form method="POST" action="{{ route('login.attempt') }}" class="mt-7 space-y-4">
                @csrf
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input @error('email') input-error @enderror">
                    @error('email') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password" class="label">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300"> Keep me signed in
                </label>
                <button type="submit" class="btn btn-gold w-full py-2.5">Sign in</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
