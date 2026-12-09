<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Code Pawth — Platform Belajar Pemrograman Adaptif</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    boxShadow: {
                        'soft-blue': '0 10px 26px -6px rgba(37, 99, 235, 0.30)',
                        'card-float': '0 12px 36px -8px rgba(30, 64, 175, 0.09)',
                    }
                }
            }
        }
    </script>

    <style>
        body {
            background-color: #F8FBFF;
            color: #0F172A;
        }

        @keyframes floatSlow {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-8px);
            }
        }

        .animate-mascot {
            animation: floatSlow 4.2s ease-in-out infinite;
        }

        .hero-headline-transition {
            transition: font-size 0.55s cubic-bezier(0.22, 1, 0.36, 1), line-height 0.55s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .mascot-size-transition {
            transition: max-width 0.55s cubic-bezier(0.22, 1, 0.36, 1), max-height 0.55s cubic-bezier(0.22, 1, 0.36, 1), transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
        }

        /* Animasi Reveal Bagian Pilih Jenjangmu */
        #jenjang-section {
            transition: max-height 0.6s cubic-bezier(0.22, 1, 0.36, 1),
                opacity 0.5s cubic-bezier(0.22, 1, 0.36, 1),
                transform 0.55s cubic-bezier(0.22, 1, 0.36, 1),
                padding 0.55s cubic-bezier(0.22, 1, 0.36, 1);
        }

        #jenjang-section.jenjang-collapsed {
            max-height: 0;
            opacity: 0;
            transform: translateY(28px) scale(0.98);
            padding-top: 0 !important;
            padding-bottom: 0 !important;
            overflow: hidden;
            pointer-events: none;
        }

        #jenjang-section.jenjang-expanded {
            max-height: 360px;
            opacity: 1;
            transform: translateY(0) scale(1);
            pointer-events: auto;
        }
    </style>
</head>

