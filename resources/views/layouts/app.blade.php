<!DOCTYPE html>
<html lang="id" class="scroll-smooth" data-role="{{ auth()->user()->getRoleNames()->first() ?? 'tamu' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Svara Hotel & Suites</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo.jpg') }}">

    <script>
        (function () {
            const saved = localStorage.getItem('svara_sidebar_open');
            const isOpen = saved !== null ? saved === 'true' : window.innerWidth >= 768;
            document.documentElement.dataset.sidebar = isOpen ? 'open' : 'mini';
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --shell: #131211;
            --canvas: #F2E9D8;
            --gold: #C6A15B;
            --gold-dark: #A37E3C;
            --gold-light: #E6C786;
            --gold-pale: #F3DFB5;
        }

        html, body {
            margin: 0;
            padding: 0;
            height: 100%;
            overflow: hidden;
            overscroll-behavior: none;
            font-family: 'Manrope', sans-serif;
            background-color: var(--shell);
            color: #1C1917;
        }

        .font-editorial {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-weight: 600;
            letter-spacing: -0.005em;
            font-variant-numeric: lining-nums;
        }

        /* Sembunyikan scrollbar pada sidebar (tetap bisa di-scroll jika layar pendek) */
        .sb-scroll::-webkit-scrollbar {
            display: none;
            width: 0;
            height: 0;
        }
        .sb-scroll {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        /* Top Bar Fixed */
        .app-topbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 40;
            height: 56px;
            background-color: var(--shell);
        }

        .brand-monogram {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            background-color: color-mix(in srgb, var(--gold) 16%, transparent);
            border: 1px solid color-mix(in srgb, var(--gold) 50%, transparent);
            color: var(--gold-light);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .brand-title {
            color: var(--gold-pale);
            font-size: 20px;
            line-height: 1;
            letter-spacing: 0.02em;
        }

        .topbar-toggle {
            padding: 6px;
            border-radius: 8px;
            color: #a8a29e;
            background: transparent;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .topbar-toggle:hover {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.1);
        }

        .topbar-chip {
            background-color: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.09);
            color: #e7e5e4;
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 12px;
        }
        a.topbar-chip:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: #ffffff;
        }

        .role-pill {
            background-color: color-mix(in srgb, var(--gold) 16%, transparent);
            border: 1px solid color-mix(in srgb, var(--gold) 42%, transparent);
            color: var(--gold-pale);
            border-radius: 8px;
            padding: 6px 12px;
        }
        .role-pill:hover {
            background-color: color-mix(in srgb, var(--gold) 28%, transparent);
        }

        /* Sidebar Fixed Solid Full Height */
        aside[data-app-sidebar] {
            position: fixed;
            top: 56px;
            bottom: 0;
            left: 0;
            z-index: 35;
            background-color: var(--shell);
            color: #d6d3d1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }

        .sb-divider {
            border-top: 1px solid rgba(255, 255, 255, 0.07);
        }

        .sb-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.45rem 0.85rem;
            border-radius: 0.75rem;
            color: #d6d3d1;
            font-weight: 500;
            transition: background-color 0.18s ease, color 0.18s ease;
        }
        .sb-link:hover {
            background-color: rgba(255, 255, 255, 0.06);
            color: #ffffff;
        }

        .sb-link-active {
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%) !important;
            color: #141210 !important;
            font-weight: 600 !important;
            box-shadow: 0 6px 16px -4px color-mix(in srgb, var(--gold) 40%, transparent);
        }
        .sb-link-active svg {
            color: #141210 !important;
            opacity: 1 !important;
        }

        .sb-public-badge {
            font-size: 10px;
            padding: 2px 7px;
            border-radius: 6px;
            background-color: color-mix(in srgb, var(--gold) 14%, transparent);
            border: 1px solid color-mix(in srgb, var(--gold) 35%, transparent);
            color: var(--gold-light);
            flex-shrink: 0;
        }

        .sb-avatar {
            width: 34px;
            height: 34px;
            border-radius: 9999px;
            background-color: color-mix(in srgb, var(--gold) 16%, transparent);
            border: 1px solid color-mix(in srgb, var(--gold) 45%, transparent);
            color: var(--gold-pale);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            flex-shrink: 0;
        }

        /* Kanvas Utama Terkunci (Scroll hanya terjadi di dalam panel ini) */
        .workspace-shell {
            position: fixed;
            top: 56px;
            right: 0;
            bottom: 0;
            left: 0;
            overflow-y: auto;
            overflow-x: hidden;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
            background-color: var(--canvas);
            color: #1C1917;
        }

        /* Desktop: Expanded (252px) vs Mini Icon-Only (72px) */
        @media (min-width: 768px) {
            .workspace-shell {
                border-top-left-radius: 20px;
            }

            html[data-sidebar="open"] aside[data-app-sidebar] {
                width: 252px;
            }
            html[data-sidebar="open"] .workspace-shell {
                left: 252px;
            }
            html[data-sidebar="open"] .sb-mini-only {
                display: none !important;
            }

            html[data-sidebar="mini"] aside[data-app-sidebar] {
                width: 72px;
            }
            html[data-sidebar="mini"] .workspace-shell {
                left: 72px;
            }
            html[data-sidebar="mini"] .sb-full-only {
                display: none !important;
            }
            html[data-sidebar="mini"] .sb-nav {
                padding-left: 8px;
                padding-right: 8px;
            }
            html[data-sidebar="mini"] .sb-section-label {
                text-align: center;
                padding-left: 0;
                padding-right: 0;
                font-size: 9px;
                letter-spacing: 0.04em;
            }
            html[data-sidebar="mini"] .sb-link {
                width: 40px;
                height: 40px;
                padding: 0;
                margin-left: auto;
                margin-right: auto;
                justify-content: center;
            }
            html[data-sidebar="mini"] .sb-footer {
                padding-left: 8px;
                padding-right: 8px;
            }
            html[data-sidebar="mini"] .sb-profile-row {
                justify-content: center;
            }
        }

        /* Mobile Drawer */
        @media (max-width: 767px) {
            .sb-mini-only {
                display: none !important;
            }
            .workspace-shell {
                left: 0;
                border-top-left-radius: 16px;
                border-top-right-radius: 16px;
            }
            aside[data-app-sidebar] {
                width: 260px;
                z-index: 50;
                transition: transform 0.2s ease-out;
            }
            html[data-sidebar="mini"] aside[data-app-sidebar] {
                transform: translateX(-100%);
            }
            html[data-sidebar="open"] aside[data-app-sidebar] {
                transform: translateX(0);
            }
        }

        /* Mode Cetak Laporan */
        @media print {
            html, body {
                height: auto !important;
                overflow: visible !important;
                background: #ffffff !important;
            }
            .workspace-shell {
                position: static !important;
                inset: auto !important;
                height: auto !important;
                overflow: visible !important;
                background: #ffffff !important;
                border-radius: 0 !important;
            }
            .app-topbar, aside[data-app-sidebar] {
                display: none !important;
            }
        }
    </style>
