@extends('layouts.app')
@section('title', 'Rekap Nilai Siswa — CodePawth')
@section('content')
    <div class="relative w-full min-h-full overflow-x-hidden">
        <!-- =====================================================================
                         DEKORASI BACKGROUND (BLOB, AWAN, PAW KUCING BESAR, & BINTANG)
                    ====================================================================== -->
        <div class="pointer-events-none select-none absolute inset-0 overflow-hidden z-0">
            <div class="absolute -top-24 -left-24 w-96 h-96 rounded-full bg-blue-200/45 blur-3xl"></div>
            <div class="absolute top-16 right-1/4 w-[28rem] h-[28rem] rounded-full bg-white/65 blur-2xl"></div>
            <div class="absolute top-1/3 -right-24 w-96 h-96 rounded-full bg-indigo-200/40 blur-3xl"></div>
            <div class="absolute -bottom-24 left-1/3 w-[32rem] h-[32rem] rounded-full bg-sky-200/45 blur-3xl"></div>

            <!-- Awan Besar Atas Kanan -->
            <svg class="absolute -top-6 right-8 w-[440px] h-44 text-white/65" viewBox="0 0 440 160" fill="currentColor">
                <circle cx="90" cy="115" r="55" />
                <circle cx="165" cy="95" r="70" />
                <circle cx="255" cy="100" r="65" />
                <circle cx="335" cy="115" r="50" />
                <rect x="40" y="110" width="340" height="50" rx="25" />
            </svg>

            <!-- Paw Kucing Besar di Background -->
            <svg class="absolute top-36 left-[46%] w-32 h-32 text-blue-300/30 -rotate-12" viewBox="0 0 64 64"
                fill="currentColor">
                <ellipse cx="16" cy="22" rx="5.5" ry="7.5" transform="rotate(-18 16 22)" />
                <ellipse cx="27" cy="15" rx="5.5" ry="8" transform="rotate(-6 27 15)" />
                <ellipse cx="39" cy="15" rx="5.5" ry="8" transform="rotate(8 39 15)" />
                <ellipse cx="49" cy="23" rx="5.5" ry="7.5" transform="rotate(20 49 23)" />
                <path
                    d="M32 27c-9.5 0-16 6.8-16 14.2 0 5.2 4.2 8.8 9.2 8.8 2.6 0 4.6-1 6.8-1s4.2 1 6.8 1c5 0 9.2-3.6 9.2-8.8C48 33.8 41.5 27 32 27z" />
            </svg>
            <svg class="hidden md:block absolute bottom-16 right-8 w-36 h-36 text-blue-300/25 rotate-12" viewBox="0 0 64 64"
                fill="currentColor">
                <ellipse cx="16" cy="22" rx="5.5" ry="7.5" transform="rotate(-18 16 22)" />
                <ellipse cx="27" cy="15" rx="5.5" ry="8" transform="rotate(-6 27 15)" />
                <ellipse cx="39" cy="15" rx="5.5" ry="8" transform="rotate(8 39 15)" />
                <ellipse cx="49" cy="23" rx="5.5" ry="7.5" transform="rotate(20 49 23)" />
                <path
                    d="M32 27c-9.5 0-16 6.8-16 14.2 0 5.2 4.2 8.8 9.2 8.8 2.6 0 4.6-1 6.8-1s4.2 1 6.8 1c5 0 9.2-3.6 9.2-8.8C48 33.8 41.5 27 32 27z" />
            </svg>

            <!-- Bintang-Bintang -->
            <svg class="absolute top-14 left-[42%] w-7 h-7 text-blue-400/55" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 1l2.6 7.4L22 11l-7.4 2.6L12 21l-2.6-7.4L2 11l7.4-2.6L12 1z" />
            </svg>
            <svg class="absolute top-24 right-[26%] w-5 h-5 text-sky-400/60" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 1l2.6 7.4L22 11l-7.4 2.6L12 21l-2.6-7.4L2 11l7.4-2.6L12 1z" />
            </svg>
            <svg class="absolute bottom-28 left-8 w-8 h-8 text-blue-400/45" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 1l2.6 7.4L22 11l-7.4 2.6L12 21l-2.6-7.4L2 11l7.4-2.6L12 1z" />
            </svg>
        </div>

        <!-- =====================================================================
                         KONTEN UTAMA REKAP NILAI
                    ====================================================================== -->
        <div class="relative z-10 w-full max-w-7xl mx-auto px-5 sm:px-8 py-6 space-y-6">

            {{-- BREADCRUMB --}}
            <nav class="flex items-center gap-2 text-xs font-bold text-slate-400">
                <a href="{{ route('guru.dashboard') }}" class="text-blue-600 hover:text-blue-700 transition-colors">
                    Dashboard Guru
                </a>
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2.5"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                </svg>
                <span class="text-slate-700">Rekap Nilai</span>
            </nav>

            {{-- HERO SECTION --}}
            <section
                class="relative overflow-hidden rounded-3xl bg-white/95 backdrop-blur-sm border border-white shadow-soft-card p-6 sm:p-8 flex flex-col md:flex-row items-center justify-between gap-6">
                <!-- Dekorasi Awan & Paw Dalam Hero -->
                <svg class="pointer-events-none select-none absolute -bottom-8 right-10 w-96 h-36 text-blue-50/90"
                    viewBox="0 0 380 140" fill="currentColor">
                    <circle cx="70" cy="95" r="48" />
                    <circle cx="145" cy="75" r="60" />
                    <circle cx="225" cy="85" r="55" />
                    <circle cx="300" cy="100" r="45" />
                    <rect x="30" y="90" width="310" height="50" />
                </svg>
                <svg class="pointer-events-none select-none absolute top-4 right-64 w-24 h-24 text-blue-100/75 -rotate-12"
                    viewBox="0 0 64 64" fill="currentColor">
                    <ellipse cx="16" cy="22" rx="5.5" ry="7.5"
                        transform="rotate(-18 16 22)" />
                    <ellipse cx="27" cy="15" rx="5.5" ry="8"
                        transform="rotate(-6 27 15)" />
                    <ellipse cx="39" cy="15" rx="5.5" ry="8" transform="rotate(8 39 15)" />
                    <ellipse cx="49" cy="23" rx="5.5" ry="7.5"
                        transform="rotate(20 49 23)" />
                    <path
                        d="M32 27c-9.5 0-16 6.8-16 14.2 0 5.2 4.2 8.8 9.2 8.8 2.6 0 4.6-1 6.8-1s4.2 1 6.8 1c5 0 9.2-3.6 9.2-8.8C48 33.8 41.5 27 32 27z" />
                </svg>

                <div class="relative z-10 max-w-2xl space-y-3">
                    <div
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 border border-blue-100 text-[11px] font-extrabold uppercase tracking-wider text-blue-600">
                        <svg class="w-3.5 h-3.5 text-blue-600" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M2.25 13.5a8.25 8.25 0 018.25-8.25.75.75 0 01.75.75v6.75H18a.75.75 0 01.75.75 8.25 8.25 0 01-16.5 0z"
                                clip-rule="evenodd" />
                            <path fill-rule="evenodd"
                                d="M12.75 3a.75.75 0 01.75-.75 8.25 8.25 0 018.25 8.25.75.75 0 01-.75.75h-7.5a.75.75 0 01-.75-.75V3z"
                                clip-rule="evenodd" />
                        </svg>
                        <span>LIHAT NILAI SISWA</span>
                    </div>

                    <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-slate-900">
                        Rekap Nilai <span class="text-blue-600">Siswa</span>
                    </h1>

                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed max-w-xl">
                        Pantau perkembangan belajar, nilai rata-rata, dan ketuntasan siswa berdasarkan kelas dan level
                        pembelajaran.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="{{ route('guru.rekap-nilai', ['class_id' => $classId, 'format' => 'csv']) }}"
                            class="inline-flex items-center gap-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold px-5 py-2.5 shadow-soft-blue transition-all cursor-pointer">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.3"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                            <span>Unduh Rekap (CSV)</span>
                        </a>

                        <a href="{{ route('guru.studio') }}"
                            class="inline-flex items-center gap-2 rounded-full bg-slate-50 hover:bg-blue-50 text-slate-700 hover:text-blue-700 border border-slate-200 hover:border-blue-200 text-xs sm:text-sm font-bold px-5 py-2.5 transition-all">
                            <svg class="w-4 h-4 text-blue-600 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                <path fill-rule="evenodd"
                                    d="M20.599 1.5c-.376 0-.743.111-1.055.32l-5.08 3.385a18.747 18.747 0 00-3.471 2.987 10.04 10.04 0 014.815 4.815 18.748 18.748 0 002.987-3.472l3.386-5.079A1.902 1.902 0 0020.599 1.5z"
                                    clip-rule="evenodd" />
                            </svg>
                            <span>Buat Evaluasi Baru</span>
                        </a>
                    </div>
                </div>

                <div class="relative z-10 shrink-0">
                    <img src="{{ asset('images/guru_grade.png') }}" alt="Maskot CodePawth membawa piala"
                        class="w-36 h-36 sm:w-44 sm:h-44 object-contain drop-shadow-sm">
                </div>
            </section>

            {{-- =====================================================================
             4 KARTU RINGKASAN STATISTIK
        ====================================================================== --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Total Level yang Dinilai -->
                <div
                    class="bg-white/95 backdrop-blur-sm rounded-3xl border border-white shadow-soft-card p-5 flex items-center gap-4">
                    <div
                        class="w-12 h-12 rounded-2xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500">Level yang Dinilai</p>
                        <p class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $summary['graded_levels'] }}</p>
                    </div>
                </div>

                <!-- Rata-rata Skor -->
                <div
                    class="bg-white/95 backdrop-blur-sm rounded-3xl border border-white shadow-soft-card p-5 flex items-center gap-4">
                    <div
                        class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600 shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500">Rata-Rata Nilai</p>
                        <p class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $summary['average'] ?? '—' }}</p>
                    </div>
                </div>

                <!-- Siswa Tuntas -->
                <div
                    class="bg-white/95 backdrop-blur-sm rounded-3xl border border-white shadow-soft-card p-5 flex items-center gap-4">
                    <div
                        class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.4"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500">Tuntas (≥ 75)</p>
                        <p class="text-2xl font-extrabold text-emerald-600 mt-0.5">{{ $summary['passed_percent'] }}%</p>
                    </div>
                </div>

                <!-- Perlu Bimbingan -->
                <div
                    class="bg-white/95 backdrop-blur-sm rounded-3xl border border-white shadow-soft-card p-5 flex items-center gap-4">
                    <div
                        class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600 shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500">Perlu Bimbingan</p>
                        <p class="text-2xl font-extrabold text-amber-600 mt-0.5">{{ $summary['guidance'] }} Siswa</p>
                    </div>
                </div>
            </div>

            <form method="GET" action="{{ route('guru.rekap-nilai') }}"
                class="bg-white/95 rounded-3xl border border-white shadow-soft-card p-4 flex flex-wrap items-center gap-3">
                <label for="class-filter" class="text-sm font-bold text-slate-700">Filter Kelas</label>
                <select id="class-filter" name="class_id"
                    class="rounded-full border border-slate-200 bg-slate-50 px-4 py-2 text-sm"
                    onchange="this.form.submit()">
                    <option value="">Semua Kelas</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected((string) $classId === (string) $class->id)>{{ $class->name }} ·
                            {{ $class->level }}</option>
                    @endforeach
                </select>
                <button type="submit" class="text-blue-600 font-bold text-sm">Terapkan</button>
            </form>
            <section class="bg-white/95 rounded-3xl border border-white p-5 sm:p-8 shadow-soft-card space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/guru_grade.png') }}" class="w-12 h-12 object-contain" alt="">
                        <div>
                            <h2 class="text-xl font-extrabold text-blue-900">Daftar Capaian Kelas</h2>
                            <p class="text-sm text-slate-500 mt-1">Lihat progres dan nilai per level. Klik Detail untuk
                                melihat daftar nilai siswa.</p>
                        </div>
                    </div>
                    <span
                        class="rounded-full bg-blue-50 border border-blue-100 px-4 py-2 text-xs font-bold text-blue-700">Menampilkan
                        {{ $rows->count() }} level</span>
                </div>
                <div class="overflow-x-auto rounded-2xl border border-slate-100">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-blue-50 text-slate-600">
                            <tr>
                                @foreach (['Level', 'Kelas', 'Evaluasi', 'Progres', 'Skor', 'Status', 'Aksi'] as $heading)
                                    <th scope="col"
                                        class="px-4 py-4 whitespace-nowrap text-xs font-extrabold uppercase tracking-wide">
                                        {{ $heading }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $r)
                                @php
                                    $statusStyle = match ($r['report_status']) {
                                        'Tuntas' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
                                        'Perlu Bimbingan' => 'bg-amber-50 text-amber-700 border-amber-100',
                                        'Menunggu koreksi',
                                        'Menunggu nilai'
                                            => 'bg-amber-50 text-amber-700 border-amber-100',
                                        'Sedang berjalan' => 'bg-blue-50 text-blue-700 border-blue-100',
                                        default => 'bg-slate-50 text-slate-600 border-slate-200',
                                    };
                                    $templateLabels = [
                                        'matching' => 'Mencocokkan Pasangan',
                                        'code_choice' => 'Quiz Pemrograman',
                                        'flowchart' => 'Flowchart + Preview Kode',
                                        'coding_blocks' => 'Coding Blocks',
                                    ];
                                @endphp
                                <tr class="border-t border-slate-100 odd:bg-white even:bg-slate-50/70 hover:bg-blue-50/40">
                                    <td class="px-4 py-5"><strong class="block text-slate-900 whitespace-nowrap">Level
                                            {{ $r['level']->position }}</strong><span
                                            class="block text-xs text-slate-500 mt-1">{{ $r['level']->title }}</span></td>
                                    <td class="px-4 py-5"><span
                                            class="inline-block rounded-full bg-slate-100 px-3 py-1.5 font-bold text-slate-700">{{ $r['class']->name }}
                                            <span class="text-blue-600 text-xs whitespace-nowrap">·
                                                {{ $r['class']->level }}</span></span></td>
                                    <td class="px-4 py-5 min-w-[155px]">
                                        @forelse($r['evaluations'] as $evaluation)
                                            <div class="mb-1"><strong
                                                    class="block text-slate-900">{{ $evaluation->title }}</strong><span
                                                    class="text-blue-600 text-xs">{{ $templateLabels[$evaluation->template] ?? $evaluation->template }}</span>
                                        </div>@empty<span class="text-slate-500">Materi saja</span>
                                        @endforelse
                                    </td>
                                    <td class="px-4 py-5 min-w-[115px]"><strong
                                            class="text-slate-700">{{ $r['submission_percent'] }}%</strong>
                                        <div class="w-24 h-1.5 bg-slate-200 rounded-full overflow-hidden mt-2"
                                            role="progressbar" aria-label="Progres siswa"
                                            aria-valuenow="{{ $r['submission_percent'] }}" aria-valuemin="0"
                                            aria-valuemax="100">
                                            <div class="h-full bg-blue-600 rounded-full"
                                                style="width:{{ $r['submission_percent'] }}%"></div>
                                        </div><span
                                            class="block text-xs text-slate-500 mt-1">{{ $r['submitted'] }}/{{ $r['students']->count() }}
                                            siswa</span>
                                    </td>
                                    <td class="px-4 py-5"><span
                                            class="inline-block rounded-full bg-blue-50 border border-blue-100 text-blue-700 px-3 py-1 font-extrabold">{{ $r['average'] ?? '—' }}</span>
                                    </td>
                                    <td class="px-4 py-5"><span
                                            class="inline-block rounded-full border px-3 py-1 text-xs font-bold whitespace-nowrap {{ $statusStyle }}">●
                                            {{ $r['report_status'] }}</span></td>
                                    <td class="px-4 py-5"><a
                                            href="{{ route('guru.rekap-nilai.level', ['class' => $r['class']->id, 'level' => $r['level']->id]) }}"
                                            class="inline-flex rounded-full bg-blue-50 border border-blue-100 px-4 py-2 text-blue-700 font-bold whitespace-nowrap hover:bg-blue-100">Detail
                                            ›</a></td>
                                </tr>
                            @empty<tr>
                                    <td colspan="7" class="p-8 text-center text-slate-500">Belum ada level terbit.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p class="text-xs text-slate-500">Progres berdasarkan pengumpulan evaluasi (atau penyelesaian materi untuk
                    level tanpa evaluasi). Skor memakai nilai terbaik yang sudah dinilai. Status rekap menggunakan ambang
                    75; kelulusan level siswa tetap mengikuti pengaturan guru.</p>
            </section>
        </div>
    </div>
@endsection
