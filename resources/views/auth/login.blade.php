@extends('layouts.app')

@section('title', 'Login - CargoTrace')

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

    <!-- Centered Login Box (Cyber Dark Neon Theme from Photo 2) -->
    <main class="w-full max-w-[440px] mx-auto my-auto py-4">
        <!-- Header Section -->
        <div class="text-center mb-8">
            <h1 class="text-3xl sm:text-4xl font-extrabold text-white tracking-tight">Get Started Now</h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-2">Enter your credentials to access your account</p>
        </div>

        @if($errors->any())
            <div class="mb-5 p-3.5 rounded-xl bg-rose-950/80 border border-rose-800 text-rose-300 text-xs font-semibold flex items-center space-x-2">
                <i class="fa-solid fa-circle-exclamation text-rose-400"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form id="loginForm" action="{{ route('login') }}" method="POST" class="space-y-4">
            @csrf

            <!-- Email Address Input -->
            <div>
                <label for="email" class="block text-xs font-semibold text-slate-300 mb-2">Email address</label>
                <input type="email" name="email" id="email" required autofocus
                    value="{{ old('email') }}"
                    class="w-full px-4 py-3 rounded-xl bg-[#0f172a] border border-slate-800 text-sm text-white placeholder-slate-500 focus:border-cyan-400 focus:outline-none focus:ring-1 focus:ring-cyan-400 transition"
                    placeholder="name@company.com">
            </div>

            <!-- Password Input -->
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label for="password" class="text-xs font-semibold text-slate-300">Password</label>
                    <a href="javascript:void(0)" onclick="alert('Password reset link has been dispatched to your corporate email.')" class="text-xs text-cyan-400 hover:text-cyan-300 transition">
                        Forgot password?
                    </a>
                </div>
                <div class="relative">
                    <input type="password" name="password" id="password" required
                        value=""
                        class="w-full px-4 py-3 pr-11 rounded-xl bg-[#0f172a] border border-slate-800 text-sm text-white placeholder-slate-500 focus:border-cyan-400 focus:outline-none focus:ring-1 focus:ring-cyan-400 transition"
                        placeholder="min 8 chars">
                    <button type="button" onclick="togglePasswordVisibility()" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-cyan-400 cursor-pointer">
                        <i id="passwordEyeIcon" class="fa-regular fa-eye text-sm"></i>
                    </button>
                </div>
            </div>

            <!-- Agreement Checkbox -->
            <div class="flex items-center space-x-2.5 pt-1">
                <input type="checkbox" id="terms" checked required class="w-4 h-4 rounded bg-[#0f172a] border-slate-700 text-cyan-500 focus:ring-cyan-400 focus:ring-offset-0 cursor-pointer">
                <label for="terms" class="text-xs text-slate-300 cursor-pointer select-none">
                    I agree to the <a href="javascript:void(0)" class="underline text-cyan-400 hover:text-cyan-300">Terms & Privacy</a>
                </label>
            </div>

            <!-- Primary Login Button (Cyber Cyan / Emerald Gradient from Photo 2) -->
            <button type="submit"
                class="w-full mt-3 py-3.5 px-4 rounded-xl bg-gradient-to-r from-cyan-400 via-sky-400 to-emerald-400 hover:from-cyan-300 hover:via-sky-300 hover:to-emerald-300 text-slate-950 font-black text-sm tracking-wide shadow-lg shadow-cyan-500/20 transition cursor-pointer">
                Login
            </button>
        </form>

        <!-- Divider -->
        <div class="relative my-6">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-slate-800"></div>
            </div>
            <div class="relative flex justify-center text-xs">
                <span class="px-3 bg-[#070b14] text-slate-500 font-mono">or</span>
            </div>
        </div>

        <!-- Social Logins (Google & Apple placed below Login button) -->
        <div class="grid grid-cols-2 gap-3">
            <button type="button" onclick="alert('Enterprise Google SSO is disabled. Please sign in with your email and password.')"
                class="flex items-center justify-center space-x-2 py-3 px-3 rounded-xl bg-[#0f172a] hover:bg-slate-800/80 border border-slate-800 text-slate-200 font-medium text-xs transition cursor-pointer">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                </svg>
                <span class="truncate">Log in with Google</span>
            </button>

            <button type="button" onclick="alert('Enterprise Apple ID SSO is disabled. Please sign in with your email and password.')"
                class="flex items-center justify-center space-x-2 py-3 px-3 rounded-xl bg-[#0f172a] hover:bg-slate-800/80 border border-slate-800 text-slate-200 font-medium text-xs transition cursor-pointer">
                <svg class="w-4 h-4 fill-current text-white shrink-0" viewBox="0 0 170 170">
                    <path d="M150.37 130.25c-2.45 5.66-5.35 10.87-8.71 15.66-4.58 6.53-8.33 11.05-11.22 13.56-4.48 4.12-9.28 6.23-14.42 6.35-3.69 0-8.14-1.05-13.32-3.18-5.19-2.12-9.97-3.17-14.34-3.17-4.58 0-9.49 1.05-14.75 3.17-5.26 2.13-9.5 3.24-12.74 3.35-4.35.13-9.16-1.9-14.42-6.08-3.69-3.04-7.69-7.85-12.01-14.42-6.19-9.35-11.19-20.09-15.01-32.22-3.82-12.13-5.73-23.44-5.73-33.93 0-14.79 3.82-27.14 11.45-37.06 7.63-9.91 17.15-15.01 28.56-15.3 4.8.13 10.36 1.34 16.69 3.65 6.33 2.31 10.4 3.51 12.21 3.6 1.49-.1 5.66-1.32 12.51-3.67 6.85-2.35 12.63-3.37 17.33-3.07 13.06.67 23.47 5.17 31.23 13.5-11.41 6.9-17 16.48-16.78 28.74.22 9.57 3.91 17.65 11.07 24.24 7.16 6.59 15.65 10.32 25.47 11.2-2.12 6.64-4.78 13.43-7.98 20.37zM119.22 31.84c0-7.72 2.76-14.98 8.28-21.78 5.52-6.8 12.29-10.87 20.31-12.21.67 7.72-1.9 14.88-7.72 21.48-5.82 6.6-12.77 10.74-20.87 12.51z"/>
                </svg>
                <span class="truncate">Log in with Apple</span>
            </button>
        </div>

        <!-- Sign Up Link -->
        <p class="text-center text-xs text-slate-400 mt-6">
            Don't have an account?
            <a href="{{ route('register') }}" class="text-cyan-400 font-bold underline hover:text-cyan-300 ml-1 transition">Sign up</a>
        </p>
    </main>

    <!-- Bottom Copyright Footer -->
    <footer class="text-center text-xs text-slate-600 pt-6">
        2026 CargoTrace, All right Reserved
    </footer>
</div>
@endsection

@push('scripts')
<script>
    function togglePasswordVisibility() {
        const input = document.getElementById('password');
        const icon = document.getElementById('passwordEyeIcon');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
</script>
@endpush
