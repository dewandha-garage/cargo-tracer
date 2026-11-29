@extends('layouts.app')

@section('title', 'Sign Up - CargoTrace')

@section('content')
<div class="w-full max-w-5xl mx-auto flex flex-col justify-between min-h-[90vh] py-6 px-4">
    <!-- Top Bar with Official CargoTrace Logo (Photo 3) -->
    <header class="flex items-center justify-between w-full border-b border-slate-800/80 pb-5 mb-8">
        <!-- Logo from Photo 3 -->
        <a href="{{ url('/') }}" class="flex items-center space-x-3 group">
            <img src="{{ asset('images/cargotrace-logo.png') }}" alt="CargoTrace Logo" loading="lazy" decoding="async" class="h-10 sm:h-11 w-auto object-contain transition duration-200 group-hover:brightness-110">
        </a>

        <!-- System Status Badge (replaces unused dark toggle) -->
        <div class="flex items-center space-x-2 px-3 py-1.5 rounded-full bg-[#0a0f1d] border border-slate-800 text-[11px] font-mono text-cyan-400">
            <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
            <span>SECURE SYSTEM ONLINE</span>
        </div>
    </header>

    <!-- Centered Registration Card -->
    <main class="w-full max-w-lg mx-auto my-auto py-4">
        <div class="text-center mb-6">
            <h1 class="text-3xl font-extrabold text-white tracking-tight">Create an Account</h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1.5">Sign up to access client telemetry, consignment tracking & e-B/L documentation</p>
        </div>

        @if($errors->any())
            <div class="mb-5 p-3.5 rounded-xl bg-rose-950/80 border border-rose-800 text-rose-300 text-xs font-semibold space-y-1">
                <div class="flex items-center space-x-1.5 font-bold">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span>Please review the form:</span>
                </div>
                <ul class="list-disc list-inside text-[11px] text-rose-200/90 pl-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('register.store') }}" method="POST" class="space-y-4">
            @csrf

            <!-- Full Name -->
            <div>
                <label for="name" class="block text-xs font-semibold text-slate-300 mb-1.5">
                    Full Name <span class="text-rose-400">*</span>
                </label>
                <input type="text" name="name" id="name" required autofocus
                    value="{{ old('name') }}"
                    class="w-full px-4 py-2.5 rounded-xl bg-[#0f172a] border border-slate-800 text-sm text-white placeholder-slate-500 focus:border-cyan-400 focus:outline-none focus:ring-1 focus:ring-cyan-400 transition"
                    placeholder="e.g. Marcus Vance">
            </div>

            <!-- Email Address -->
            <div>
                <label for="email" class="block text-xs font-semibold text-slate-300 mb-1.5">
                    Corporate Email Address <span class="text-rose-400">*</span>
                </label>
                <input type="email" name="email" id="email" required
                    value="{{ old('email') }}"
                    class="w-full px-4 py-2.5 rounded-xl bg-[#0f172a] border border-slate-800 text-sm text-white placeholder-slate-500 focus:border-cyan-400 focus:outline-none focus:ring-1 focus:ring-cyan-400 transition"
                    placeholder="name@company.com">
            </div>

            <!-- Company Name & Phone -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="company_name" class="block text-xs font-semibold text-slate-300 mb-1.5">
                        Company Name
                    </label>
                    <input type="text" name="company_name" id="company_name"
                        value="{{ old('company_name') }}"
                        class="w-full px-4 py-2.5 rounded-xl bg-[#0f172a] border border-slate-800 text-sm text-white placeholder-slate-500 focus:border-cyan-400 focus:outline-none focus:ring-1 focus:ring-cyan-400 transition"
                        placeholder="e.g. Apex Global Tech">
                </div>
                <div>
                    <label for="phone" class="block text-xs font-semibold text-slate-300 mb-1.5">
                        Phone Contact
                    </label>
                    <input type="text" name="phone" id="phone"
                        value="{{ old('phone') }}"
                        class="w-full px-4 py-2.5 rounded-xl bg-[#0f172a] border border-slate-800 text-sm text-white placeholder-slate-500 focus:border-cyan-400 focus:outline-none focus:ring-1 focus:ring-cyan-400 transition"
                        placeholder="+62 21 555 0199">
                </div>
            </div>

            <!-- Password & Confirmation -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-300 mb-1.5">
                        Password <span class="text-rose-400">*</span>
                    </label>
                    <input type="password" name="password" id="password" required
                        class="w-full px-4 py-2.5 rounded-xl bg-[#0f172a] border border-slate-800 text-sm text-white placeholder-slate-500 focus:border-cyan-400 focus:outline-none focus:ring-1 focus:ring-cyan-400 transition"
                        placeholder="Min. 8 characters">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-slate-300 mb-1.5">
                        Confirm Password <span class="text-rose-400">*</span>
                    </label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required
                        class="w-full px-4 py-2.5 rounded-xl bg-[#0f172a] border border-slate-800 text-sm text-white placeholder-slate-500 focus:border-cyan-400 focus:outline-none focus:ring-1 focus:ring-cyan-400 transition"
                        placeholder="Repeat password">
                </div>
            </div>

            <!-- Role Badge Notice -->
            <div class="p-3 rounded-xl bg-cyan-950/40 border border-cyan-800/60 flex items-start space-x-2 text-xs text-cyan-300">
                <i class="fa-solid fa-circle-info mt-0.5 text-cyan-400 shrink-0"></i>
                <span>Accounts registered via public portal activate as <b>Client / Customer</b> with full access to consignment tracking, live radar, and electronic Bill of Lading printing.</span>
            </div>

            <!-- Submit Button (Cyber Cyan Gradient) -->
            <button type="submit"
                class="w-full mt-2 py-3.5 px-4 rounded-xl bg-gradient-to-r from-cyan-400 via-sky-400 to-emerald-400 hover:from-cyan-300 hover:via-sky-300 hover:to-emerald-300 text-slate-950 font-black text-sm tracking-wide shadow-lg shadow-cyan-500/20 transition cursor-pointer">
                Register Account
            </button>
        </form>

        <p class="text-center text-xs text-slate-400 mt-6">
            Already have an account?
            <a href="{{ route('login') }}" class="text-cyan-400 font-bold underline hover:text-cyan-300 ml-1 transition">Sign in</a>
        </p>
    </main>

    <!-- Bottom Copyright Footer -->
    <footer class="text-center text-xs text-slate-600 pt-6">
        2026 CargoTrace, All right Reserved
    </footer>
</div>
@endsection
