<!DOCTYPE html>
<html lang="en" class="h-full bg-[#0a0f1d]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CargoTrace - Global Logistics Platform')</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        dark: {
                            950: '#070b14',
                            900: '#0a0f1d',
                            850: '#0f172a',
                            800: '#131e36',
                            750: '#1a2744',
                            700: '#1e293b',
                        },
                        cyber: {
                            blue: '#0284c7',
                            cyan: '#06b6d4',
                            emerald: '#10b981',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Leaflet CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap');
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #070b14;
            color: #cbd5e1;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
        .leaflet-container {
            z-index: 10 !important;
            background: #070b14 !important;
        }
        /* Dark cyber tile inversion for OpenStreetMap (Zero API key needed, zero watermark) */
        .leaflet-tile {
            filter: invert(100%) hue-rotate(180deg) brightness(90%) contrast(90%);
        }
        /* Custom scrollbar for dark tech look */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #070b14;
        }
        ::-webkit-scrollbar-thumb {
            background: #1e293b;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #0284c7;
        }
        .glow-card {
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.8) 0%, rgba(13, 27, 42, 0.7) 100%);
            border: 1px solid rgba(30, 58, 95, 0.4);
            backdrop-filter: blur(8px);
        }
        .glow-card:hover {
            border-color: rgba(6, 182, 212, 0.4);
        }
        .gradient-btn {
            background: linear-gradient(135deg, #0284c7 0%, #06b6d4 50%, #10b981 100%);
            transition: all 0.25s ease;
        }
        .gradient-btn:hover {
            filter: brightness(1.15);
            box-shadow: 0 0 15px rgba(6, 182, 212, 0.4);
        }
    </style>
    @stack('styles')
</head>
<body class="h-full flex flex-col antialiased text-slate-300">

    @auth
    @php
        $userNotifs = \App\Models\Notification::where('user_id', Auth::id())->latest('id')->limit(8)->get();
        $unreadCount = \App\Models\Notification::where('user_id', Auth::id())->where('is_read', false)->count();
    @endphp

    <!-- Main Outer Wrapper -->
    <div class="min-h-screen flex flex-col lg:flex-row bg-[#070b14]">
        
        <!-- SIDEBAR KIRI (Permanently Fixed in Viewport, Never Shifts on Scroll) -->
        <aside class="w-full lg:w-64 bg-[#0a0f1d] border-r border-slate-800/80 text-slate-400 flex flex-col shrink-0 lg:fixed lg:top-0 lg:left-0 lg:h-screen lg:z-40">
            <!-- Brand Logo -->
            <div class="h-16 px-5 flex items-center border-b border-slate-800/80 bg-[#070b14]/90 shrink-0">
                <a href="{{ route('dashboard') }}" class="flex items-center space-x-2 group">
                    <img src="{{ asset('images/cargotrace-logo.png') }}" alt="CargoTrace Logo" loading="lazy" decoding="async" class="h-9 w-auto object-contain transition group-hover:brightness-110">
                </a>
            </div>

            <!-- Role Context Subtitle / Mode Indicator -->
            <div class="px-4 py-2 border-b border-slate-800/80 bg-[#070b14]/50 flex items-center justify-between shrink-0">
                @if(Auth::user()->isAdmin())
                    <span class="text-[10px] font-mono font-bold text-purple-300 flex items-center space-x-1.5">
                        <i class="fa-solid fa-shield-halved text-purple-400"></i>
                        <span>HQ ADMIN COMMAND</span>
                    </span>
                    <span class="w-1.5 h-1.5 rounded-full bg-purple-400 animate-pulse"></span>
                @elseif(Auth::user()->isOperator())
                    <span class="text-[10px] font-mono font-bold text-cyan-300 flex items-center space-x-1.5">
                        <i class="fa-solid fa-headset text-cyan-400"></i>
                        <span>DISPATCH TERMINAL</span>
                    </span>
                    <span class="w-1.5 h-1.5 rounded-full bg-cyan-400 animate-pulse"></span>
                @else
                    <span class="text-[10px] font-mono font-bold text-emerald-300 flex items-center space-x-1.5">
                        <i class="fa-solid fa-building text-emerald-400"></i>
                        <span>CLIENT SELF-SERVICE</span>
                    </span>
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                @endif
            </div>

            <!-- Semantic Enterprise Sidebar Navigation -->
            <nav class="p-3.5 space-y-4 flex-1 overflow-y-auto text-[13px] font-medium scrollbar-thin">
                
                <!-- GROUP 1: WORKSPACE -->
                <div class="space-y-1">
                    <div class="px-3 pt-1 pb-1 text-[10px] font-mono font-bold tracking-wider text-slate-500 uppercase flex items-center justify-between">
                        <span>Workspace</span>
                        <i class="fa-solid fa-layer-group text-[9px] text-slate-600"></i>
                    </div>

                    <!-- 1. Dashboard -->
                    <a href="{{ route('dashboard') }}" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('dashboard') ? 'bg-gradient-to-r from-sky-600/90 to-cyan-600/90 text-white font-bold shadow-md shadow-cyan-500/20 border border-cyan-400/30' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                        <i class="fa-solid fa-house w-6 text-sm {{ request()->routeIs('dashboard') ? 'text-cyan-300' : 'text-slate-500' }}"></i>
                        <span>Dashboard</span>
                    </a>

                    <!-- 2. Shipments Directory -->
                    <a href="{{ route('shipments.index') }}" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('shipments.index') || request()->routeIs('shipments.show') ? 'bg-gradient-to-r from-sky-600/90 to-cyan-600/90 text-white font-bold shadow-md shadow-cyan-500/20 border border-cyan-400/30' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                        <i class="fa-solid fa-box-archive w-6 text-sm {{ request()->routeIs('shipments.index') || request()->routeIs('shipments.show') ? 'text-cyan-300' : 'text-slate-500' }}"></i>
                        <span>{{ Auth::user()->isCustomer() ? 'My Consignments' : 'Shipments' }}</span>
                    </a>

                    <!-- 3. New Consignment -->
                    <a href="{{ route('shipments.create') }}" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('shipments.create') ? 'bg-gradient-to-r from-sky-600/90 to-cyan-600/90 text-white font-bold shadow-md shadow-cyan-500/20 border border-cyan-400/30' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                        <i class="fa-solid fa-circle-plus w-6 text-sm {{ request()->routeIs('shipments.create') ? 'text-cyan-300' : 'text-slate-500' }}"></i>
                        <span>New Consignment</span>
                    </a>

                    <!-- 4. Exceptions & Holds -->
                    <a href="{{ route('exceptions.index') }}" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('exceptions.*') ? 'bg-gradient-to-r from-sky-600/90 to-cyan-600/90 text-white font-bold shadow-md shadow-cyan-500/20 border border-cyan-400/30' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                        <i class="fa-solid fa-triangle-exclamation w-6 text-sm {{ request()->routeIs('exceptions.*') ? 'text-cyan-300' : 'text-rose-400/80' }}"></i>
                        <span>Exceptions</span>
                    </a>

                    <!-- 5. Public Tracker / Live Fleet Radar -->
                    <a href="{{ route('tracking.radar') }}" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('tracking.*') ? 'bg-gradient-to-r from-sky-600/90 to-cyan-600/90 text-white font-bold shadow-md shadow-cyan-500/20 border border-cyan-400/30' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                        <i class="fa-solid fa-location-crosshairs w-6 text-sm {{ request()->routeIs('tracking.*') ? 'text-cyan-300' : 'text-emerald-400' }}"></i>
                        <span>Live Fleet Radar</span>
                    </a>

                    <!-- 6. Notifications -->
                    <a href="{{ route('notifications.index') }}" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('notifications.*') ? 'bg-gradient-to-r from-sky-600/90 to-cyan-600/90 text-white font-bold shadow-md shadow-cyan-500/20 border border-cyan-400/30' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                        <i class="fa-regular fa-bell w-6 text-sm {{ request()->routeIs('notifications.*') ? 'text-cyan-300' : 'text-slate-500' }}"></i>
                        <span>Notifications</span>
                        @if($unreadCount > 0)
                        <span class="ml-auto px-1.5 py-0.2 rounded-full text-[9px] font-mono font-bold bg-cyan-500 text-slate-950 shadow-sm shadow-cyan-500/50">
                            {{ $unreadCount }}
                        </span>
                        @endif
                    </a>
                </div>

                <!-- GROUP 2: GLOBAL INTELLIGENCE (Cyan Header) -->
                <div class="space-y-1 pt-1">
                    <div class="px-3 pt-2 pb-1 text-[10px] font-mono font-bold tracking-wider text-cyan-400 uppercase flex items-center justify-between">
                        <span>Global Intelligence</span>
                        <i class="fa-solid fa-globe text-[9px] text-cyan-500/80"></i>
                    </div>

                    <!-- 7. Currency Converter -->
                    <a href="{{ route('intelligence.currency') }}" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('intelligence.currency*') ? 'bg-gradient-to-r from-sky-600/90 to-cyan-600/90 text-white font-bold shadow-md shadow-cyan-500/20 border border-cyan-400/30' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                        <i class="fa-solid fa-coins w-6 text-sm {{ request()->routeIs('intelligence.currency*') ? 'text-cyan-300' : 'text-cyan-400/80' }}"></i>
                        <span>Currency</span>
                    </a>

                    <!-- 8. Global News -->
                    <a href="{{ route('intelligence.news') }}" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('intelligence.news*') ? 'bg-gradient-to-r from-sky-600/90 to-cyan-600/90 text-white font-bold shadow-md shadow-cyan-500/20 border border-cyan-400/30' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                        <i class="fa-solid fa-newspaper w-6 text-sm {{ request()->routeIs('intelligence.news*') ? 'text-cyan-300' : 'text-cyan-400/80' }}"></i>
                        <span>Global News</span>
                    </a>

                    <!-- 9. Global Weather -->
                    <a href="{{ route('intelligence.weather') }}" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('intelligence.weather*') ? 'bg-gradient-to-r from-sky-600/90 to-cyan-600/90 text-white font-bold shadow-md shadow-cyan-500/20 border border-cyan-400/30' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                        <i class="fa-solid fa-cloud-sun-rain w-6 text-sm {{ request()->routeIs('intelligence.weather*') ? 'text-cyan-300' : 'text-cyan-400/80' }}"></i>
                        <span>Global Weather</span>
                    </a>
                </div>

                <!-- GROUP 3: NETWORK & REFERENCE -->
                <div class="space-y-1 pt-1">
                    <div class="px-3 pt-2 pb-1 text-[10px] font-mono font-bold tracking-wider text-slate-500 uppercase flex items-center justify-between">
                        <span>Network & Reference</span>
                        <i class="fa-solid fa-diagram-project text-[9px] text-slate-600"></i>
                    </div>

                    <!-- 10. Carriers & Fleet -->
                    <a href="{{ route('carriers.index') }}" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('carriers.*') ? 'bg-gradient-to-r from-sky-600/90 to-cyan-600/90 text-white font-bold shadow-md shadow-cyan-500/20 border border-cyan-400/30' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                        <i class="fa-solid fa-ship w-6 text-sm {{ request()->routeIs('carriers.*') ? 'text-cyan-300' : 'text-slate-500' }}"></i>
                        <span>Carriers</span>
                    </a>

                    <!-- 11. Locations & Ports -->
                    <a href="{{ route('locations.index') }}" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('locations.*') ? 'bg-gradient-to-r from-sky-600/90 to-cyan-600/90 text-white font-bold shadow-md shadow-cyan-500/20 border border-cyan-400/30' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                        <i class="fa-solid fa-anchor w-6 text-sm {{ request()->routeIs('locations.*') ? 'text-cyan-300' : 'text-slate-500' }}"></i>
                        <span>Locations & Ports</span>
                    </a>
                </div>

                <!-- GROUP 4: ADMINISTRATION -->
                <div class="space-y-1 pt-1">
                    <div class="px-3 pt-2 pb-1 text-[10px] font-mono font-bold tracking-wider text-purple-400/90 uppercase flex items-center justify-between">
                        <span>Administration</span>
                        <i class="fa-solid fa-sliders text-[9px] text-purple-400/80"></i>
                    </div>

                    @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
                    <!-- 12. Analytics & Risk -->
                    <a href="{{ route('analytics.index') }}" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('analytics.*') ? 'bg-gradient-to-r from-sky-600/90 to-cyan-600/90 text-white font-bold shadow-md shadow-cyan-500/20 border border-cyan-400/30' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                        <i class="fa-solid fa-chart-line w-6 text-sm {{ request()->routeIs('analytics.*') ? 'text-cyan-300' : 'text-slate-500' }}"></i>
                        <span>Analytics</span>
                    </a>

                    <!-- 13. Reports & Customs -->
                    <a href="{{ route('reports.index') }}" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('reports.*') ? 'bg-gradient-to-r from-sky-600/90 to-cyan-600/90 text-white font-bold shadow-md shadow-cyan-500/20 border border-cyan-400/30' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                        <i class="fa-regular fa-file-lines w-6 text-sm {{ request()->routeIs('reports.*') ? 'text-cyan-300' : 'text-slate-500' }}"></i>
                        <span>Reports</span>
                    </a>

                    @if(Auth::user()->isAdmin())
                    <!-- 14. Scenario Tuning -->
                    <a href="{{ route('scenario.index') }}" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('scenario.*') ? 'bg-gradient-to-r from-sky-600/90 to-cyan-600/90 text-white font-bold shadow-md shadow-cyan-500/20 border border-cyan-400/30' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                        <i class="fa-solid fa-sliders w-6 text-sm {{ request()->routeIs('scenario.*') ? 'text-cyan-300' : 'text-amber-400' }}"></i>
                        <span>Scenario Tuning</span>
                    </a>

                    <!-- 15. Audit Logs -->
                    <a href="{{ route('audit.index') }}" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('audit.*') ? 'bg-gradient-to-r from-sky-600/90 to-cyan-600/90 text-white font-bold shadow-md shadow-cyan-500/20 border border-cyan-400/30' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                        <i class="fa-solid fa-fingerprint w-6 text-sm {{ request()->routeIs('audit.*') ? 'text-cyan-300' : 'text-slate-500' }}"></i>
                        <span>Audit Logs</span>
                    </a>
                    @endif
                    @endif

                    <!-- 16. Settings -->
                    <a href="{{ route('settings.index') }}" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('settings.*') ? 'bg-gradient-to-r from-sky-600/90 to-cyan-600/90 text-white font-bold shadow-md shadow-cyan-500/20 border border-cyan-400/30' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                        <i class="fa-solid fa-gear w-6 text-sm {{ request()->routeIs('settings.*') ? 'text-cyan-300' : 'text-slate-500' }}"></i>
                        <span>Users & Settings</span>
                    </a>
                </div>

            </nav>

            <!-- Bottom User & Logout -->
            <div class="p-3 border-t border-slate-800/80 bg-[#070b14]/90 shrink-0">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:bg-rose-950/40 hover:text-rose-400 border border-transparent hover:border-rose-900/40 transition">
                        <span>Sign Out</span>
                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Workspace Area -->
        <div class="flex-1 flex flex-col min-w-0 bg-[#070b14] lg:pl-64 overflow-x-hidden">
            
            <!-- Top Navbar -->
            <header class="h-16 bg-[#0a0f1d]/90 backdrop-blur-md text-white px-6 flex items-center justify-between sticky top-0 z-30 border-b border-slate-800/80">
                <h1 class="text-lg font-black tracking-tight text-white flex items-center space-x-2">
                    <span>@yield('page_title', 'Dashboard')</span>
                </h1>

                <!-- Search Input, Notifications & Profile -->
                <div class="flex items-center space-x-4">
                    <!-- Global Search -->
                    <form method="GET" action="{{ route('shipments.index') }}" class="relative hidden sm:block">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-500">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text" name="search" placeholder="Search manifest, cargo..."
                            class="w-64 pl-9 pr-4 py-1.5 bg-[#0f172a] border border-slate-700/80 rounded-lg text-xs text-slate-200 placeholder-slate-500 focus:outline-none focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 transition">
                    </form>

                    <!-- NOTIFICATION BELL & DROPDOWN -->
                    <div class="relative">
                        <button type="button" id="notifBellBtn" onclick="toggleDropdown('notificationDropdown')" class="relative p-2 text-slate-400 hover:text-cyan-400 transition focus:outline-none">
                            <i class="fa-regular fa-bell text-base"></i>
                            @if($unreadCount > 0)
                                <span class="absolute top-1 right-1 w-4 h-4 bg-rose-500 text-white rounded-full text-[9px] font-black flex items-center justify-center animate-pulse">
                                    {{ $unreadCount }}
                                </span>
                            @endif
                        </button>

                        <div id="notificationDropdown" class="hidden absolute right-0 mt-3 w-80 bg-[#0f172a] rounded-2xl shadow-2xl border border-slate-700/80 py-2 z-50 text-slate-300">
                            <div class="px-4 py-2.5 border-b border-slate-800 flex items-center justify-between">
                                <span class="font-bold text-xs text-white">Notifications ({{ $unreadCount }} Unread)</span>
                                <form action="{{ route('notifications.markAllRead') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-[10px] text-cyan-400 hover:underline font-semibold">Mark All as Read</button>
                                </form>
                            </div>

                            <div class="max-h-72 overflow-y-auto divide-y divide-slate-800/80">
                                @forelse($userNotifs as $notif)
                                <div class="p-3 hover:bg-slate-800/50 transition {{ $notif->is_read ? 'opacity-50' : 'bg-cyan-950/20' }}">
                                    <div class="flex items-center space-x-2">
                                        <span class="w-2 h-2 rounded-full {{ $notif->type === 'EXCEPTION' ? 'bg-rose-500' : 'bg-cyan-400' }}"></span>
                                        <span class="text-xs font-bold text-white truncate">{{ $notif->title }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-400 mt-1 leading-snug">{{ $notif->message }}</p>
                                    <div class="flex items-center justify-between text-[10px] text-slate-500 mt-2">
                                        <span>{{ $notif->created_at->diffForHumans() }}</span>
                                        @if(!$notif->is_read)
                                        <form action="{{ route('notifications.read', $notif->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="text-cyan-400 hover:underline">Mark read</button>
                                        </form>
                                        @endif
                                    </div>
                                </div>
                                @empty
                                <div class="p-6 text-center text-xs text-slate-500">
                                    <i class="fa-regular fa-bell-slash text-2xl mb-1 block text-slate-600"></i>
                                    No notifications recorded.
                                </div>
                                @endforelse
                            </div>

                            <a href="{{ route('notifications.index') }}" class="block p-2 text-center text-xs font-bold text-cyan-400 hover:text-cyan-300 hover:bg-slate-800/80 border-t border-slate-800 transition">
                                View Full Notification Queue →
                            </a>
                        </div>
                    </div>

                    <!-- Prominent Role Badge -->
                    <div class="hidden sm:flex items-center space-x-2">
                        @if(Auth::user()->isAdmin())
                            <span class="px-2.5 py-1 rounded-xl text-[10px] font-mono font-bold bg-purple-950/80 text-purple-300 border border-purple-700/80 shadow-sm flex items-center space-x-1.5">
                                <i class="fa-solid fa-shield-halved text-purple-400"></i>
                                <span>ADMINISTRATOR</span>
                            </span>
                        @elseif(Auth::user()->isOperator())
                            <span class="px-2.5 py-1 rounded-xl text-[10px] font-mono font-bold bg-cyan-950/80 text-cyan-300 border border-cyan-700/80 shadow-sm flex items-center space-x-1.5">
                                <i class="fa-solid fa-headset text-cyan-400"></i>
                                <span>OPERATOR</span>
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-xl text-[10px] font-mono font-bold bg-emerald-950/80 text-emerald-300 border border-emerald-700/80 shadow-sm flex items-center space-x-1.5">
                                <i class="fa-solid fa-building text-emerald-400"></i>
                                <span>CLIENT / SHIPPER</span>
                            </span>
                        @endif

                        <!-- Top Navbar Sign Out Button (matches reference layout) -->
                        <form action="{{ route('logout') }}" method="POST" class="inline-block">
                            @csrf
                            <button type="submit" class="px-3 py-1 rounded-xl text-xs font-semibold text-slate-300 hover:text-white bg-slate-800/80 hover:bg-rose-950/40 hover:border-rose-800/60 border border-slate-700/80 transition flex items-center space-x-1.5">
                                <span>Sign Out</span>
                                <i class="fa-solid fa-arrow-right-from-bracket text-[10px] text-slate-400"></i>
                            </button>
                        </form>
                    </div>

                    <!-- USER AVATAR & DROPDOWN -->
                    <div class="relative">
                        <button type="button" id="profileDropdownBtn" onclick="toggleDropdown('profileDropdown')" class="flex items-center space-x-2.5 cursor-pointer focus:outline-none p-1 rounded-lg hover:bg-slate-800/50 transition">
                            <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-sky-500 to-emerald-500 text-slate-950 flex items-center justify-center text-xs font-black shadow-xs">
                                {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                            </div>
                            <span class="text-xs font-bold text-slate-200 hidden md:inline">{{ Auth::user()->name }}</span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                        </button>

                        <div id="profileDropdown" class="hidden absolute right-0 mt-3 w-60 bg-[#0f172a] rounded-2xl shadow-2xl border border-slate-700/80 py-2 z-50 text-slate-300">
                            <div class="px-4 py-2.5 border-b border-slate-800">
                                <p class="text-xs font-bold text-white">{{ Auth::user()->name }}</p>
                                <p class="text-[11px] text-slate-400 truncate">{{ Auth::user()->email }}</p>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded text-[9px] font-bold uppercase font-mono bg-cyan-950/80 text-cyan-300 border border-cyan-800/60">
                                    Role: {{ Auth::user()->role }}
                                </span>
                            </div>

                            <a href="{{ route('settings.index') }}" class="flex items-center px-4 py-2 text-xs text-slate-300 hover:bg-slate-800/80 hover:text-white transition">
                                <i class="fa-solid fa-gear w-5 text-cyan-400"></i>
                                <span>Settings & Organization</span>
                            </a>

                            <a href="{{ route('reports.index') }}" class="flex items-center px-4 py-2 text-xs text-slate-300 hover:bg-slate-800/80 hover:text-white transition">
                                <i class="fa-regular fa-file-lines w-5 text-emerald-400"></i>
                                <span>Export & Reports</span>
                            </a>

                            <div class="border-t border-slate-800 mt-1 pt-1">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center px-4 py-2 text-xs text-rose-400 hover:bg-rose-950/40 transition font-semibold">
                                        <i class="fa-solid fa-arrow-right-from-bracket w-5"></i>
                                        <span>Sign Out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                </div>
            </header>

            <!-- Main Content Container (Penuh & Luas, Tidak Terjepit) -->
            <main class="flex-1 w-full p-4 sm:p-6 lg:p-7">
                @if(session('success') && !str_starts_with(session('success'), 'Welcome'))
                    <div class="mb-4 p-3.5 rounded-xl bg-emerald-950/60 border border-emerald-500/40 text-emerald-300 text-xs flex items-center justify-between shadow-sm">
                        <div class="flex items-center space-x-2">
                            <i class="fa-solid fa-circle-check text-emerald-400"></i>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-emerald-200"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 p-3.5 rounded-xl bg-rose-950/60 border border-rose-500/40 text-rose-300 text-xs shadow-sm">
                        <div class="flex items-center space-x-2 font-bold mb-1">
                            <i class="fa-solid fa-triangle-exclamation text-rose-400"></i>
                            <span>Errors:</span>
                        </div>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
    @else
        <!-- Guest View -->
        <div class="min-h-screen flex flex-col justify-between bg-[#070b14]">
            @yield('content')
        </div>
    @endauth

    <script>
        function toggleDropdown(id) {
            const el = document.getElementById(id);
            const isHidden = el.classList.contains('hidden');
            document.querySelectorAll('#notificationDropdown, #profileDropdown').forEach(d => d.classList.add('hidden'));
            if (isHidden) {
                el.classList.remove('hidden');
            }
        }

        window.addEventListener('click', function(e) {
            if (!e.target.closest('#notificationDropdown') && !e.target.closest('#notifBellBtn') &&
                !e.target.closest('#profileDropdown') && !e.target.closest('#profileDropdownBtn')) {
                document.querySelectorAll('#notificationDropdown, #profileDropdown').forEach(d => d.classList.add('hidden'));
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
