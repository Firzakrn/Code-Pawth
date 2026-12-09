@extends('layouts.app')

@section('title', ($isStudentMap ?? false) ? 'Peta Level Kelas — CodePawth' : 'Peta Level Guru — CodePawth')

@push('styles')
    <style>
        @keyframes peekFloat {

            0%,
            100% {
                transform: translate(-50%, 0px);
            }

            50% {
                transform: translate(-50%, -4px);
            }
        }

        .animate-peek-top {
            animation: peekFloat 2.6s ease-in-out infinite;
        }

        @keyframes runStep {

            0%,
            100% {
                transform: translateY(0px) rotate(-3deg);
            }

            50% {
                transform: translateY(-6px) rotate(3deg);
            }
        }

        .animate-run-step {
            animation: runStep 0.26s ease-in-out infinite;
        }

        .pedestal-active {
            background: linear-gradient(180deg, #60A5FA 0%, #2563EB 100%);
            box-shadow: 0 8px 0 #1D4ED8, 0 15px 22px rgba(37, 99, 235, 0.32);
        }

        .pedestal-done {
            background: linear-gradient(180deg, #3B82F6 0%, #1D4ED8 100%);
            box-shadow: 0 8px 0 #1E40AF, 0 14px 20px rgba(30, 64, 175, 0.24);
        }

        .pedestal-locked {
            background: linear-gradient(180deg, #CBD5E1 0%, #94A3B8 100%);
            box-shadow: 0 8px 0 #64748B, 0 12px 18px rgba(100, 116, 139, 0.18);
        }
    </style>
@endpush

@section('content')
    @php
        // Berbeda dari Peta Level Mandiri: sumbernya materi yang diterbitkan Guru.
        $initialLevels = $teacherLevels ?? [];
        $activeClass = $selectedClass ?? null;
        $studentMap = $isStudentMap ?? false;
        $mapRoute = $studentMap ? 'murid.peta-level' : 'guru.peta-level';
        $dashboardRoute = $studentMap ? 'murid.dashboard' : 'guru.dashboard';
    @endphp

    <!-- Definisi SVG Paw Print Biru Natural -->
    <svg class="hidden" aria-hidden="true">
        <defs>
            <g id="natural-blue-paw">
                <path
                    d="M50 56C37 56 28 65 28 74C28 81 34 85 41 84C45 83.5 47.5 82.5 50 82.5C52.5 82.5 55 83.5 59 84C66 85 72 81 72 74C72 65 63 56 50 56Z"
                    fill="currentColor" />
                <ellipse cx="23" cy="51" rx="7.5" ry="10.5" transform="rotate(-24 23 51)"
                    fill="currentColor" />
                <ellipse cx="39" cy="39" rx="8" ry="11.5" transform="rotate(-9 39 39)"
                    fill="currentColor" />
                <ellipse cx="61" cy="39" rx="8" ry="11.5" transform="rotate(9 61 39)"
                    fill="currentColor" />
                <ellipse cx="77" cy="51" rx="7.5" ry="10.5" transform="rotate(24 77 51)"
                    fill="currentColor" />
            </g>
        </defs>
    </svg>

    <!-- DEKORASI BLOB MEMBENTUK AWAN DI BACKGROUND UTAMA -->
    <div class="pointer-events-none absolute inset-0 overflow-hidden z-0" aria-hidden="true">
        <div class="absolute -top-12 left-20 w-64 h-64 rounded-full bg-white/55"></div>
        <div class="absolute top-4 left-60 w-44 h-44 rounded-full bg-blue-200/35"></div>
        <div class="absolute -top-6 left-[42%] w-36 h-36 rounded-full bg-white/45"></div>

        <!-- Gugusan Blob Awan Kanan Atas -->
        <svg class="absolute -top-6 -right-10 w-[400px] sm:w-[500px] h-auto" viewBox="0 0 560 300" fill="none">
            <circle cx="430" cy="70" r="145" fill="#DCEAFF" fill-opacity="0.75" />
            <circle cx="310" cy="115" r="95" fill="#E3EFFF" fill-opacity="0.8" />
            <circle cx="515" cy="165" r="115" fill="#D5E5FF" fill-opacity="0.7" />
            <path
                d="M230 230C260 175 320 155 375 170C410 130 480 125 530 165C565 190 580 230 570 265H215C215 250 220 240 230 230Z"
                fill="#CFE1FF" fill-opacity="0.65" />
        </svg>

        <!-- Gugusan Awan Bulat Pojok Kiri Bawah -->
        <svg class="absolute -bottom-8 -left-10 w-[380px] h-auto" viewBox="0 0 420 220" fill="none">
            <circle cx="60" cy="185" r="110" fill="#D7E7FF" fill-opacity="0.8" />
            <circle cx="175" cy="200" r="95" fill="#E2EEFF" fill-opacity="0.85" />
            <circle cx="280" cy="215" r="80" fill="#D7E7FF" fill-opacity="0.7" />
        </svg>

        <!-- Gugusan Awan Bulat Pojok Kanan Bawah -->
        <svg class="absolute -bottom-8 -right-8 w-[380px] h-auto" viewBox="0 0 420 220" fill="none">
            <circle cx="360" cy="180" r="115" fill="#D7E7FF" fill-opacity="0.8" />
            <circle cx="240" cy="198" r="95" fill="#E2EEFF" fill-opacity="0.85" />
            <circle cx="135" cy="215" r="75" fill="#D7E7FF" fill-opacity="0.7" />
        </svg>

        <svg class="hidden md:block absolute top-10 left-[48%] w-5 h-5 text-blue-300" viewBox="0 0 24 24"
            fill="currentColor">
            <path d="M12 1L14.5 9.5L23 12L14.5 14.5L12 23L9.5 14.5L1 12L9.5 9.5L12 1Z" />
        </svg>
    </div>

    <!-- Top Navigation Bar -->
    <header class="relative z-10 px-5 sm:px-7 pt-3.5 pb-1 flex items-center justify-between shrink-0">
        <div class="flex items-center gap-2.5">
            <a href="{{ route($dashboardRoute) }}"
                class="inline-flex items-center gap-2 text-sm font-bold text-blue-700 hover:text-blue-900">
                <span aria-hidden="true">←</span> {{ $studentMap ? 'Dashboard Siswa' : 'Dashboard Guru' }}
            </a>
            <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/90 border border-indigo-100 text-xs font-semibold text-indigo-700 shadow-2xs">
                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                {{ $studentMap ? 'Belajar Bersama Guru' : 'Mode Pratinjau Guru' }} ({{ auth()->user()->name }})
            </span>
        </div>
    </header>

    <!-- Main Container -->
    <main class="relative z-10 flex-1 min-h-0 flex flex-col px-5 sm:px-7 pb-4 max-w-6xl w-full mx-auto gap-3">

        <!-- Banner Header Jenjang + Mascot Kanan Atas -->
        <div class="relative flex flex-col md:flex-row md:items-center justify-between gap-3 shrink-0 z-30">

            <!-- Kartu Jenjang + Dropdown Ganti Jenjang -->
            <div id="jenjang-dropdown-wrapper" class="relative max-w-md w-full z-30">
                <button type="button" id="jenjang-dropdown-trigger" onclick="toggleJenjangDropdown()"
                    aria-expanded="false" aria-haspopup="menu"
                    class="w-full text-left bg-white/95 hover:bg-white backdrop-blur-xs rounded-2xl border border-white hover:border-blue-200 shadow-soft-card px-4 py-2.5 flex items-center gap-3.5 transition-all cursor-pointer">
                    <div
                        class="w-11 h-11 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center overflow-hidden shrink-0">
                        <img src="{{ asset('images/mascot_class.png') }}" alt="Avatar Jenjang"
                            class="w-10 h-10 object-contain">
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <h1 id="banner-jenjang-title" class="text-lg sm:text-xl font-extrabold text-slate-900">
                                {{ $activeClass?->name ?? 'Kelas Guru' }}</h1>
                            <span id="banner-level-count"
                                class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-700 text-[10px] font-bold">
                                {{ count($initialLevels) }} Level
                            </span>
                        </div>
                        <p id="banner-jenjang-subtitle" class="text-xs text-slate-500 truncate">
                            @if($activeClass)
                                {{ $activeClass->level }} · {{ $studentMap ? ('Guru: ' . ($activeClass->teacher?->name ?? '—')) : ('Kode ' . $activeClass->join_code) }} · {{ count($initialLevels) }} level terbit
                            @else
                                {{ $studentMap ? 'Gabung kelas melalui Dashboard Siswa.' : 'Belum ada kelas. Buat kelas di Dashboard Guru.' }}
                            @endif
                        </p>
                    </div>
                    <span
                        class="p-1.5 rounded-lg text-slate-400 group-hover:text-blue-600 hover:bg-blue-50 transition-colors">
                        <svg id="jenjang-dropdown-chevron" class="w-4 h-4 transition-transform duration-200"
                            fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </button>

                <!-- DAFTAR KELAS GURU: mengubah sumber peta, bukan pilihan jenjang gratis. -->
                <div id="jenjang-dropdown-menu" role="menu"
                    class="hidden absolute left-0 right-0 mt-2 bg-white rounded-2xl border border-blue-100 shadow-xl p-1.5 z-50 space-y-1">
                    @forelse($teacherClasses as $kelas)
                        <a role="menuitem" href="{{ route($mapRoute, ['class_id' => $kelas->id]) }}"
                            class="w-full text-left px-3.5 py-2.5 rounded-xl flex items-center justify-between gap-3 transition-colors cursor-pointer hover:bg-blue-50/80 {{ $activeClass?->id === $kelas->id ? 'bg-blue-50 text-blue-700' : 'text-slate-700' }}">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-extrabold text-sm truncate">{{ $kelas->name }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-700 text-[10px] font-bold">
                                        {{ $kelas->level }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500">Kode: {{ $kelas->join_code }}</p>
                            </div>
                            @if($activeClass?->id === $kelas->id)
                                <x-icon name="check" class="h-4 w-4 text-blue-600" />
                            @endif
                        </a>
                    @empty
                        <p class="p-3 text-xs text-slate-500">{{ $studentMap ? 'Kamu belum mengikuti kelas.' : 'Kamu belum memiliki kelas.' }}</p>
                        <a class="block px-3 py-2 text-sm font-bold text-blue-600" href="{{ route($dashboardRoute) }}">{{ $studentMap ? '+ Gabung Kelas' : '+ Buat Kelas' }}</a>
                    @endforelse
                </div>
            </div>

            <!-- Speech Bubble & Maskot Kanan Atas -->
            <div class="hidden md:flex items-center gap-2.5 self-end z-10">
                <div
                    class="bg-white/95 px-3.5 py-2 rounded-2xl rounded-br-xs shadow-soft-card border border-blue-100 text-xs sm:text-sm font-bold text-slate-700">
                    Ayo selesaikan semua levelnya! <x-icon name="star-filled" class="inline-block h-4 w-4 text-amber-400" />
                </div>
                <img src="{{ asset('images/mascot_cheers.png') }}" alt="Maskot Penyemangat"
                    class="w-28 h-24 object-contain object-bottom drop-shadow-xs">
            </div>
        </div>

        <!-- Bar Progres & Bintang -->
        <div
            class="relative z-20 bg-white/95 backdrop-blur-xs rounded-2xl border border-white shadow-soft-card px-5 py-2.5 sm:px-6 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3 shrink-0">

            <div class="flex items-center gap-5 sm:gap-7">
                <!-- Total Bintang -->
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-amber-50 flex items-center justify-center text-amber-400">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.007 5.404.433c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.433 2.082-5.006z"
                                clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-sm sm:text-base font-extrabold text-slate-900 leading-tight">
                            <span id="total-stars">{{ count($initialLevels) }}</span> / <span id="max-stars">{{ count($initialLevels) }}</span>
                        </div>
                        <div class="text-[11px] text-slate-500 font-medium">{{ $studentMap ? 'Bintang Terkumpul' : 'Materi Terbit' }}</div>
                    </div>
                </div>

                <div class="w-px h-7 bg-slate-200"></div>

                <!-- Level Saat Ini -->
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-amber-50 flex items-center justify-center text-amber-500">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M5.166 2.621v.858c-1.035.148-2.059.33-3.071.543a.75.75 0 00-.584.859 6.753 6.753 0 006.138 5.6 6.73 6.73 0 002.743 1.346A6.707 6.707 0 019.279 15H8.54c-1.036 0-1.875.84-1.875 1.875V19.5h-.75a2.25 2.25 0 00-2.25 2.25c0 .414.336.75.75.75h15a.75.75 0 00.75-.75 2.25 2.25 0 00-2.25-2.25h-.75v-2.625c0-1.036-.84-1.875-1.875-1.875h-.739a6.706 6.706 0 01-1.112-3.173 6.73 6.73 0 002.743-1.347 6.753 6.753 0 006.139-5.6.75.75 0 00-.585-.858 47.077 47.077 0 00-3.07-.543V2.62a.75.75 0 00-.658-.744 49.22 49.22 0 00-6.093-.377c-2.063 0-4.096.128-6.093.377a.75.75 0 00-.657.744zm0 2.629c0 1.196.312 2.32.857 3.294A5.266 5.266 0 013.16 5.337a45.6 45.6 0 012.006-.343v.256zm13.5 0v-.256c.674.1 1.343.214 2.006.343a5.265 5.265 0 01-2.863 3.207 6.72 6.72 0 00.857-3.294z"
                                clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div>
                        <div id="active-level-title"
                            class="text-sm sm:text-base font-extrabold text-slate-900 leading-tight">Level 1</div>
                        <div class="text-[11px] text-slate-500 font-medium">Peta Materi Kelas</div>
                    </div>
                </div>
            </div>

            <!-- Progress Bar Horizontal -->
            <div class="flex items-center gap-3 flex-1 md:max-w-md">
                <div class="flex-1 h-3 bg-slate-100 rounded-full overflow-hidden p-0.5 border border-slate-200/60">
                    <div id="progress-bar-fill"
                        class="h-full bg-gradient-to-r from-blue-500 to-blue-600 rounded-full transition-all duration-500"
                        style="width: 0%;"></div>
                </div>
                <span id="progress-percent"
                    class="text-xs sm:text-sm font-extrabold text-slate-700 min-w-[4rem] text-right">0%</span>
            </div>
        </div>

        <!-- KANVAS PETA LEVEL DINAMIS -->
        <div
            class="flex-1 min-h-[340px] lg:min-h-0 flex flex-col relative bg-gradient-to-b from-[#EAF2FF] via-[#E5F0FF] to-[#DCEBFF] rounded-3xl border-2 border-white shadow-soft-card p-4 sm:p-5 overflow-hidden select-none">

            <!-- Corak Awan & Paw Print Biru Besar Natural -->
            <div class="pointer-events-none absolute inset-0 overflow-hidden z-0" aria-hidden="true">
                <svg class="absolute -top-6 -left-6 w-60 h-32 text-white/60" viewBox="0 0 260 140" fill="currentColor">
                    <circle cx="40" cy="30" r="55" />
                    <circle cx="105" cy="20" r="45" />
                    <circle cx="165" cy="10" r="35" />
                </svg>

                <svg class="absolute -top-6 -right-6 w-64 h-32 text-white/55" viewBox="0 0 280 140" fill="currentColor">
                    <circle cx="240" cy="25" r="60" />
                    <circle cx="170" cy="15" r="45" />
                    <circle cx="110" cy="5" r="32" />
                </svg>

                <!-- Paw Print Biru Besar -->
                <svg class="absolute top-12 left-5 w-16 h-16 sm:w-20 sm:h-20 text-blue-300/45 -rotate-[22deg]"
                    viewBox="0 0 100 100">
                    <use href="#natural-blue-paw" />
                </svg>
                <svg class="absolute bottom-10 left-12 w-20 h-20 sm:w-24 sm:h-24 text-blue-300/50 rotate-[18deg]"
                    viewBox="0 0 100 100">
                    <use href="#natural-blue-paw" />
                </svg>
                <svg class="absolute top-10 right-[31%] w-16 h-16 sm:w-20 sm:h-20 text-blue-300/45 rotate-[25deg]"
                    viewBox="0 0 100 100">
                    <use href="#natural-blue-paw" />
                </svg>
                <svg class="absolute bottom-10 right-36 w-20 h-20 sm:w-24 sm:h-24 text-blue-300/50 -rotate-[16deg]"
                    viewBox="0 0 100 100">
                    <use href="#natural-blue-paw" />
                </svg>

                <!-- Awan Berlapis Bawah -->
                <svg class="absolute bottom-0 left-0 w-full h-24 text-white/50" viewBox="0 0 1200 150"
                    preserveAspectRatio="none" fill="currentColor">
                    <circle cx="60" cy="135" r="75" />
                    <circle cx="170" cy="145" r="65" />
                    <circle cx="290" cy="130" r="80" />
                    <circle cx="430" cy="148" r="60" />
                    <circle cx="570" cy="132" r="85" />
                    <circle cx="720" cy="145" r="70" />
                    <circle cx="860" cy="128" r="82" />
                    <circle cx="1010" cy="142" r="68" />
                    <circle cx="1140" cy="130" r="80" />
                </svg>
                <svg class="absolute -bottom-1 left-0 w-full h-14 text-white/75" viewBox="0 0 1200 100"
                    preserveAspectRatio="none" fill="currentColor">
                    <path
                        d="M0,45 C140,95 280,10 430,55 C580,100 720,15 880,55 C1020,90 1120,25 1200,50 L1200,100 L0,100 Z" />
                </svg>
            </div>

            <!-- Container Peta Level -->
            <div id="level-map-area" class="relative w-full flex-1 min-h-0">

                @if(empty($initialLevels))
                    <div class="absolute inset-0 z-20 flex flex-col items-center justify-center gap-3 text-center p-6">
                        <img src="{{ asset('images/mascot_think.png') }}" alt="Maskot CodePawth" class="w-24 h-24 object-contain">
                        <p class="text-base font-extrabold text-slate-800">
                            {{ $activeClass ? 'Belum ada materi atau evaluasi yang diterbitkan' : ($studentMap ? 'Belum mengikuti kelas' : 'Belum ada kelas yang dibuat') }}
                        </p>
                        <p class="text-sm text-slate-500 max-w-md">
                            {{ $studentMap ? ($activeClass ? 'Guru belum menerbitkan materi atau evaluasi di kelas ini.' : 'Masukkan kode kelas dari gurumu pada Dashboard Siswa.') : ($activeClass ? 'Buat materi dari Studio Konten, pilih kelas ini, lalu terbitkan agar Level 1 muncul.' : 'Buat kelas terlebih dahulu, kemudian terbitkan materi ke kelas tersebut.') }}
                        </p>
                        <a href="{{ !$studentMap && $activeClass ? route('guru.studio') : route($dashboardRoute) }}"
                            class="rounded-xl bg-blue-600 hover:bg-blue-700 px-5 py-2.5 text-sm font-bold text-white shadow-soft-blue">
                            {{ $studentMap ? 'Kembali ke Dashboard' : ($activeClass ? 'Buka Studio Konten' : 'Buat Kelas') }}
                        </a>
                    </div>
                @endif

                <!-- Garis Jalur SVG Dinamis -->
                <svg id="dynamic-path-svg" class="absolute inset-0 w-full h-full pointer-events-none z-0"
                    viewBox="0 0 1000 360" preserveAspectRatio="none">
                    <path id="path-base" d="" fill="none" stroke="#B8D4FE" stroke-width="10"
                        stroke-linecap="round" />
                    <path id="path-dash" d="" fill="none" stroke="#FFFFFF" stroke-width="3" stroke-dasharray="10 10"
                        stroke-linecap="round" />
                </svg>

                <!-- SPRITE MASKOT BERLARI -->
                <div id="running-mascot-wrapper"
                    class="hidden absolute z-30 pointer-events-none -translate-x-1/2 -translate-y-1/2">
                    <img id="running-mascot-img" src="{{ asset('images/mascot_run.png') }}" alt="Maskot Berlari"
                        class="w-16 h-16 sm:w-20 sm:h-20 object-contain animate-run-step drop-shadow-md transition-transform duration-200">
                </div>

                <!-- TEMPAT RENDER BULATAN LEVEL -->
                <div id="levels-container" class="relative w-full h-full z-10"></div>

                <!-- PETI HARTA KARUN (SELESAI!) DI POJOK KANAN BAWAH -->
                <div id="level-map-finish"
                    class="hidden absolute right-2 sm:right-4 bottom-0 sm:bottom-1 flex flex-col items-center z-10 pointer-events-none">
                    <div
                        class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-amber-100/85 border-2 border-amber-300 flex items-center justify-center shadow-sm">
                        <svg class="w-9 h-9 sm:w-10 sm:h-10" viewBox="0 0 64 64" fill="none">
                            <rect x="10" y="24" width="44" height="28" rx="5" fill="#2563EB"
                                stroke="#1E3A8A" stroke-width="3" />
                            <path d="M10 26C10 18 16 14 32 14C48 14 54 18 54 26H10Z" fill="#3B82F6" stroke="#1E3A8A"
                                stroke-width="3" />
                            <rect x="16" y="14" width="6" height="38" fill="#FBBF24" />
                            <rect x="42" y="14" width="6" height="38" fill="#FBBF24" />
                            <rect x="27" y="24" width="10" height="12" rx="3" fill="#FBBF24"
                                stroke="#B45309" stroke-width="2.5" />
                            <circle cx="32" cy="30" r="2" fill="#78350F" />
                        </svg>
                    </div>
                    <span
                        class="-mt-1.5 px-3 py-0.5 rounded-full bg-blue-600 text-white text-[11px] font-extrabold shadow-xs">
                        Selesai!
                    </span>
                </div>

            </div>
        </div>
    </main>

    <!-- =====================================================================
             SLIDE-OVER DRAWER DARI KANAN (DETAIL INFO LEVEL, PROGRES & NILAI)
        ====================================================================== -->
    <div id="drawer-backdrop" onclick="closeLevelDrawer()"
        class="fixed inset-0 bg-slate-900/30 backdrop-blur-[2px] z-40 hidden opacity-0 transition-opacity duration-300">
    </div>

    <aside id="level-drawer"
        class="fixed top-0 right-0 h-full w-full max-w-md bg-white shadow-2xl border-l border-slate-100 z-50 transform translate-x-full transition-transform duration-300 ease-out flex flex-col justify-between">

        <div class="p-6 overflow-y-auto space-y-5">

            <!-- Top Bar Drawer -->
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span id="drawer-level-badge"
                        class="px-3 py-1 rounded-full bg-blue-50 text-blue-600 text-xs font-extrabold tracking-wide">
                        Pilih level
                    </span>
                    <span id="drawer-status-badge"
                        class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-600 text-xs font-bold">
                        -
                    </span>
                </div>

                <button type="button" onclick="closeLevelDrawer()"
                    class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition-colors cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Header Materi + Maskot -->
            <div
                class="flex items-start gap-4 bg-gradient-to-r from-blue-50/90 to-indigo-50/60 p-4 rounded-2xl border border-blue-100">
                <img src="{{ asset('images/mascot_what.png') }}" alt="Maskot Level"
                    class="w-14 h-14 object-contain shrink-0">
                <div>
                    <span id="drawer-language-tag"
                        class="text-[11px] font-bold uppercase tracking-wider text-blue-600">Modul</span>
                    <h2 id="drawer-title" class="text-lg font-extrabold text-slate-900 mt-0.5 leading-snug">
                        Judul Level
                    </h2>
                </div>
            </div>

            <!-- Penjelasan Topik Pembahasan -->
            <div>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-2">Apa yang Dibahas di Level
                    Ini?</h3>
                <p id="drawer-description" class="text-sm text-slate-600 leading-relaxed"></p>
                <ul id="drawer-topics" class="mt-3 space-y-2 text-sm text-slate-700"></ul>
            </div>

            <!-- Kartu Statistik Nilai & Progres -->
            <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200/80 space-y-3.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Progres & Evaluasi</span>
                    <span class="text-xs font-bold text-blue-600">Nilai siswa belum terhubung</span>
                </div>

                <div class="grid grid-cols-3 gap-2.5 text-center">
                    <div class="bg-white p-2.5 rounded-xl border border-slate-100 shadow-2xs">
                        <span class="block text-[11px] text-slate-400 font-semibold">Nilai Terbaik</span>
                        <span id="drawer-score" class="block text-lg font-extrabold text-slate-900 mt-0.5">-</span>
                    </div>
                    <div class="bg-white p-2.5 rounded-xl border border-slate-100 shadow-2xs">
                        <span class="block text-[11px] text-slate-400 font-semibold">Bintang</span>
                        <x-rating-stars id="drawer-stars" :value="0" :total="3" class="mt-0.5" />
                    </div>
                    <div class="bg-white p-2.5 rounded-xl border border-slate-100 shadow-2xs">
                        <span class="block text-[11px] text-slate-400 font-semibold">Progres</span>
                        <span id="drawer-progress-text"
                            class="block text-lg font-extrabold text-blue-600 mt-0.5">0%</span>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-xs font-semibold text-slate-500 mb-1.5">
                        <span>Materi yang Diterbitkan</span>
                        <span id="drawer-cards-count">-</span>
                    </div>
                    <div class="w-full h-2.5 bg-slate-200/80 rounded-full overflow-hidden">
                        <div id="drawer-progress-bar" class="h-full bg-blue-600 rounded-full transition-all duration-300"
                            style="width: 0%;"></div>
                    </div>
                </div>

                <div class="flex items-start gap-2 bg-white p-3 rounded-xl border border-blue-100 text-xs text-slate-600">
                    <span class="text-blue-600 font-bold shrink-0">Catatan Guru:</span>
                    <span id="drawer-adaptive-note"></span>
                </div>
            </div>
        </div>

        <!-- Footer Tombol Aksi Drawer -->
        <div class="p-5 border-t border-slate-100 bg-slate-50/70">
            <a id="drawer-cta-btn" href="#"
                class="w-full inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-base py-3 px-6 rounded-2xl shadow-soft-blue transition-all">
                <span id="drawer-cta-text">Mulai Belajar</span>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                </svg>
            </a>
        </div>
    </aside>
@endsection

@push('scripts')
<script>
    // Hanya data materi Guru. Tidak membaca progres Belajar Mandiri atau localStorage siswa.
    const teacherLevels = @json($teacherLevels ?? []);
    const studentMap = @json($studentMap);
    const teacherClassName = @json($activeClass?->name ?? 'Kelas Guru');
    let levelsData = [];
    let currentMascotLevel = 1;
    let isMascotRunning = false;
    // Posisi belajar berasal dari database; posisi maskot saat pratinjau boleh berbeda.
    let studentProgressLevel = null;
    const mascotStorageKey = 'codepawth:class-mascot:' + @json(auth()->id()) + ':' + @json($activeClass?->id);
    const finishPoint = {id: -1, x: 93.5, y: 280 / 3.6};
    const mascotPoint = id => id === -1 ? finishPoint : levelsData.find(l => l.id === id);
    let drawerCloseTimer = null;

    function toggleJenjangDropdown(forceState) {
        const menu = document.getElementById('jenjang-dropdown-menu');
        const trigger = document.getElementById('jenjang-dropdown-trigger');
        const chevron = document.getElementById('jenjang-dropdown-chevron');
        if (!menu || !trigger) return;
        const open = typeof forceState === 'boolean' ? forceState : menu.classList.contains('hidden');
        menu.classList.toggle('hidden', !open);
        trigger.setAttribute('aria-expanded', String(open));
        chevron?.classList.toggle('rotate-180', open);
    }

    document.addEventListener('click', (event) => {
        const wrapper = document.getElementById('jenjang-dropdown-wrapper');
        if (wrapper && !wrapper.contains(event.target)) toggleJenjangDropdown(false);
    });

    function assignDynamicCoordinates(rawLevels) {
        const count = rawLevels.length;
        return rawLevels.map((lvl, idx) => ({
            ...lvl,
            x: count === 1 ? 29 : 12 + (idx * 65 / (count - 1)),
            y: count === 1 ? 45 : (idx % 2 === 0 ? 37 : 72),
            status: studentMap && lvl.locked ? 'locked' : (studentMap && lvl.completed ? 'done' : 'active'),
        }));
    }

    function renderDynamicPath() {
        const pathBase = document.getElementById('path-base');
        const pathDash = document.getElementById('path-dash');
        if (!pathBase || !pathDash) return;
        if (!levelsData.length) {
            pathBase.setAttribute('d', '');
            pathDash.setAttribute('d', '');
            return;
        }
        const points = levelsData.map(l => ({ x: l.x * 10, y: l.y * 3.6 }));
        let d = `M ${points[0].x} ${points[0].y}`;
        for (let i = 0; i < points.length - 1; i++) {
            const a = points[i];
            const b = points[i + 1];
            const mid = (a.x + b.x) / 2;
            d += ` C ${mid} ${a.y}, ${mid} ${b.y}, ${b.x} ${b.y}`;
        }
        const last = points[points.length - 1];
        d += ` C ${last.x + 55} ${last.y}, 940 230, 935 280`;
        pathBase.setAttribute('d', d);
        pathDash.setAttribute('d', d);
    }

    function renderLevelMap() {
        renderDynamicPath();
        const container = document.getElementById('levels-container');
        container.replaceChildren();
        const isDense = levelsData.length > 6;
        const circleSizeClass = isDense ? 'w-14 h-14 sm:w-16 sm:h-16' : 'w-16 h-16 sm:w-20 sm:h-20';
        const fontSizeClass = isDense ? 'text-lg sm:text-xl' : 'text-xl sm:text-2xl';

        levelsData.forEach((lvl) => {
            const isMascotHere = lvl.id === currentMascotLevel && !isMascotRunning;
            const node = document.createElement('button');
            node.type = 'button';
            node.style.left = `${lvl.x}%`;
            node.style.top = `${lvl.y}%`;
            node.title = `Level ${lvl.id}: ${lvl.title}${lvl.locked ? " — Terkunci" : ""}`;
            node.setAttribute('aria-label', node.title);
            node.className = 'group absolute -translate-x-1/2 -translate-y-1/2 flex flex-col items-center focus:outline-none cursor-pointer transition-transform duration-200 hover:scale-105';
            if (lvl.locked) node.classList.add('cursor-not-allowed');
            node.onclick = () => handleLevelClick(lvl.id);
            // Struktur podium, bintang & maskot sama dengan halaman Peta Level asli.
            node.innerHTML = `
                ${isMascotHere ? `
                    <div class="absolute bottom-[86%] left-1/2 -translate-x-1/2 w-max z-20 pointer-events-none animate-peek-top flex flex-col items-center">
                        <div class="flex items-center gap-0.5 -mb-1">
                            ${[1, 2, 3].map(n => `
                                <svg class="w-3.5 h-3.5 ${n <= (lvl.stars || 0) ? 'text-amber-400' : 'text-slate-300/90'}" viewBox="0 0 24 24" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.007 5.404.433c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.433 2.082-5.006z" clip-rule="evenodd"/>
                                </svg>
                            `).join('')}
                        </div>
                        <img src="{{ asset('images/mascot_peek.png') }}" alt="Maskot melihat level" style="width:95px;height:75px;" class="shrink-0 object-contain object-bottom drop-shadow-sm">
                    </div>
                ` : `
                    <div class="mb-1 flex items-center gap-0.5">
                        ${[1, 2, 3].map(n => `
                            <svg class="w-3.5 h-3.5 ${n <= (lvl.stars || 0) ? 'text-amber-400' : 'text-slate-300/90'}" viewBox="0 0 24 24" fill="currentColor">
                                <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.007 5.404.433c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.433 2.082-5.007z" clip-rule="evenodd"/>
                            </svg>
                        `).join('')}
                    </div>
                `}
                <div class="relative ${circleSizeClass} rounded-full pedestal-${lvl.status} p-1.5 flex items-center justify-center transition-all ${isMascotHere ? 'ring-4 ring-blue-300/70' : ''}">
                    <div class="w-full h-full rounded-full bg-white flex items-center justify-center shadow-inner">
                        <span class="${fontSizeClass} font-extrabold tracking-tight ${lvl.locked ? 'text-slate-400' : 'text-blue-600'}">${lvl.id}</span>
                        ${lvl.locked ? `<span class="absolute -bottom-2 -right-1 rounded-full bg-slate-500 text-white p-1.5 shadow" aria-hidden="true"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>` : ''}
                    </div>
                </div>`;
            container.appendChild(node);
        });

        // Peti "Selesai!" SELALU di ujung level TERAKHIR yang diterbitkan Guru.
        // Ini penanda ujung jalur, BUKAN bukti siswa sudah lulus.
        const finish = document.getElementById('level-map-finish');
        finish?.classList.toggle('hidden', levelsData.length === 0);
        if (studentMap && finish) {
            finish.querySelector('[data-finish-mascot]')?.remove();
            if (currentMascotLevel === -1 && !isMascotRunning && levelsData.length) {
                const img = document.createElement('img');
                img.src = "{{ asset('images/mascot_peek.png') }}";
                img.alt = 'Semua level selesai';
                img.dataset.finishMascot = 'true';
                img.className = 'w-16 h-14 object-contain absolute bottom-full left-1/2 -translate-x-1/2';
                finish.append(img);
            }
        }
        const count = levelsData.length;
        const complete = levelsData.filter(l=>l.completed).length;
        document.getElementById('total-stars').textContent = studentMap ? levelsData.reduce((sum,l)=>sum+Number(l.stars || 0),0) : count;
        document.getElementById('max-stars').textContent = studentMap ? count*3 : count;
        document.getElementById('active-level-title').textContent = count ? (studentMap && complete===count ? 'Selesai!' : `Level ${studentMap ? studentProgressLevel : currentMascotLevel}`) : 'Belum Ada Level';
        document.getElementById('progress-bar-fill').style.width = count ? `${studentMap ? Math.round(100*complete/count) : 100}%` : '0%';
        document.getElementById('progress-percent').textContent = studentMap ? `${complete}/${count} Level` : `${count} Level`;
    }

    function handleLevelClick(targetId) {
        const next = levelsData.find(l => l.id === targetId);
        const current = mascotPoint(currentMascotLevel);
        if (!next || isMascotRunning) return;
        if (studentMap && next.locked) { openLevelDrawer(targetId); return; }
        if (current && targetId !== currentMascotLevel) {
            animateMascotRun(current, next, () => {
                currentMascotLevel = targetId;
                renderLevelMap();
                openLevelDrawer(targetId);
            });
        } else openLevelDrawer(targetId);
    }

    function animateMascotRun(fromLvl, toLvl, onComplete) {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            onComplete?.();
            return;
        }
        isMascotRunning = true;
        renderLevelMap();
        const runner = document.getElementById('running-mascot-wrapper');
        const img = document.getElementById('running-mascot-img');
        img.style.scale = toLvl.x < fromLvl.x ? '-1 1' : '1 1';
        runner.style.transition = 'none';
        runner.style.left = `${fromLvl.x}%`;
        runner.style.top = `${fromLvl.y}%`;
        runner.classList.remove('hidden');
        void runner.offsetWidth;
        runner.style.transition = 'left 0.85s cubic-bezier(0.34,1.25,0.64,1), top 0.85s cubic-bezier(0.34,1.25,0.64,1)';
        runner.style.left = `${toLvl.x}%`;
        runner.style.top = `${toLvl.y}%`;
        setTimeout(() => {
            runner.classList.add('hidden');
            isMascotRunning = false;
            onComplete?.();
        }, 860);
    }

    function openLevelDrawer(levelId) {
        clearTimeout(drawerCloseTimer);
        const lvl = levelsData.find(l => l.id === levelId);
        if (!lvl) return;
        document.getElementById('drawer-level-badge').textContent = `KELAS ${teacherClassName} • LEVEL ${lvl.id}`;
        document.getElementById('drawer-language-tag').textContent = lvl.language;
        document.getElementById('drawer-title').textContent = lvl.title;
        document.getElementById('drawer-description').textContent = lvl.description;
        const badge = document.getElementById('drawer-status-badge');
        badge.textContent = lvl.kind === 'both'
        ? '● Materi + Evaluasi'
        : lvl.kind === 'evaluation'
            ? '● Evaluasi Terbit'
            : '● Materi Terbit';
        badge.className = 'px-3 py-1 rounded-full bg-blue-50 text-blue-600 text-xs font-bold';
        if (studentMap && lvl.locked) {
            badge.className = 'inline-flex items-center gap-1 px-3 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-bold';
            window.setIconText(badge, 'lock', 'Level Terkunci');
        }
        const topicsEl = document.getElementById('drawer-topics');
        topicsEl.replaceChildren();
        (lvl.topics || []).forEach((topic) => {
            const li = document.createElement('li');
            li.className = 'flex items-start gap-2.5';
            const check = document.createElement('span');
            check.className = 'w-5 h-5 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-xs font-bold shrink-0 mt-0.5';
            check.appendChild(window.createSvgIcon('check', 'h-3 w-3'));
            const txt = document.createElement('span');
            txt.textContent = topic; // Aman: materi berasal dari input Guru, bukan HTML mentah.
            li.append(check, txt);
            topicsEl.append(li);
        });
        document.getElementById('drawer-score').textContent = studentMap ? (lvl.score ?? '—') : '-';
        window.renderRatingStars(document.getElementById('drawer-stars'), lvl.stars || 0);
        document.getElementById('drawer-progress-text').textContent = studentMap ? `${lvl.progress || 0}%` : '—';
        document.getElementById('drawer-cards-count').textContent = lvl.language;
        document.getElementById('drawer-progress-bar').style.width = studentMap ? `${lvl.progress || 0}%` : '100%';
        document.getElementById('drawer-adaptive-note').textContent = studentMap
            ? (lvl.locked ? 'Selesaikan level sebelumnya dengan minimal 2 bintang untuk membuka level ini.' : lvl.completed ? `Level tuntas! ${lvl.stars} bintang berhasil dikumpulkan.` : 'Selesaikan semua materi dan lulus evaluasi untuk mendapatkan minimal 2 bintang.')
            : 'Pratinjau materi terbitan Guru.';
        const cta = document.getElementById('drawer-cta-btn');
        cta.href = lvl.url || '#';
        cta.setAttribute('aria-disabled', String(!lvl.url));
        cta.className = 'w-full inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-base py-3 px-6 rounded-2xl shadow-soft-blue transition-all';
        const ctaText = document.getElementById('drawer-cta-text');
        if (lvl.locked) {
            window.setIconText(ctaText, 'lock', 'Level terkunci');
        } else {
            ctaText.textContent = lvl.url ? (lvl.cta_label || `Lihat Level ${lvl.id}`) : 'Evaluasi belum tersedia';
        }
        cta.classList.toggle('pointer-events-none', !lvl.url);
        cta.classList.toggle('opacity-50', !lvl.url);
        cta.tabIndex = lvl.url ? 0 : -1;
        const backdrop = document.getElementById('drawer-backdrop');
        const drawer = document.getElementById('level-drawer');
        backdrop.classList.remove('hidden');
        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            drawer.classList.remove('translate-x-full');
        });
    }

    function closeLevelDrawer() {
        const backdrop = document.getElementById('drawer-backdrop');
        const drawer = document.getElementById('level-drawer');
        backdrop.classList.add('opacity-0');
        drawer.classList.add('translate-x-full');
        clearTimeout(drawerCloseTimer);
        drawerCloseTimer = setTimeout(() => {
            backdrop.classList.add('hidden');
            // Membuka level lain bukan berarti progres siswa berubah.
            if (studentMap && currentMascotLevel !== studentProgressLevel && !isMascotRunning) {
                currentMascotLevel = studentProgressLevel;
                renderLevelMap();
            }
        }, 300);
    }

    document.addEventListener('DOMContentLoaded', () => {
        levelsData = assignDynamicCoordinates(teacherLevels);
        if (!studentMap) {
            currentMascotLevel = levelsData[0]?.id ?? 1;
            renderLevelMap();
            return;
        }
        const next = levelsData.find(l => !l.locked && (l.stars || 0) < 2);
        studentProgressLevel = next?.id ?? -1;
        currentMascotLevel = studentProgressLevel;
        let previous = null;
        try {
            previous = sessionStorage.getItem(mascotStorageKey);
            // Simpan ID database, bukan nomor urut level; hanya untuk animasi.
            if (levelsData.length) sessionStorage.setItem(mascotStorageKey, String(next?.level_id ?? 'finish'));
        } catch (error) { /* Penyimpanan browser opsional. */ }
        const old = previous !== null ? levelsData.find(l => String(l.level_id) === previous) : null;
        const destination = mascotPoint(studentProgressLevel);
        // Animasi otomatis setelah kembali dari materi/evaluasi yang menuntaskan level.
        if (old?.completed && destination && old.id !== destination.id &&
            (destination.id === -1 || levelsData.indexOf(old) < levelsData.indexOf(destination))) {
            currentMascotLevel = old.id;
            animateMascotRun(old, destination, () => {
                currentMascotLevel = studentProgressLevel;
                renderLevelMap();
            });
        } else renderLevelMap();
    });
    // Tombol Back browser dapat memulihkan DOM lama; baca ulang progres dari server.
    window.addEventListener('pageshow', event => {
        if (studentMap && event.persisted) window.location.reload();
    });
</script>
@endpush
