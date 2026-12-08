<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | {{ config('kingtrader.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-navy-900 antialiased">
<div class="grid min-h-screen lg:grid-cols-2">
    <div class="hidden flex-col justify-between border-r-4 border-gold-500 bg-navy-900 p-12 text-white lg:flex">
        <div class="flex items-center gap-3">
            <span class="flex h-12 w-12 items-center justify-center rounded-md bg-gold-500 text-xl font-bold text-navy-950">KT</span>
            <span class="text-lg font-semibold">King Trader Surgical Supplier</span>
        </div>
        <div>
            <h2 class="max-w-md text-4xl font-semibold leading-tight">Every batch accounted for, every balance exact.</h2>
            <p class="mt-4 max-w-md text-navy-200">Wholesale medicines and surgical supplies: stock, expiry, invoices and accounts in one place.</p>
        </div>
        <p class="text-sm text-navy-300">&copy; {{ date('Y') }} King Trader Surgical Supplier</p>
    </div>

    <div class="flex items-center justify-center bg-slate-50 p-6">
        <div class="w-full max-w-sm">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="flex h-10 w-10 items-center justify-center rounded-md bg-gold-500 font-bold text-navy-950">KT</span>
                <span class="font-semibold text-navy-900">King Trader Surgical Supplier</span>
            </div>
            <h1 class="text-2xl font-semibold text-navy-900">Sign in</h1>
            <p class="mt-1 text-sm text-slate-500">Use your staff or administrator account.</p>

            <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-4">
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
                <button type="submit" class="btn btn-gold w-full">Sign in</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
