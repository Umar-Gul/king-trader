<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} | {{ config('kingtrader.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-navy-900 p-6">
    <div class="w-full max-w-md rounded-lg border-t-4 border-gold-500 bg-white p-8 text-center shadow-lg">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-md bg-navy-900 text-lg font-bold text-gold-300">KT</span>
        <p class="mt-5 text-5xl font-semibold text-navy-900">{{ $code }}</p>
        <h1 class="mt-2 text-lg font-semibold text-navy-900">{{ $heading }}</h1>
        <p class="mt-2 text-sm text-slate-600">{{ $message }}</p>
        <div class="mt-6 flex justify-center gap-2">
            <a href="{{ url('/dashboard') }}" class="btn btn-gold">Go to dashboard</a>
            <a href="javascript:history.back()" class="btn btn-outline">Go back</a>
        </div>
    </div>
</body>
</html>