</head>
<body x-data="{
          sidebarOpen: document.documentElement.dataset.sidebar === 'open',
          ready: false,
          setSidebar(val) {
              this.sidebarOpen = val;
              localStorage.setItem('svara_sidebar_open', val ? 'true' : 'false');
              document.documentElement.dataset.sidebar = val ? 'open' : 'mini';
          }
      }"
      x-init="setTimeout(() => ready = true, 60)"
      class="antialiased">

    <!-- Unified Fixed Top Bar -->
    <header class="app-topbar px-4 lg:px-6 flex items-center justify-between gap-4">
        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
            <a href="{{ route('dashboard') }}" title="Svara Hotel & Suites" class="flex items-center gap-2.5 shrink-0">
                <div class="brand-monogram font-editorial text-lg overflow-hidden" x-data="{ logoFailed: false }">
                    <img x-show="!logoFailed"
                         src="{{ asset('images/logo.jpg') }}"
                         alt="Logo Svara Hotel & Suites"
                         x-on:error="logoFailed = true"
                         class="w-full h-full object-cover">
                    <span x-show="logoFailed" style="display: none;">S</span>
                </div>
                <span class="font-editorial brand-title hidden sm:inline">Svara Hotel</span>
            </a>

            <span class="text-stone-600 text-base font-light select-none">/</span>

            <button type="button"
                    @click="setSidebar(!sidebarOpen)"
                    :title="sidebarOpen ? 'Perkecil Sidebar (Mode Ikon)' : 'Perluas Sidebar'"
                    class="topbar-toggle shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18"/>
                </svg>
            </button>
        </div>

        <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
            <span class="topbar-chip hidden lg:inline-flex items-center gap-1.5 tabular-nums">
                <svg class="w-3.5 h-3.5" style="color: #DFC07F;" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
                </svg>
                {{ now()->format('d M Y') }}
            </span>

            <a href="{{ route('explore') }}" class="topbar-chip hidden sm:inline-flex items-center gap-1.5 font-medium transition">
                <span>Lihat Katalog</span>
                <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                </svg>
            </a>

            <a href="{{ route('profile.edit') }}" class="role-pill inline-flex items-center gap-2 transition">
                <svg class="w-3.5 h-3.5" style="color: #DFC07F;" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                </svg>
                <span class="text-[11px] font-semibold uppercase tracking-wider">
                    {{ auth()->user()->getRoleNames()->first() ?? 'User' }}
                </span>
            </a>
        </div>
    </header>

    <!-- Backdrop Mobile -->
    <div x-show="sidebarOpen"
         x-transition.opacity
         @click="setSidebar(false)"
         class="fixed inset-0 z-40 bg-stone-950/65 backdrop-blur-xs md:hidden"
         style="top: 56px; display: none;"></div>

    <!-- Sidebar Fixed Solid Full Height -->
    <aside data-app-sidebar
           :style="ready ? 'transition: width 0.2s ease-out, transform 0.2s ease-out;' : ''">

        <!-- Menu Navigasi -->
        <nav @click="if (window.innerWidth < 768) setSidebar(false)" class="sb-nav sb-scroll flex-1 min-h-0 overflow-y-auto px-3.5 pt-2 pb-3 space-y-0.5 text-[13px]">
            <p class="sb-section-label px-3 pb-1 text-[10px] font-medium tracking-wider text-stone-500">
                <span class="sb-full-only">Menu Utama</span>
                <span class="sb-mini-only">Utama</span>
            </p>

            <a href="{{ route('dashboard') }}"
               title="Dashboard"
               class="sb-link whitespace-nowrap {{ request()->routeIs('dashboard') ? 'sb-link-active' : '' }}">
                <svg class="w-[18px] h-[18px] shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>
                </svg>
                <span class="sb-full-only truncate">Dashboard</span>
            </a>

            <a href="{{ route('reservations.index') }}"
               title="{{ auth()->user()->hasRole('tamu') ? 'Reservasi Saya' : 'Data Reservasi' }}"
               class="sb-link whitespace-nowrap {{ request()->routeIs('reservations.*') ? 'sb-link-active' : '' }}">
                <svg class="w-[18px] h-[18px] shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
                </svg>
                <span class="sb-full-only truncate">{{ auth()->user()->hasRole('tamu') ? 'Reservasi Saya' : 'Data Reservasi' }}</span>
            </a>

            @can('operasional-frontdesk')
                <div class="sb-divider" style="margin-top: 10px; padding-top: 10px;">
                    <p class="sb-section-label px-3 pb-1 text-[10px] font-medium tracking-wider text-stone-500 whitespace-nowrap">
                        <span class="sb-full-only">Operasional Hotel</span>
                        <span class="sb-mini-only">Hotel</span>
                    </p>
                </div>

                <a href="{{ route('rooms.index') }}"
                   title="Unit & Status Kamar"
                   class="sb-link whitespace-nowrap {{ request()->routeIs('rooms.*') ? 'sb-link-active' : '' }}">
                    <svg class="w-[18px] h-[18px] shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path d="M2 20v-8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v8"/><path d="M4 10V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M2 16h20"/>
                    </svg>
                    <span class="sb-full-only truncate">Unit & Status Kamar</span>
                </a>

                <a href="{{ route('reports.index') }}"
                   title="Laporan Operasional"
                   class="sb-link whitespace-nowrap {{ request()->routeIs('reports.*') ? 'sb-link-active' : '' }}">
                    <svg class="w-[18px] h-[18px] shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>
                    </svg>
                    <span class="sb-full-only truncate">Laporan Operasional</span>
                </a>
            @endcan

            @if(auth()->user()->can('kelola-master-kamar') || auth()->user()->can('kelola-pengguna'))
                <div class="sb-divider" style="margin-top: 10px; padding-top: 10px;">
                    <p class="sb-section-label px-3 pb-1 text-[10px] font-medium tracking-wider text-stone-500 whitespace-nowrap">
                        <span class="sb-full-only">Master Data</span>
                        <span class="sb-mini-only">Master</span>
                    </p>
                </div>

                @can('kelola-master-kamar')
                    <a href="{{ route('room-types.index') }}"
                       title="Tipe Kamar & Tarif"
                       class="sb-link whitespace-nowrap {{ request()->routeIs('room-types.*') ? 'sb-link-active' : '' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/>
                        </svg>
                        <span class="sb-full-only truncate">Tipe Kamar & Tarif</span>
                    </a>

                    <a href="{{ route('facilities.index') }}"
                       title="Master Fasilitas"
                       class="sb-link whitespace-nowrap {{ request()->routeIs('facilities.*') ? 'sb-link-active' : '' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        <span class="sb-full-only truncate">Master Fasilitas</span>
                    </a>
                @endcan

                @can('kelola-pengguna')
                    <a href="{{ route('users.index') }}"
                       title="Manajemen Pengguna"
                       class="sb-link whitespace-nowrap {{ request()->routeIs('users.*') ? 'sb-link-active' : '' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        <span class="sb-full-only truncate">Manajemen Pengguna</span>
                    </a>
                @endcan
            @endif

            <div class="sb-divider" style="margin-top: 10px; padding-top: 10px;">
                <p class="sb-section-label px-3 pb-1 text-[10px] font-medium tracking-wider text-stone-500 whitespace-nowrap">
                    <span class="sb-full-only">Portal Tamu</span>
                    <span class="sb-mini-only">Portal</span>
                </p>
            </div>

            <a href="{{ route('explore') }}"
               title="Katalog Suites (Publik)"
               class="sb-link justify-between whitespace-nowrap">
                <span class="flex items-center gap-3 min-w-0">
                    <svg class="w-[18px] h-[18px] shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>
                    </svg>
                    <span class="sb-full-only truncate">Katalog Suites</span>
                </span>
                <span class="sb-full-only sb-public-badge">Publik</span>
            </a>
        </nav>

        <!-- Utilitas & Identitas Akun di Dasar Sidebar -->
        <div class="sb-footer px-3.5 py-3 sb-divider space-y-0.5 text-[13px] shrink-0" style="background-color: var(--shell);">
            <a href="{{ route('profile.edit') }}"
               title="Pengaturan Profil"
               class="sb-link whitespace-nowrap {{ request()->routeIs('profile.*') ? 'sb-link-active' : '' }}">
                <svg class="w-[18px] h-[18px] shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l-.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                </svg>
                <span class="sb-full-only truncate">Pengaturan Profil</span>
            </a>

            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit"
                        title="Keluar dari Sesi"
                        class="sb-link w-full text-left whitespace-nowrap"
                        onmouseover="this.style.color='#fda4af'; this.style.backgroundColor='rgba(244,63,94,0.12)';"
                        onmouseout="this.style.color='#d6d3d1'; this.style.backgroundColor='transparent';">
                    <svg class="w-[18px] h-[18px] shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    <span class="sb-full-only truncate">Keluar dari Sesi</span>
                </button>
            </form>

            <!-- Profil Pengguna -->
            <div class="sb-profile-row sb-divider flex items-center gap-3 px-1.5"
                 style="margin-top: 8px; padding-top: 10px;"
                 title="{{ auth()->user()->name }} ({{ auth()->user()->getRoleNames()->first() ?? 'User' }})">
                <div class="sb-avatar">
                    {{ substr(auth()->user()->name, 0, 2) }}
                </div>
                <div class="sb-full-only min-w-0 flex-1">
                    <p class="text-[13px] font-semibold text-white truncate leading-tight">{{ auth()->user()->name }}</p>
                    <p class="text-[11px] text-stone-400 capitalize truncate mt-0.5">{{ auth()->user()->getRoleNames()->first() ?? 'User' }}</p>
                </div>
            </div>
        </div>
    </aside>

    <!-- Kanvas Konten Utama (Terkunci & Scroll Independen) -->
    <div class="workspace-shell"
         :style="ready ? 'transition: left 0.2s ease-out;' : ''">
        <main class="p-6 lg:p-8 w-full min-w-0">
            {{ $slot ?? '' }}
            @yield('content')
        </main>
    </div>

    <x-toast-notification />
    @stack('scripts')
</body>
</html>