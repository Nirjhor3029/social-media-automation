@extends('layouts.app')

@section('styles')
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
        }

        .login-page .c-app {
            background: transparent !important;
        }

        .container {
            max-width: 100% !important;
        }

        .input-focus-effect:focus {
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
            border-color: #6366f1;
        }

        [cloke] {
            display: none;
        }
    </style>
@endsection

@section('content')
    <div class="w-full max-w-md mx-auto">
        <div class="glass-card rounded-3xl p-8 md:p-10 transition-all duration-300 hover:shadow-2xl">
            <div class="text-center mb-8">
                <div
                    class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-tr from-indigo-500 to-purple-600 rounded-2xl shadow-lg mb-4">
                    <span class="material-icons-round text-white text-3xl">person_add</span>
                </div>
                <h1 class="text-3xl font-bold text-slate-800 tracking-tight">
                    {{ trans('panel.site_title') }}
                </h1>
                <p class="text-slate-500 mt-2 font-medium">Account banan — apnar number-e WhatsApp OTP pathano hobe verify korte.</p>
            </div>

            @if(session('message'))
                <div class="mb-6 p-4 rounded-xl bg-blue-50 border border-blue-100 text-blue-700 text-sm flex items-center gap-3">
                    <span class="material-icons-round text-blue-500">info</span>
                    {{ session('message') }}
                </div>
            @endif

            <form method="POST" action="{{ route('register.send-otp') }}" class="space-y-6">
                @csrf

                <div class="space-y-2">
                    <label for="name" class="block text-sm font-semibold text-slate-700 ml-1">Naam</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-indigo-500 transition-colors">
                            <span class="material-icons-round text-[20px]">badge</span>
                        </div>
                        <input id="name" name="name" type="text"
                            class="w-full pl-11 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-slate-800 placeholder-slate-400 input-focus-effect transition-all outline-none {{ $errors->has('name') ? 'border-red-400 bg-red-50' : '' }}"
                            required autocomplete="name" autofocus placeholder="Apnar naam" value="{{ old('name') }}">
                    </div>
                    @error('name')
                        <p class="text-red-500 text-xs mt-1 ml-1 flex items-center gap-1">
                            <span class="material-icons-round text-[14px]">error</span>{{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="space-y-2">
                    <label for="email" class="block text-sm font-semibold text-slate-700 ml-1">Email</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-indigo-500 transition-colors">
                            <span class="material-icons-round text-[20px]">alternate_email</span>
                        </div>
                        <input id="email" name="email" type="email"
                            class="w-full pl-11 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-slate-800 placeholder-slate-400 input-focus-effect transition-all outline-none {{ $errors->has('email') ? 'border-red-400 bg-red-50' : '' }}"
                            required autocomplete="email" placeholder="you@example.com" value="{{ old('email') }}">
                    </div>
                    @error('email')
                        <p class="text-red-500 text-xs mt-1 ml-1 flex items-center gap-1">
                            <span class="material-icons-round text-[14px]">error</span>{{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="space-y-2">
                    <label for="phone" class="block text-sm font-semibold text-slate-700 ml-1">WhatsApp Number</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-indigo-500 transition-colors">
                            <span class="material-icons-round text-[20px]">smartphone</span>
                        </div>
                        <input id="phone" name="phone" type="tel"
                            class="w-full pl-11 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-slate-800 placeholder-slate-400 input-focus-effect transition-all outline-none {{ $errors->has('phone') ? 'border-red-400 bg-red-50' : '' }}"
                            required placeholder="01XXXXXXXXX" value="{{ old('phone') }}">
                    </div>
                    <p class="text-xs text-slate-400 ml-1">Ei number-e OTP code pathano hobe verification-er jonno.</p>
                    @error('phone')
                        <p class="text-red-500 text-xs mt-1 ml-1 flex items-center gap-1">
                            <span class="material-icons-round text-[14px]">error</span>{{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="space-y-2">
                    <label for="password" class="block text-sm font-semibold text-slate-700 ml-1">Password</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-indigo-500 transition-colors">
                            <span class="material-icons-round text-[20px]">lock</span>
                        </div>
                        <input id="password" name="password" type="password"
                            class="w-full pl-11 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-slate-800 placeholder-slate-400 input-focus-effect transition-all outline-none {{ $errors->has('password') ? 'border-red-400 bg-red-50' : '' }}"
                            required autocomplete="new-password" placeholder="Kom pokhe 8 character">
                    </div>
                    @error('password')
                        <p class="text-red-500 text-xs mt-1 ml-1 flex items-center gap-1">
                            <span class="material-icons-round text-[14px]">error</span>{{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="space-y-2">
                    <label for="password-confirm" class="block text-sm font-semibold text-slate-700 ml-1">Password Confirm</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-indigo-500 transition-colors">
                            <span class="material-icons-round text-[20px]">lock_reset</span>
                        </div>
                        <input id="password-confirm" name="password_confirmation" type="password"
                            class="w-full pl-11 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-slate-800 placeholder-slate-400 input-focus-effect transition-all outline-none"
                            required autocomplete="new-password" placeholder="Abar password likhun">
                    </div>
                </div>

                <button type="submit"
                    class="w-full bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white font-bold py-4 rounded-2xl shadow-lg shadow-indigo-200 transition-all duration-300 transform hover:-translate-y-1 active:scale-[0.98]">
                    OTP Pathan
                </button>
            </form>

            <div class="mt-10 text-center">
                <p class="text-sm text-slate-500">
                    Already account ache?
                    <a href="{{ route('login') }}" class="font-bold text-indigo-600 hover:text-indigo-700 transition-colors">Login korun</a>
                </p>
            </div>
        </div>
    </div>
@endsection
