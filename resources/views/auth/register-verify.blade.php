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
                    class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-tr from-green-500 to-emerald-600 rounded-2xl shadow-lg mb-4">
                    <span class="material-icons-round text-white text-3xl">sms</span>
                </div>
                <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Number Verify Korun</h1>
                <p class="text-slate-500 mt-2 font-medium">
                    <strong class="text-slate-700">{{ $phone }}</strong>-e WhatsApp-e 6-digit OTP code pathano hoyeche.
                </p>
            </div>

            @if($errors->any())
                <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-100 text-red-700 text-sm flex items-center gap-3">
                    <span class="material-icons-round text-red-500">error</span>
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('register.verify') }}" class="space-y-6">
                @csrf
                <input type="hidden" name="phone" value="{{ $phone }}">

                <div class="space-y-2">
                    <label for="code" class="block text-sm font-semibold text-slate-700 ml-1">OTP Code</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-indigo-500 transition-colors">
                            <span class="material-icons-round text-[20px]">pin</span>
                        </div>
                        <input id="code" name="code" type="text" inputmode="numeric" maxlength="6"
                            class="w-full pl-11 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-slate-800 tracking-[0.3em] text-center text-xl font-bold placeholder-slate-400 input-focus-effect transition-all outline-none"
                            required autofocus placeholder="______">
                    </div>
                    <p class="text-xs text-slate-400 ml-1">Meyad: 10 minute. Code na pele kichukkhon pore abar try korun.</p>
                </div>

                <button type="submit"
                    class="w-full bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white font-bold py-4 rounded-2xl shadow-lg shadow-indigo-200 transition-all duration-300 transform hover:-translate-y-1 active:scale-[0.98]">
                    Verify Korun
                </button>
            </form>

            <div class="mt-10 text-center">
                <p class="text-sm text-slate-500">
                    Number vul? <a href="{{ route('register') }}" class="font-bold text-indigo-600 hover:text-indigo-700 transition-colors">Abar shuru korun</a>
                </p>
            </div>
        </div>
    </div>
@endsection