<body
    class="min-h-screen lg:h-screen lg:overflow-hidden flex flex-col justify-between relative selection:bg-blue-600 selection:text-white">
    @include('panel-tentang-bantuan')
    <!-- =====================================================================
         DEKORASI BACKGROUND (SVG BLOB AWAN, SPARKLES & DOTS)
    ====================================================================== -->
    <div class="pointer-events-none fixed inset-0 overflow-hidden z-0" aria-hidden="true">

        <!-- Blob Awan Pojok Kanan Atas -->
        <svg class="absolute -top-8 -right-8 w-[340px] sm:w-[460px] lg:w-[560px] h-auto" viewBox="0 0 600 420"
            fill="none">
            <path d="M170 -20C205 68 285 98 380 112C475 126 565 172 620 275V-20H170Z" fill="#E3EEFF"
                fill-opacity="0.88" />
            <path d="M265 -20C295 48 360 68 440 82C520 96 585 138 620 215V-20H265Z" fill="#D2E4FF"
                fill-opacity="0.72" />
            <circle cx="535" cy="65" r="95" fill="#CFE1FF" fill-opacity="0.45" />
        </svg>

        <!-- Blob Awan Pojok Kiri Bawah -->
        <svg class="absolute -bottom-10 -left-10 w-[300px] sm:w-[420px] lg:w-[500px] h-auto" viewBox="0 0 540 320"
            fill="none">
            <path d="M-20 75C65 92 110 152 175 198C240 244 320 250 390 340H-20V75Z" fill="#E3EEFF" fill-opacity="0.9" />
            <path d="M-20 142C45 154 85 204 140 238C195 272 255 278 310 340H-20V142Z" fill="#CFE1FF"
                fill-opacity="0.75" />
        </svg>

        <!-- Blob & Grid Titik Pojok Kanan Bawah -->
        <svg class="absolute -bottom-6 -right-6 w-[250px] sm:w-[340px] h-auto" viewBox="0 0 360 240" fill="none">
            <path d="M380 45C290 65 250 128 190 168C130 208 70 215 20 260H380V45Z" fill="#E6F0FF" fill-opacity="0.88" />
            <g fill="#B8D4FE">
                <circle cx="220" cy="182" r="3.5" />
                <circle cx="242" cy="182" r="3.5" />
                <circle cx="264" cy="182" r="3.5" />
                <circle cx="286" cy="182" r="3.5" />
                <circle cx="308" cy="182" r="3.5" />
                <circle cx="220" cy="202" r="3.5" />
                <circle cx="242" cy="202" r="3.5" />
                <circle cx="264" cy="202" r="3.5" />
                <circle cx="286" cy="202" r="3.5" />
                <circle cx="308" cy="202" r="3.5" />
            </g>
        </svg>

        <!-- Aksen Kilau (Sparkles) -->
        <svg class="hidden md:block absolute top-[32%] left-[48%] w-5 h-5 text-blue-400/70" viewBox="0 0 24 24"
            fill="currentColor">
            <path d="M12 1L14.5 9.5L23 12L14.5 14.5L12 23L9.5 14.5L1 12L9.5 9.5L12 1Z" />
        </svg>
        <svg class="hidden md:block absolute top-[21%] right-[7%] w-5 h-5 text-blue-400/70" viewBox="0 0 24 24"
            fill="currentColor">
            <path d="M12 1L14.5 9.5L23 12L14.5 14.5L12 23L9.5 14.5L1 12L9.5 9.5L12 1Z" />
        </svg>
        <svg class="hidden sm:block absolute bottom-[27%] left-[2.5%] w-6 h-6 text-blue-400/70" viewBox="0 0 24 24"
            fill="currentColor">
            <path d="M12 1L14.5 9.5L23 12L14.5 14.5L12 23L9.5 14.5L1 12L9.5 9.5L12 1Z" />
        </svg>
    </div>

    <!-- =====================================================================
         NAVBAR
    ====================================================================== -->
    <header class="relative z-20 w-full max-w-7xl mx-auto px-5 sm:px-8 lg:px-12 pt-4 pb-2 shrink-0">
        <nav class="flex items-center justify-between">

            <!-- Brand Logo: Code Pawth -->
            <a href="{{ url('/') }}" class="flex items-center gap-2.5 group">
                <div
                    class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 group-hover:bg-blue-600 group-hover:text-white transition-colors duration-200">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="16 18 22 12 16 6"></polyline>
                        <polyline points="8 6 2 12 8 18"></polyline>
                        <line x1="14" y1="4" x2="10" y2="20"></line>
                    </svg>
                </div>
                <span class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900">
                    Code<span class="text-blue-600">Pawth</span>
                </span>
            </a>

            <!-- Menu Tengah (Desktop) -->
            <div class="hidden md:flex items-center gap-9 text-[15px] font-semibold">
                <a href="{{ url('/') }}" class="relative py-2 text-blue-600 flex items-center gap-1.5">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                        <path
                            d="M11.47 3.84a.75.75 0 011.06 0l8.69 8.69a.75.75 0 101.06-1.06l-8.689-8.69a2.25 2.25 0 00-3.182 0l-8.69 8.69a.75.75 0 001.061 1.06l8.69-8.69z" />
                        <path
                            d="M12 5.432l8.159 8.159c.03.03.06.058.091.086v6.198c0 1.035-.84 1.875-1.875 1.875H15a.75.75 0 01-.75-.75v-4.5a.75.75 0 00-.75-.75h-3a.75.75 0 00-.75.75V21a.75.75 0 01-.75.75H5.625a1.875 1.875 0 01-1.875-1.875v-6.198a2.29 2.29 0 00.091-.086L12 5.43z" />
                    </svg>
                    <span class="sr-only">Beranda</span>
                    <span class="absolute bottom-0 left-0 right-0 h-[3px] rounded-full bg-blue-600"></span>
                </a>
                <button type="button" onclick="openAdditionalDrawer('tentang')"
                    class="py-2 text-slate-600 hover:text-blue-600 transition-colors">Tentang</button>
                <button type="button" onclick="openAdditionalDrawer('bantuan')"
                    class="py-2 text-slate-600 hover:text-blue-600 transition-colors">Bantuan</button>
            </div>

            <!-- Tombol Masuk -->
            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}"
                        class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-5 py-2 rounded-full shadow-soft-blue transition-all duration-200">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M7.5 6a4.5 4.5 0 119 0 4.5 4.5 0 01-9 0zM3.751 20.105a8.25 8.25 0 0116.498 0 .75.75 0 01-.437.695A18.683 18.683 0 0112 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 01-.437-.695z"
                                clip-rule="evenodd" />
                        </svg>
                        <span>{{ Auth::user()->name }}</span>
                    </a>
                @else
                    <div class="flex items-center gap-3">
                        <a href="{{ route('login') }}"
                            class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-5 sm:px-6 py-2 sm:py-2.5 rounded-full shadow-soft-blue hover:-translate-y-0.5 transition-all duration-200">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                                <path fill-rule="evenodd"
                                    d="M7.5 6a4.5 4.5 0 119 0 4.5 4.5 0 01-9 0zM3.751 20.105a8.25 8.25 0 0116.498 0 .75.75 0 01-.437.695A18.683 18.683 0 0112 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 01-.437-.695z"
                                    clip-rule="evenodd" />
                            </svg>
                            <span>Masuk</span>
                        </a>
                        <a href="{{ route('register.role') }}"
                            class="inline-flex items-center gap-2 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-sm font-semibold px-4 py-2.5 rounded-full transition-all">
                            Daftar
                        </a>
                    </div>
                @endauth
            </div>
        </nav>
    </header>

    <!-- =====================================================================
         MAIN HERO SECTION
    ====================================================================== -->
    <main
        class="relative z-10 w-full max-w-7xl mx-auto px-5 sm:px-8 lg:px-12 py-3 lg:py-0 flex-1 min-h-0 flex flex-col justify-center">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-4 items-center">

            <!-- Kolom Kiri: Copywriting & CTA -->
            <div class="lg:col-span-6 text-left space-y-5 sm:space-y-6">

                <!-- Pill Badge -->
                <div
                    class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-blue-100/80 border border-blue-200/60 text-blue-600 text-xs sm:text-sm font-semibold">
                    <svg class="w-4 h-4 text-blue-600 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 2L14.2 9.8L22 12L14.2 14.2L12 22L9.8 14.2L2 12L9.8 9.8L12 2Z" />
                    </svg>
                    <span>Platform Belajar Pemrograman Adaptif</span>
                </div>

                <!-- Headline Utama (Awalnya lebih besar, mengecil mulus saat jenjang dibuka) -->
                <h1 id="hero-headline"
                    class="hero-headline-transition text-4xl sm:text-5xl xl:text-[58px] font-extrabold text-slate-900 leading-[1.13] tracking-tight">
                    Rintis Jejak <span class="text-blue-600">Coding</span><br>
                    dengan Langkah
                    <span class="relative inline-block">
                        Seru!
                        <svg class="hidden sm:block absolute -top-5 -right-8 w-8 h-8 text-blue-600"
                            viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="3.5"
                            stroke-linecap="round">
                            <line x1="6" y1="14" x2="14" y2="4" />
                            <line x1="13" y1="20" x2="25" y2="11" />
                            <line x1="16" y1="28" x2="29" y2="24" />
                        </svg>
                    </span>
                </h1>

                <!-- Subheadline -->
                <p id="hero-subheadline"
                    class="text-slate-600 text-base sm:text-[17px] xl:text-[18px] leading-relaxed max-w-xl font-normal transition-all duration-500">
                    Kuasai logika pemrograman secara bertahap lewat kartu pengetahuan interaktif, penyusunan <span
                        class="font-medium text-slate-700">flowchart</span>, hingga tantangan ngoding—bisa dipelajari
                    secara mandiri atau bersama guru.
                </p>

                <div class="pt-1 flex flex-wrap items-center gap-4 sm:gap-6">
                    <button type="button" onclick="openOnboardingModal()"
                        class="inline-flex items-center gap-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm sm:text-base px-7 py-3 sm:py-3.5 rounded-full shadow-soft-blue hover:-translate-y-0.5 transition-all duration-200 cursor-pointer">
                        <span>Mulai Belajar</span>
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                    </button>

                    <button type="button" id="btn-toggle-jenjang" onclick="revealJenjangSection()"
                        class="inline-flex items-center gap-2 text-slate-700 hover:text-blue-600 font-semibold text-sm sm:text-base transition-colors group cursor-pointer">
                        <span>Lihat Jenjang Belajar</span>
                        <svg id="btn-jenjang-icon"
                            class="w-4 h-4 text-blue-600 group-hover:translate-y-0.5 transition-transform duration-300"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                            stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                </div>

                <!-- Indikator Guest Progress -->
                <div id="guest-progress-banner" class="hidden">
                    <div
                        class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-white/95 border border-blue-100 shadow-2xs text-xs text-slate-600">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>Progres tersimpan di perangkat ini: <strong id="guest-current-stage"
                                class="text-blue-600">Jenjang SD</strong></span>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Maskot Dashboard PNG (Awalnya lebih besar, menyesuaikan mulus) -->
            <div class="lg:col-span-6 flex items-center justify-center lg:justify-end relative">
                <div id="mascot-glow"
                    class="absolute w-72 h-72 sm:w-96 sm:h-96 bg-blue-200/35 rounded-full blur-3xl -z-10 transition-all duration-500">
                </div>

                <img id="hero-mascot" src="{{ asset('images/mascot_dashboard.png') }}" alt="Maskot Code Pawth"
                    class="mascot-size-transition w-full max-w-[420px] sm:max-w-[500px] xl:max-w-[550px] max-h-[360px] sm:max-h-[420px] xl:max-h-[470px] object-contain animate-mascot drop-shadow-[0_16px_26px_rgba(37,99,235,0.12)]">
            </div>
        </div>
    </main>

    <!-- =====================================================================
         BOTTOM FLOATING CARD: PILIH JENJANGMU (TERSEMBUNYI SAAT AWAL)
    ====================================================================== -->
    <section id="jenjang-section"
        class="jenjang-collapsed relative z-10 w-full max-w-7xl mx-auto px-5 sm:px-8 lg:px-12 pb-5 lg:pb-6 shrink-0">
        <div
            class="bg-white/95 backdrop-blur-md rounded-2xl sm:rounded-[22px] border border-slate-100 shadow-card-float px-5 py-4 sm:px-7 sm:py-5 flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4 lg:gap-6">

            <!-- Kiri: Judul & Deskripsi -->
            <div class="flex items-center gap-3.5 lg:w-[31%] shrink-0">
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor">
                        <path
                            d="M11.644 1.59a.75.75 0 01.712 0l9.75 5.25a.75.75 0 010 1.32l-9.75 5.25a.75.75 0 01-.712 0l-9.75-5.25a.75.75 0 010-1.32l9.75-5.25z" />
                        <path
                            d="M3.265 10.602l7.668 4.129a2.25 2.25 0 002.134 0l7.668-4.13 1.37.739a.75.75 0 010 1.32l-9.75 5.25a.75.75 0 01-.71 0l-9.75-5.25a.75.75 0 010-1.32l1.37-.738z" />
                        <path
                            d="M10.933 19.231l-7.668-4.13-1.37.739a.75.75 0 000 1.32l9.75 5.25c.224.12.486.12.71 0l9.75-5.25a.75.75 0 000-1.32l-1.37-.738-7.668 4.13a2.25 2.25 0 01-2.134-.001z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900">Pilih Jenjangmu</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Sesuaikan jalur belajar adaptif dengan levelmu</p>
                </div>
            </div>

            <!-- Garis Pemisah Vertikal (Desktop) -->
            <div class="hidden lg:block w-px h-10 bg-slate-200/80"></div>

            <!-- Kanan: 3 Tombol Jenjang (SD, SMP, SMA) -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 flex-1">
                <!-- Jenjang SD -->
                <a href="{{ url('level-view?jenjang=SD') }}"
                    class="group flex items-center justify-between px-4 sm:px-5 py-3 rounded-xl bg-slate-50/80 hover:bg-blue-50/90 border border-slate-200/80 hover:border-blue-300 transition-all duration-200">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-9 h-9 rounded-lg bg-blue-100/80 text-blue-600 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center transition-colors">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                            </svg>
                        </div>
                        <div>
                            <span
                                class="block font-bold text-slate-800 group-hover:text-blue-700 text-sm sm:text-base">SD</span>
                            <span class="block text-[11px] text-slate-500">Dasar & Kartu Kode</span>
                        </div>
                    </div>
                    <svg class="w-4 h-4 text-blue-500 group-hover:translate-x-1 transition-transform"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                        stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </a>

                <!-- Jenjang SMP -->
                <a href="{{ url('level-view?jenjang=SMP') }}"
                    class="group flex items-center justify-between px-4 sm:px-5 py-3 rounded-xl bg-slate-50/80 hover:bg-blue-50/90 border border-slate-200/80 hover:border-blue-300 transition-all duration-200">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-9 h-9 rounded-lg bg-blue-100/80 text-blue-600 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center transition-colors">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                                <path
                                    d="M11.7 2.805a.75.75 0 01.6 0A60.65 60.65 0 0122.83 8.72a.75.75 0 01-.231 1.337 49.949 49.949 0 00-9.902 3.912l-.003.002-.34.18a.75.75 0 01-.707 0A50.009 50.009 0 007.5 12.174v-.224c0-.131.067-.248.172-.311a54.614 54.614 0 014.653-2.52.75.75 0 00-.65-1.352 56.129 56.129 0 00-4.78 2.589 1.858 1.858 0 00-.859 1.228 49.803 49.803 0 00-4.634-1.527.75.75 0 01-.231-1.337A60.653 60.653 0 0111.7 2.805z" />
                                <path
                                    d="M13.06 15.473a48.45 48.45 0 017.666-3.282c.134 1.414.22 2.843.255 4.285a.75.75 0 01-.46.71 47.878 47.878 0 00-8.105 4.342.75.75 0 01-.832 0 47.877 47.877 0 00-8.104-4.342.75.75 0 01-.461-.71c.035-1.442.121-2.87.255-4.286A48.44 48.44 0 016 13.18v1.27a1.5 1.5 0 00-.14 2.508c-.09.38-.222.753-.397 1.11.452.213.901.434 1.346.661a6.729 6.729 0 00.551-1.608 1.5 1.5 0 00.14-2.67v-.645a48.549 48.549 0 013.44 1.668 2.25 2.25 0 002.12 0z" />
                            </svg>
                        </div>
                        <div>
                            <span
                                class="block font-bold text-slate-800 group-hover:text-blue-700 text-sm sm:text-base">SMP</span>
                            <span class="block text-[11px] text-slate-500">Logika Flowchart</span>
                        </div>
                    </div>
                    <svg class="w-4 h-4 text-blue-500 group-hover:translate-x-1 transition-transform"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                        stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </a>

                <!-- Jenjang SMA -->
                <a href="{{ url('level-view?jenjang=SMA') }}"
                    class="group flex items-center justify-between px-4 sm:px-5 py-3 rounded-xl bg-slate-50/80 hover:bg-blue-50/90 border border-slate-200/80 hover:border-blue-300 transition-all duration-200">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-9 h-9 rounded-lg bg-blue-100/80 text-blue-600 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center transition-colors">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                                <path fill-rule="evenodd"
                                    d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.007 5.404.433c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.433 2.082-5.006z"
                                    clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div>
                            <span
                                class="block font-bold text-slate-800 group-hover:text-blue-700 text-sm sm:text-base">SMA</span>
                            <span class="block text-[11px] text-slate-500">Praktik Ngoding</span>
                        </div>
                    </div>
                    <svg class="w-4 h-4 text-blue-500 group-hover:translate-x-1 transition-transform"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                        stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </a>
            </div>
        </div>
    </section>

    <!-- =====================================================================
         VANILLA JS: MODAL & DETEKSI PROGRES GUEST (LOCALSTORAGE)
    ====================================================================== -->
    <script>
        const modal = document.getElementById('onboarding-modal');

        function openOnboardingModal() {
            if (!modal) {
                window.location.href = "{{ url('level-view') }}";
                return;
            }
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeOnboardingModal() {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeOnboardingModal();
                }
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            try {
                const banner = document.getElementById('guest-progress-banner');
                const stageLabel = document.getElementById('guest-current-stage');
                const guestStore = JSON.parse(localStorage.getItem('codepawth_guest_progress') || 'null');

                if (guestStore && typeof guestStore === 'object' && !Array.isArray(guestStore)) {
                    let latestLabel = null;
                    for (const jKey of ['SMA', 'SMP', 'SD']) {
                        const levelsObj = guestStore[jKey];
                        if (!levelsObj || typeof levelsObj !== 'object') continue;
                        const completedNums = Object.entries(levelsObj)
                            .filter(([, info]) => info?.completed || Number(info?.score ?? 0) >= 80)
                            .map(([lvlId]) => Number(lvlId))
                            .filter(n => Number.isFinite(n) && n > 0);
                        if (completedNums.length > 0) {
                            latestLabel = `Jenjang ${jKey} — ${completedNums.length} Level Selesai`;
                            break;
                        }
                    }
                    if (latestLabel && banner && stageLabel) {
                        stageLabel.textContent = latestLabel;
                        banner.classList.remove('hidden');
                        return;
                    }
                }

                const savedLevels = JSON.parse(localStorage.getItem('codepawth_sd_levels'));
                if (Array.isArray(savedLevels)) {
                    const activeLvl = savedLevels.find(l => l.status === 'active') || savedLevels[0];
                    if (activeLvl && banner && stageLabel) {
                        stageLabel.textContent = `Jenjang SD — Level ${activeLvl.id}`;
                        banner.classList.remove('hidden');
                    }
                }
            } catch (err) {
                console.warn('Gagal membaca progres lokal:', err);
            }
        });
        let isJenjangOpen = false;

        function revealJenjangSection() {
            const section = document.getElementById('jenjang-section');
            const headline = document.getElementById('hero-headline');
            const subheadline = document.getElementById('hero-subheadline');
            const mascot = document.getElementById('hero-mascot');
            const mascotGlow = document.getElementById('mascot-glow');
            const icon = document.getElementById('btn-jenjang-icon');

            if (!section) return;

            isJenjangOpen = !isJenjangOpen;

            if (isJenjangOpen) {
                // 1. Munculkan kartu Pilih Jenjangmu dengan transisi slide & fade
                section.classList.remove('jenjang-collapsed');
                section.classList.add('jenjang-expanded');

                // 2. Sesuaikan ukuran Hero & Maskot kembali ke proporsi awal agar pas 1 layar
                headline.classList.remove('text-4xl', 'xl:text-[58px]');
                headline.classList.add('text-3xl', 'xl:text-[52px]');

                subheadline.classList.remove('text-base', 'sm:text-[17px]', 'xl:text-[18px]');
                subheadline.classList.add('text-sm', 'sm:text-base', 'xl:text-[17px]');

                mascot.classList.remove('max-w-[420px]', 'sm:max-w-[500px]', 'xl:max-w-[550px]', 'max-h-[360px]',
                    'sm:max-h-[420px]', 'xl:max-h-[470px]');
                mascot.classList.add('max-w-[360px]', 'sm:max-w-[430px]', 'xl:max-w-[480px]', 'max-h-[300px]',
                    'sm:max-h-[350px]', 'xl:max-h-[400px]');

                mascotGlow.classList.remove('w-72', 'h-72', 'sm:w-96', 'sm:h-96');
                mascotGlow.classList.add('w-64', 'h-64', 'sm:w-80', 'sm:h-80');

                if (icon) icon.style.transform = 'rotate(90deg)';

                // Auto scroll lembut pada layar mobile/kecil
                setTimeout(() => {
                    if (window.innerWidth < 1024) {
                        section.scrollIntoView({
                            behavior: 'smooth',
                            block: 'nearest'
                        });
                    }
                }, 180);
            } else {
                // Sembunyikan kembali dan besarkan Hero & Maskot
                section.classList.remove('jenjang-expanded');
                section.classList.add('jenjang-collapsed');

                headline.classList.remove('text-3xl', 'xl:text-[52px]');
                headline.classList.add('text-4xl', 'xl:text-[58px]');

                subheadline.classList.remove('text-sm', 'sm:text-base', 'xl:text-[17px]');
                subheadline.classList.add('text-base', 'sm:text-[17px]', 'xl:text-[18px]');

                mascot.classList.remove('max-w-[360px]', 'sm:max-w-[430px]', 'xl:max-w-[480px]', 'max-h-[300px]',
                    'sm:max-h-[350px]', 'xl:max-h-[400px]');
                mascot.classList.add('max-w-[420px]', 'sm:max-w-[500px]', 'xl:max-w-[550px]', 'max-h-[360px]',
                    'sm:max-h-[420px]', 'xl:max-h-[470px]');

                mascotGlow.classList.remove('w-64', 'h-64', 'sm:w-80', 'sm:h-80');
                mascotGlow.classList.add('w-72', 'h-72', 'sm:w-96', 'sm:h-96');

                if (icon) icon.style.transform = 'rotate(0deg)';
            }
        }
    </script>
</body>

</html>
