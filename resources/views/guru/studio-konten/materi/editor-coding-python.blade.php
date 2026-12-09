@extends('layouts.app')

@section('title', 'Studio Coding Python — CodePawth')

@php
    $material = $material ?? null;
    $isEdit = $material !== null;

    $defaults = [
        'instruction' => 'Ubah alur flowchart menjadi kode Python, kemudian jalankan programmu.',
        'variable' => 'bilangan',
        'condition' => 'even',
        'threshold' => 75,
        'yes_output' => 'Genap',
        'no_output' => 'Ganjil',
        'test_input' => 8,
    ];

    $coding = array_merge(
        $defaults,
        $material?->content['coding'] ?? [],
        old('coding', [])
    );

    $classId = old(
        'learning_class_id',
        $material?->learning_class_id ?? request('class_id')
    );

    // Preferensi isi level disimpan bersama materi Coding, tanpa mengubah data flowchart.
    $savedLevelSetup = $material?->content['level_setup'] ?? [];
    $contentMode = old('content_mode', $savedLevelSetup['content_mode'] ?? 'material_only');
    $evaluationTemplate = old('evaluation_template', $savedLevelSetup['evaluation_template'] ?? 'matching');
@endphp

@section('content')

<div class="min-h-screen bg-gradient-to-br from-[#EDF5FF] via-[#F7FAFF] to-[#E5F0FF] pb-12">

    <div class="max-w-[1380px] mx-auto px-4 sm:px-7 py-6 space-y-4">

        {{-- NAVIGASI DAN TOOLBAR GURU --}}
        <div class="flex items-center justify-between gap-3 flex-wrap">

            <a href="{{ route('guru.studio') }}"
               class="text-sm font-extrabold text-blue-700 hover:underline">
                ← Studio Konten
            </a>

            <div class="flex items-center gap-2 flex-wrap">

                <span class="inline-flex items-center gap-1.5 bg-white border border-blue-100 px-3 py-2 rounded-full text-xs font-bold text-blue-700">
                    <x-icon name="teacher" class="h-4 w-4" /> Mode Guru
                </span>

            </div>
        </div>

        {{-- HEADER DENGAN MASKOT --}}
        <header class="bg-white/90 border border-white rounded-3xl shadow-sm px-5 sm:px-7 py-4 flex items-center justify-between gap-4">

            <div class="min-w-0">

                <span class="text-[11px] font-extrabold tracking-wider text-blue-600">
                    STUDIO KONTEN GURU · PRAKTIK CODING PYTHON
                </span>

                <h1 id="tc-heading"
                    class="mt-2 text-xl sm:text-2xl font-extrabold text-slate-900 break-words">
                    {{ old('title', $material?->title ?? 'Praktik Coding Python') }}
                </h1>

                <p id="tc-instruction-preview"
                   class="text-xs sm:text-sm mt-2 text-slate-600 leading-relaxed">
                    {{ $coding['instruction'] }}
                </p>

            </div>

            <img src="{{ asset('images/mascot_class.png') }}"
                 alt="Maskot CodePawth"
                 class="w-20 h-20 sm:w-28 sm:h-28 object-contain shrink-0">

        </header>

        {{-- NOTIFIKASI --}}
        @if(session('success'))
            <p class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-700 text-sm font-bold">
                {{ session('success') }}
            </p>
        @endif

        @if($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-rose-700 text-xs"
                 role="alert">

                <strong>Materi belum tersimpan:</strong>

                <ul class="list-disc pl-5 mt-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

            </div>
        @endif

        {{-- STATISTIK DAN PROGRES --}}
        <div style="display:none" class="bg-white rounded-2xl px-5 py-3 shadow-sm border border-blue-50 flex items-center gap-4 flex-wrap">

            <div class="flex items-center gap-3">

                <span class="bg-amber-50 rounded-xl p-2"><x-icon name="star-filled" class="h-5 w-5 text-amber-400" /></span>

                <div>
                    <strong class="text-slate-900 text-lg">
                        <span id="tc-score">0</span> / 100
                    </strong>

                    <p class="text-xs text-slate-500">
                        Skor Praktik Kode
                    </p>
                </div>
            </div>

            <div class="hidden sm:block h-10 w-px bg-slate-200 mx-2"></div>

            <div class="flex items-center gap-3 flex-1 min-w-[190px]">

                <span class="bg-blue-50 rounded-xl p-2"><x-icon name="keyboard" class="h-5 w-5 text-blue-600" /></span>

                <div>
                    <strong id="tc-active-label"
                            class="text-slate-900 text-sm">
                        Langkah 1: Blok Input
                    </strong>

                    <p class="text-[11px] text-slate-500">
                        Klik blok flowchart untuk memilih baris
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3 w-full md:w-[280px]">

                <div class="rounded-full h-2.5 bg-slate-100 border border-slate-200 overflow-hidden flex-1">

                    <div id="tc-progress"
                         class="h-full bg-blue-600 rounded-full"
                         style="width:25%">
                    </div>

                </div>

                <strong id="tc-step-counter"
                        class="text-xs text-slate-700">
                    1 / 4
                </strong>

            </div>

        </div>

        {{-- AREA UTAMA: FLOWCHART DAN EDITOR PYTHON --}}
        <div class="bg-white/95 border-2 border-white shadow-sm rounded-3xl p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-4">

            {{-- PANEL KIRI --}}
            <section class="lg:col-span-5 min-w-0 space-y-4">

                <div class="flex items-center justify-between gap-2">

                    <strong class="inline-flex items-center px-3 py-2 bg-blue-50 border border-blue-100 rounded-full text-xs text-blue-700">
                        <x-icon name="flowchart" class="mr-1 inline-block h-4 w-4" /> Alur Flowchart Kamu
                    </strong>

                    <span class="text-[11px] text-slate-400">
                        Susun bentuk dan sambungkan panah
                    </span>

                </div>

                {{-- TAMBAHAN MODE FLOWCHART: desain asli tetap ada --}}
                <div class="cb-controls" id="cb-flow-controls" style="display:none" hidden>
                    <button type="button" id="cb-flow-preview" class="cb-btn inline-flex items-center gap-1" aria-pressed="false"><x-icon name="eye" class="h-4 w-4" /> Flowchart Terpandu</button>
                    <button type="button" id="cb-flow-builder" class="cb-btn inline-flex items-center gap-1" aria-pressed="true"><x-icon name="puzzle" class="h-4 w-4" /> Susun Flowchart</button>
                </div>

                {{-- FLOWCHART INTERAKTIF --}}
                <div id="cb-original-flowchart" style="display:none" class="bg-[#F4F8FF] rounded-2xl border border-blue-100 p-4 flex flex-col items-center">

                    <div class="bg-white border border-blue-300 rounded-full px-8 py-1 text-xs font-extrabold">
                        Mulai
                    </div>

                    <div class="bg-blue-400 w-0.5 h-3"></div>

                    {{-- INPUT --}}
                    <button type="button"
                        data-focus="step1"
                        id="mini-node-step1"
                        class="tc-node w-full max-w-[290px] bg-white border-2 border-blue-600 rounded-xl p-3 text-left flex items-center justify-between gap-2">

                        <div>
                            <strong class="text-xs">1. Input Data</strong>

                            <p id="mini-desc-step1"
                               class="text-[11px] text-blue-600 mt-1">
                                Input bilangan
                            </p>
                        </div>

                        <span id="mini-status-step1"
                              class="w-2.5 h-2.5 rounded-full bg-slate-300 shrink-0"></span>

                    </button>

                    <div class="bg-blue-400 w-0.5 h-3"></div>

                    {{-- KONDISI --}}
                    <button type="button"
                        data-focus="decision"
                        id="mini-node-decision"
                        class="tc-node w-full max-w-[290px] bg-white border-2 border-blue-200 rounded-xl p-3 text-left flex items-center justify-between gap-2">

                        <div>
                            <strong class="text-xs">2. Kondisi (if)</strong>

                            <p id="mini-desc-decision"
                               class="text-[11px] text-blue-600 mt-1">
                                bilangan % 2 == 0?
                            </p>
                        </div>

                        <span id="mini-status-decision"
                              class="w-2.5 h-2.5 rounded-full bg-slate-300 shrink-0"></span>

                    </button>

                    {{-- CABANG YA DAN TIDAK --}}
                    <div class="grid grid-cols-2 gap-3 w-full max-w-[320px] pt-3">

                        <div class="text-center min-w-0">

                            <span class="inline-block bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-full px-3 py-0.5 text-[10px] font-extrabold mb-2">
                                Ya
                            </span>

                            <button type="button"
                                data-focus="branchYes"
                                id="mini-node-branchYes"
                                class="tc-node w-full bg-white border-2 border-blue-200 rounded-xl p-3 text-left">

                                <strong class="text-[11px]">
                                    3. Output Ya
                                </strong>

                                <p id="mini-desc-branchYes"
                                   class="text-[10px] text-blue-600 mt-1 break-words">
                                    Output: Genap
                                </p>

                                <span id="mini-status-branchYes"
                                      class="inline-block w-2 h-2 rounded-full bg-slate-300"></span>

                            </button>

                        </div>

                        <div class="text-center min-w-0">

                            <span class="inline-block bg-amber-50 border border-amber-200 text-amber-700 rounded-full px-3 py-0.5 text-[10px] font-extrabold mb-2">
                                Tidak (else)
                            </span>

                            <button type="button"
                                data-focus="branchNo"
                                id="mini-node-branchNo"
                                class="tc-node w-full bg-white border-2 border-blue-200 rounded-xl p-3 text-left">

                                <strong class="text-[11px]">
                                    4. Output Tidak
                                </strong>

                                <p id="mini-desc-branchNo"
                                   class="text-[10px] text-blue-600 mt-1 break-words">
                                    Output: Ganjil
                                </p>

                                <span id="mini-status-branchNo"
                                      class="inline-block w-2 h-2 rounded-full bg-slate-300"></span>

                            </button>

                        </div>

                    </div>

                    <div class="bg-blue-400 w-0.5 h-3 mt-2"></div>

                    <div class="bg-white border border-blue-300 rounded-full px-8 py-1 text-xs font-extrabold">
                        Selesai
                    </div>

                </div>

                {{-- AREA SUSUN FLOWCHART: hanya terlihat saat Guru memilih mode edit --}}
                <div id="cb-builder-panel" class="cb-surface">
                    <strong class="text-xs font-extrabold text-blue-700">Tambah Bentuk Flowchart</strong>
                    <div id="cb-palette" class="cb-palette mt-3" aria-label="Pilihan bentuk flowchart"></div>

                    <svg id="cb-svg" class="cb-canvas" viewBox="0 0 680 555" role="img"
                         aria-label="Kanvas flowchart yang bisa disusun dan digeser">
                        <defs>
                            <marker id="cb-arrow" viewBox="0 0 10 10" refX="9" refY="5"
                                    markerWidth="7" markerHeight="7" orient="auto-start-reverse">
                                <path d="M0 0 L10 5 L0 10 Z" fill="#60a5fa"></path>
                            </marker>
                        </defs>
                        <g id="cb-edges"></g>
                        <g id="cb-nodes"></g>
                    </svg>

                    <div class="cb-row">
                        <label for="cb-label" class="text-xs font-bold text-slate-700">Teks bentuk:</label>
                        <input type="text" id="cb-label" class="cb-input" maxlength="500"
                               placeholder="Klik bentuk untuk mengedit teks">
                        <button type="button" id="cb-delete" class="cb-btn">Hapus Bentuk</button>
                    </div>
                    <div class="cb-row">
                        <select id="cb-edge-label" class="cb-select" aria-label="Label panah">
                            <option value="">Panah biasa</option>
                            <option value="Ya">Ya</option>
                            <option value="Tidak">Tidak</option>
                            <option value="True">True</option>
                            <option value="False">False</option>
                        </select>
                        <button type="button" id="cb-link" class="cb-btn cb-primary inline-flex items-center gap-1"><x-icon name="flowchart" class="h-4 w-4" /> Hubungkan</button>
                        <button type="button" id="cb-remove-edge" class="cb-btn">Hapus Panah Keluar</button>
                    </div>
                    <p id="cb-node-hint" class="cb-help">Klik bentuk untuk melihat contoh isi yang dapat diubah menjadi Python.</p>
                    <p id="cb-notice" class="cb-help" aria-live="polite">
                        Klik bentuk untuk memilih, lalu geser untuk memindahkan. Pilih bentuk awal, klik Hubungkan, dan klik bentuk tujuan untuk membuat panah.
                    </p>
                </div>

                {{-- PETUNJUK --}}
                <div style="display:none" class="bg-blue-50 rounded-2xl border border-blue-100 p-4 space-y-2">

                    <div class="flex items-center justify-between gap-2">

                        <strong id="tc-hint-title"
                                class="text-xs text-blue-700">
                            Langkah 1 • Input
                        </strong>

                        <button id="tc-fill-sample"
                                type="button"
                                class="text-[11px] font-extrabold text-blue-600 hover:underline">
                            Isi Contoh Baris Ini
                        </button>

                    </div>

                    <p id="tc-hint"
                       class="text-xs leading-relaxed text-slate-600">
                        Masukkan data menggunakan int(input()).
                    </p>

                </div>

                {{-- TOKEN CEPAT --}}
                <div style="display:none">

                    <strong class="text-xs text-slate-500">
                        Sisipkan Cepat ke Baris Aktif:
                    </strong>

                    <div id="tc-tokens"
                         class="flex flex-wrap gap-2 mt-2"></div>

                </div>

            </section>

            {{-- PANEL KANAN --}}
            <section class="lg:col-span-7 min-w-0 flex flex-col gap-3">

                <div class="flex items-center justify-between">

                    <strong class="text-xs text-blue-700">
                        <x-icon name="laptop" class="mr-1 inline-block h-4 w-4" /> Preview Python Otomatis
                    </strong>

                    <span class="text-xs bg-blue-50 border border-blue-100 rounded-full px-3 py-1 text-blue-700 font-bold">
                        Python 3 · Dari Flowchart
                    </span>

                </div>

                {{-- TAMBAHAN MODE KODE: tampilan main.py lama dipertahankan --}}
                <div class="cb-controls" id="cb-code-controls" style="display:none" hidden>
                    <button type="button" id="cb-guided" class="cb-btn inline-flex items-center gap-1" aria-pressed="false"><x-icon name="keyboard" class="h-4 w-4" /> Editor Terpandu</button>
                    <button type="button" id="cb-example" class="cb-btn inline-flex items-center gap-1" aria-pressed="true"><x-icon name="document" class="h-4 w-4" /> Kode Python Otomatis</button>
                </div>

                {{-- MAIN.PY --}}
                <div id="cb-original-code" style="display:none" class="bg-[#0F172A] rounded-2xl border border-slate-800 overflow-hidden text-white">

                    <div class="bg-[#1E293B] px-4 py-3 flex justify-between items-center gap-2">

                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 bg-rose-400 rounded-full"></span>
                            <span class="w-2.5 h-2.5 bg-amber-400 rounded-full"></span>
                            <span class="w-2.5 h-2.5 bg-emerald-400 rounded-full"></span>
                            <strong class="ml-2 font-mono text-xs">main.py</strong>
                        </div>

                        <label class="flex items-center gap-2 text-xs text-slate-400">
                            Uji Input:

                            <input type="number"
                                   id="tc-test-run"
                                   value="{{ $coding['test_input'] }}"
                                   class="w-20 bg-slate-900 border border-slate-700 rounded-lg px-2 py-1 text-amber-300 text-center font-bold">
                        </label>

                    </div>

                    <div class="p-3 sm:p-4 space-y-3 font-mono text-xs sm:text-sm">

                        {{-- BARIS 1 --}}
                        <div data-row="step1"
                             class="tc-code-row bg-blue-500/15 border border-blue-400/50 rounded-xl p-3">

                            <div class="flex justify-between gap-2 text-[11px] text-slate-400 mb-2">
                                <span>1 &nbsp; # Blok 1: Input data dari flowchart</span>
                                <span data-badge="step1">Aktif</span>
                            </div>

                            <div class="flex items-center gap-2">

                                <span id="tc-var-prefix"
                                      class="text-sky-300 font-bold shrink-0">
                                    bilangan =
                                </span>

                                <input data-answer="step1"
                                       type="text"
                                       autocomplete="off"
                                       spellcheck="false"
                                       placeholder="ketik: int(input())"
                                       class="tc-code-input flex-1 min-w-0 bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-emerald-300 placeholder:text-slate-600 outline-none focus:border-blue-400">

                            </div>

                        </div>

                        {{-- BARIS 2 --}}
                        <div data-row="decision"
                             class="tc-code-row bg-slate-800/40 border border-transparent rounded-xl p-3">

                            <div class="flex justify-between gap-2 text-[11px] text-slate-400 mb-2">
                                <span>2 &nbsp; # Blok 2: Kondisi belah ketupat</span>
                                <span data-badge="decision">Menunggu</span>
                            </div>

                            <div class="flex items-center gap-2">

                                <span class="text-purple-400 font-bold">if</span>

                                <input data-answer="decision"
                                       type="text"
                                       autocomplete="off"
                                       spellcheck="false"
                                       placeholder="ketik: bilangan % 2 == 0"
                                       class="tc-code-input flex-1 min-w-0 bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-amber-300 placeholder:text-slate-600 outline-none focus:border-blue-400">

                                <span class="text-purple-400 font-bold">:</span>

                            </div>

                        </div>

                        {{-- BARIS 3 --}}
                        <div data-row="branchYes"
                             class="tc-code-row bg-slate-800/40 border border-transparent rounded-xl p-3">

                            <div class="flex justify-between gap-2 text-[11px] text-slate-400 mb-2">
                                <span>3 &nbsp; # Blok 3: Jalur Ya (indentasi 4 spasi)</span>
                                <span data-badge="branchYes">Menunggu</span>
                            </div>

                            <div class="flex items-center gap-2 pl-4">

                                <span class="text-slate-500">····</span>

                                <input data-answer="branchYes"
                                       type="text"
                                       autocomplete="off"
                                       spellcheck="false"
                                       placeholder='ketik: print("Genap")'
                                       class="tc-code-input flex-1 min-w-0 bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-emerald-300 placeholder:text-slate-600 outline-none focus:border-blue-400">

                            </div>

                        </div>

                        {{-- BARIS 4 --}}
                        <div data-row="branchNo"
                             class="tc-code-row bg-slate-800/40 border border-transparent rounded-xl p-3">

                            <div class="flex justify-between gap-2 text-[11px] text-slate-400 mb-2">
                                <span>4 &nbsp; # Blok 4: Jalur Tidak (else)</span>
                                <span data-badge="branchNo">Menunggu</span>
                            </div>

                            <div class="text-purple-400 font-bold mb-1">
                                else:
                            </div>

                            <div class="flex items-center gap-2 pl-4">

                                <span class="text-slate-500">····</span>

                                <input data-answer="branchNo"
                                       type="text"
                                       autocomplete="off"
                                       spellcheck="false"
                                       placeholder='ketik: print("Ganjil")'
                                       class="tc-code-input flex-1 min-w-0 bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-emerald-300 placeholder:text-slate-600 outline-none focus:border-blue-400">

                            </div>

                        </div>

                    </div>

                </div>

                {{-- EDITOR KODE BEBAS GURU: tidak menghapus editor 4 langkah asli --}}
                <div id="cb-code-panel">
                    <div class="cb-darkbar" style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap">
                        <span class="inline-flex items-center gap-2"><x-icon name="terminal-lights" class="h-3 w-11" /> main.py — Kode Python Otomatis</span>
                        <span id="cb-code-status" style="font-size:11px;color:#86efac">Memeriksa alur...</span>
                    </div>
                    <textarea id="cb-example-code" class="cb-code" form="tc-form"
                              name="coding[example_code]" spellcheck="false"
                              maxlength="30000" readonly aria-label="Preview Python otomatis dari flowchart"
                              placeholder="# Kode dihasilkan otomatis setelah kamu menyusun flowchart..."></textarea>
                    <p id="cb-code-issues" class="cb-help" role="status" aria-live="polite" style="margin:9px 0 4px">Kode mengikuti urutan panah flowchart di sebelah kiri.</p>

                    {{-- TAMBAHAN OUTPUT KONSOL: menampilkan hasil uji generator Python tanpa mengubah desain lama --}}
                    <section id="cb-run-panel" class="bg-[#0F172A] text-white border border-slate-800 rounded-2xl px-4 py-4 mt-3" aria-label="Uji hasil flowchart">
                        <div class="flex justify-between items-center gap-2 flex-wrap mb-3">
                            <strong class="text-[11px] text-slate-300 tracking-wide">›_ OUTPUT KONSOL</strong>
                            <span id="cb-run-status" class="text-[11px] text-slate-400" aria-live="polite">Siap diuji</span>
                        </div>
                        <div class="flex gap-3 items-end flex-wrap mb-3">
                            <label for="cb-run-input" class="flex-1 min-w-[175px] text-[11px] font-semibold text-slate-300">
                                Input Pengujian <span class="font-normal text-slate-400">(satu nilai per baris)</span>
                                <textarea id="cb-run-input" rows="2" spellcheck="false"
                                    class="block w-full mt-1.5 rounded-xl border border-slate-700 bg-slate-950 text-amber-300 px-3 py-2 font-mono text-sm resize-y focus:outline-none focus:border-blue-400"
                                    placeholder="Contoh: 8">{{ $coding['test_input'] }}</textarea>
                            </label>
                            <button type="button" id="cb-run-button"
                                class="rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-3 text-xs font-extrabold transition-colors">
                                <x-icon name="play" class="h-3 w-3" /> Jalankan Program
                            </button>
                        </div>
                        <pre id="cb-run-output" class="bg-[#020617] rounded-xl border border-slate-800 p-3 min-h-[75px] text-xs text-slate-300 font-mono whitespace-pre-wrap break-words overflow-x-auto" aria-live="polite">Klik Jalankan Program untuk melihat hasil.</pre>
                        <p class="text-[11px] text-slate-400 mt-2">Simulasi lokal untuk Python dasar (input, variabel, aritmetika, if/else, print). Tidak menjalankan Python bebas atau mengakses server.</p>
                    </section>
                    <details class="cb-surface" style="margin-top:10px">
                        <summary class="text-xs font-bold text-blue-700 cursor-pointer">Starter Code Siswa (opsional)</summary>
                        <textarea id="cb-starter-code" class="cb-code" form="tc-form"
                                  name="coding[starter_code]" spellcheck="false" maxlength="30000"
                                  style="min-height:130px;margin-top:10px"
                                  placeholder="# Tulis kode awal yang akan diterima siswa"></textarea>
                    </details>
                    <label class="cb-help flex items-center gap-2" style="margin-top:12px">
                        <input id="cb-show-example" type="checkbox" form="tc-form"
                               name="coding[show_example_to_students]" value="1">
                        Izinkan contoh kode ditampilkan kepada siswa
                    </label>
                    <p class="cb-help">Kode di atas dibuat dari bentuk dan panah flowchart, lalu disimpan ke database bersama diagram. Kode dapat diuji melalui simulasi lokal, bukan dieksekusi di server.</p>
                </div>

                {{-- OUTPUT KONSOL --}}
                <div style="display:none" class="bg-[#0F172A] text-white rounded-2xl border border-slate-800 px-4 py-3">

                    <div class="flex justify-between gap-2">

                        <strong class="text-[11px] text-slate-400 uppercase">
                            ›_ Output Konsol
                        </strong>

                        <span id="tc-console-status"
                              class="text-[11px] text-slate-500">
                            Siap dijalankan
                        </span>

                    </div>

                    <pre id="tc-console"
                         class="text-xs text-slate-300 whitespace-pre-wrap mt-2 min-h-[45px]">Klik "Jalankan Kode" untuk menguji program Python kamu...</pre>

                </div>

                {{-- TOMBOL EDITOR --}}
                <div style="display:none" class="flex items-center justify-between gap-2 flex-wrap">

                    <button type="button" id="tc-reset"
                            class="rounded-full bg-slate-100 border border-slate-200 px-4 py-2.5 text-xs font-bold">
                        Reset Kode
                    </button>

                    <div class="flex gap-2 flex-wrap">

                        <button type="button" id="tc-run"
                                class="rounded-full bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2.5 text-xs font-extrabold">
                            <x-icon name="play" class="h-3 w-3" /> Jalankan Kode
                        </button>

                        <button type="button" id="tc-check"
                                class="rounded-full bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 text-xs font-extrabold">
                            <x-icon name="check" class="h-4 w-4" /> Periksa & Lanjut
                        </button>

                    </div>

                </div>

            </section>

        </div>

        <p class="text-xs text-slate-500">
            Kode Python otomatis dibuat dari alur dan panah yang disusun Guru. Untuk saat ini, generator mendukung alur berurutan dan satu percabangan if-else. Program dapat diuji melalui simulasi Python dasar di konsol kanan; materi tersimpan setelah tombol Simpan Materi ditekan.
        </p>


        {{-- Pengaturan langsung di bawah builder, bukan modal. --}}
        <section id="tc-settings" class="bg-white/95 border border-white rounded-3xl shadow-sm scroll-mt-6">

    <form id="tc-form"
          method="POST"
          action="{{ $isEdit ? route('guru.materi.update', $material) : route('guru.materi.store') }}"
          class="p-5 sm:p-7 space-y-4">

        @csrf

        @if($isEdit)
            @method('PUT')
        @endif

        <input type="hidden" name="type" value="coding">
        <input type="hidden" id="cb-graph-storage" name="coding[flowchart_json]" value="">

        <div class="flex items-center justify-between gap-3">

            <div>
                <span class="text-[11px] text-blue-600 font-extrabold">
                    STUDIO KONTEN GURU
                </span>

                <h2 class="text-xl font-extrabold text-slate-900">
                    Pengaturan Tantangan
                </h2>
            </div>

            <span class="rounded-full bg-blue-50 text-blue-700 px-3 py-2 text-xs font-bold">Informasi materi</span>

        </div>

        <div class="tc-field">
            <label for="tc-title">Judul Materi</label>

            <input id="tc-title"
                   name="title"
                   type="text"
                   maxlength="255"
                   required
                   placeholder="Contoh: Kelulusan Siswa"
                   value="{{ old('title', $material?->title ?? '') }}">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

            <div class="tc-field">

                <label for="tc-level">Jenjang</label>

                <select id="tc-level" name="level" required>
                    @foreach(['SMP','SMA'] as $level)
                        <option value="{{ $level }}"
                                @selected(old('level', $material?->level ?? 'SMP') === $level)>
                            {{ $level }}
                        </option>
                    @endforeach
                </select>

            </div>

            <div class="tc-field">

                <label for="tc-class">Target Publikasi</label>

                <select id="tc-class" name="learning_class_id">
                                    @if(!$material?->learning_class_id)
                                        <option value="public" @selected(old('public_target') === 'public' || old('learning_class_id', $material?->visibility === 'public' ? 'public' : '') === 'public')>Publik — Belajar Mandiri (tanpa kelas)</option>
                                    @endif
                    <option value="">Belum memilih kelas</option>

                    @foreach($classes as $class)
                        @continue(!in_array($class->level, ['SMP', 'SMA', 'Umum'], true))
                        <option data-jenjang="{{ $class->level }}" value="{{ $class->id }}"
                                @selected((string)$classId === (string)$class->id)>
                            {{ $class->name }} ({{ $class->level }})
                        </option>
                    @endforeach
                </select>

            </div>

        </div>

        <div class="tc-field">
            <label for="tc-instruction">Instruksi untuk Siswa</label>

            <textarea id="tc-instruction"
                      name="coding[instruction]"
                      rows="3"
                      maxlength="1000"
                      required>{{ $coding['instruction'] }}</textarea>
        </div>

        {{-- Field lama tetap dikirim untuk kompatibilitas backend; Guru cukup isi flowchart. --}}
        <div style="display:none" aria-hidden="true">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

            <div class="tc-field">

                <label for="tc-variable">Nama Variabel</label>

                <input id="tc-variable"
                       name="coding[variable]"
                       value="{{ $coding['variable'] }}"
                       maxlength="40"
                       pattern="[A-Za-z_][A-Za-z0-9_]*"
                       required>

            </div>

            <div class="tc-field">

                <label for="tc-condition">Jenis Kondisi</label>

                <select id="tc-condition" name="coding[condition]">

                    @foreach([
                        'even' => 'Bilangan Genap',
                        'odd' => 'Bilangan Ganjil',
                        'gte' => '≥',
                        'gt' => '>',
                        'lte' => '≤',
                        'lt' => '<'
                    ] as $value => $label)

                        <option value="{{ $value }}"
                                @selected($coding['condition'] === $value)>
                            {{ $label }}
                        </option>

                    @endforeach

                </select>

            </div>

        </div>

        <div class="tc-field" id="tc-threshold-wrap">

            <label for="tc-threshold">
                Angka Pembanding
            </label>

            <input id="tc-threshold"
                   name="coding[threshold]"
                   type="number"
                   min="-1000000"
                   max="1000000"
                   value="{{ $coding['threshold'] }}">

        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

            <div class="tc-field">

                <label for="tc-yes">Output Jika Benar</label>

                <input id="tc-yes"
                       name="coding[yes_output]"
                       maxlength="100"
                       value="{{ $coding['yes_output'] }}"
                       required>

            </div>

            <div class="tc-field">

                <label for="tc-no">Output Jika Salah</label>

                <input id="tc-no"
                       name="coding[no_output]"
                       maxlength="100"
                       value="{{ $coding['no_output'] }}"
                       required>

            </div>

        </div>

        </div>

        <p class="text-xs text-slate-500">Instruksi, flowchart, dan contoh Python dibuat dari panel utama. Guru tidak perlu mengisi variabel atau kondisi untuk kedua kalinya.</p>


        {{-- PILIHAN MODE KONTEN LEVEL: hanya tambahan, editor Python lama tetap utuh. --}}
        <fieldset id="tc-content-mode-panel" class="rounded-2xl border border-blue-100 bg-blue-50/40 p-4 space-y-3">
            <legend class="sr-only">Mode isi level pembelajaran</legend>
            <div>
                <h3 class="text-sm font-extrabold text-blue-700"> Isi Level Pembelajaran</h3>
                <p class="text-xs text-slate-500 mt-1">Kamu sedang membuat Materi Praktik Coding. Tentukan apakah level ini juga akan berisi evaluasi.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2" role="group" aria-label="Pilihan isi level">
                <label data-tc-mode-card class="flex items-start gap-2.5 rounded-xl border border-blue-200 bg-white p-3 cursor-pointer">
                    <input type="radio" name="content_mode" value="material_only" class="mt-1 shrink-0 accent-blue-600"
                           @checked($contentMode === 'material_only')>
                    <span>
                        <strong class="block text-sm text-slate-800">Materi Saja</strong>
                        <small class="block text-xs text-slate-500 mt-1 leading-relaxed">Siswa belajar Coding, kemudian level selesai tanpa evaluasi.</small>
                    </span>
                </label>
                <label data-tc-mode-card class="flex items-start gap-2.5 rounded-xl border border-blue-200 bg-white p-3 cursor-pointer">
                    <input type="radio" name="content_mode" value="material_evaluation" class="mt-1 shrink-0 accent-blue-600"
                           @checked($contentMode === 'material_evaluation')>
                    <span>
                        <strong class="block text-sm text-slate-800">Materi + Evaluasi</strong>
                        <small class="block text-xs text-slate-500 mt-1 leading-relaxed">Pilih salah satu template evaluasi untuk melengkapi materi ini.</small>
                    </span>
                </label>
            </div>

            <div id="tc-evaluation-template-panel" class="space-y-2" hidden>
                <p class="text-xs font-extrabold text-blue-700">Pilih 1 dari 4 Template Evaluasi</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <label data-tc-eval-card class="flex gap-2 items-start rounded-xl border border-blue-100 bg-white p-3 cursor-pointer">
                        <input type="radio" name="evaluation_template" value="matching" class="mt-0.5 accent-blue-600"
                               @checked($evaluationTemplate === 'matching')>
                        <span class="text-xs font-semibold text-slate-700">Mencocokkan Pasangan</span>
                    </label>
                    <label data-tc-eval-card class="flex gap-2 items-start rounded-xl border border-blue-100 bg-white p-3 cursor-pointer">
                        <input type="radio" name="evaluation_template" value="code_choice" class="mt-0.5 accent-blue-600"
                               @checked($evaluationTemplate === 'code_choice')>
                        <span class="text-xs font-semibold text-slate-700">Quiz Pemrograman</span>
                    </label>
                    <label data-tc-eval-card class="flex gap-2 items-start rounded-xl border border-blue-100 bg-white p-3 cursor-pointer">
                        <input type="radio" name="evaluation_template" value="flowchart" class="mt-0.5 accent-blue-600"
                               @checked($evaluationTemplate === 'flowchart')>
                        <span class="text-xs font-semibold text-slate-700">Flowchart + Preview Kode</span>
                    </label>
                    <label data-tc-eval-card class="flex gap-2 items-start rounded-xl border border-blue-100 bg-white p-3 cursor-pointer">
                        <input type="radio" name="evaluation_template" value="coding_blocks" class="mt-0.5 accent-blue-600"
                               @checked($evaluationTemplate === 'coding_blocks')>
                        <span class="text-xs font-semibold text-slate-700">Coding Blocks (belum tersedia)</span>
                    </label>
                </div>
                <p class="text-xs text-amber-700 leading-relaxed">Pilih kelas tujuan. Setelah Simpan Materi, kamu langsung masuk ke editor evaluasi pada level yang sama.</p>
            </div>

            <div class="rounded-xl bg-white/80 border border-blue-100 px-3 py-2.5">
                <p class="text-[11px] font-bold text-slate-500 mb-1">URUTAN TETAP UNTUK SISWA</p>
                <p id="tc-learning-order" class="text-xs font-extrabold text-blue-700" aria-live="polite">Materi Coding → Selesai!</p>
            </div>

            @error('content_mode')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
            @error('evaluation_template')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
        </fieldset>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

            <div class="tc-field">

                <label for="tc-default-test">
                    Input Pengujian
                </label>

                <input id="tc-default-test"
                       name="coding[test_input]"
                       type="number"
                       min="-1000000"
                       max="1000000"
                       required
                       value="{{ $coding['test_input'] }}">

            </div>

            <div class="tc-field">

                <label for="tc-status">Status</label>

                <select id="tc-status" name="status">

                    <option value="draft"
                            @selected(old('status', $material?->status ?? 'published') === 'draft')>
                        Simpan Draft
                    </option>

                    <option value="published"
                            @selected(old('status', $material?->status ?? 'published') === 'published')>
                        Terbitkan
                    </option>

                </select>

            </div>

        </div>

        <p class="text-[11px] text-slate-500">
            Pilih Terbitkan agar materi muncul di Peta Level. Draft tetap tersimpan di daftar Materi Saya, tetapi tidak muncul di Peta Level. Materi baru otomatis membuat level; materi lama tetap pada level sebelumnya jika kelasnya sama.
        </p>

        @if($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                <strong>Materi belum tersimpan:</strong>
                <ul class="list-disc pl-5 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @if(session('warning'))<p role="alert" class="rounded-xl bg-amber-50 p-3 text-sm text-amber-800">{{ session('warning') }}</p>@endif
        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('success') }}
                @if($material?->status === 'published' && $material?->learning_class_id)
                    <a class="font-bold underline" href="{{ route('guru.peta-level', ['class_id' => $material->learning_class_id]) }}">Buka Peta Level kelas ini</a>
                @endif
            </div>
        @endif
        <div class="flex justify-end gap-2 pt-2">
            <a href="{{ route('guru.studio') }}" class="rounded-xl bg-slate-100 px-4 py-3 text-slate-700 text-xs font-extrabold">Kembali</a>

            <button type="submit"
                    class="rounded-xl bg-blue-600 px-5 py-3 text-white text-xs font-extrabold">
                <span id="tc-save-label" class="inline-flex items-center gap-2"><x-icon name="save" class="h-4 w-4" /> Simpan Materi</span>
            </button>
        </div>
    </form>
        </section>
    </div>
</div>

{{-- MODAL NILAI UJI --}}
<div id="tc-result"
     class="hidden fixed inset-0 z-50 bg-slate-900/50 p-4 items-center justify-center">

    <div class="bg-white border border-blue-100 rounded-3xl p-6 w-full max-w-md text-center shadow-2xl">

        <img id="tc-result-mascot"
             src="{{ asset('images/mascot_happy.png') }}"
             alt="Maskot hasil"
             class="w-24 h-24 object-contain mx-auto">

        <h2 id="tc-result-title"
            class="text-xl font-extrabold text-slate-900 mt-3">
            Hasil Pemeriksaan
        </h2>

        <p id="tc-result-desc"
           class="text-sm text-slate-600 mt-2"></p>

        <strong class="block mt-3 text-2xl text-blue-600">
            <span id="tc-result-score">0</span> / 100
        </strong>

        <div class="flex justify-center gap-2 mt-5">

            <button type="button" id="tc-result-close"
                    class="px-4 py-3 rounded-xl bg-slate-100 text-xs font-extrabold">
                Periksa Lagi
            </button>

            <button type="button" id="tc-result-settings"
                    class="px-4 py-3 rounded-xl bg-blue-600 text-white text-xs font-extrabold">
                Edit Tantangan
            </button>

        </div>

    </div>

</div>

@endsection

@push('styles')
<style>
    .tc-field label {
        display: block;
        font-size: 12px;
        font-weight: 800;
        color: #475569;
        margin-bottom: 6px;
    }

    .tc-field input,
    .tc-field select,
    .tc-field textarea {
        display: block;
        width: 100%;
        padding: 11px 13px;
        border: 1px solid #cbdff5;
        background: #f9fcff;
        border-radius: 12px;
        font-family: inherit;
        font-size: 13px;
        color: #334155;
        outline: none;
    }

    .tc-field input:focus,
    .tc-field select:focus,
    .tc-field textarea:focus {
        border-color: #60a5fa;
        box-shadow: 0 0 0 3px #dbeafe;
    }

    .tc-node {
        cursor: pointer;
        transition: border-color .15s, box-shadow .15s;
    }

    .tc-node.tc-focused {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px #dbeafe;
    }

    .tc-code-row {
        transition: background .15s, border-color .15s;
    }

    .tc-code-row.tc-focused {
        background: rgba(59, 130, 246, .13);
        border-color: #60a5fa;
    }

    .tc-code-input {
        font-family: Consolas, monospace;
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {

    const byId = id => document.getElementById(id);
    const form = byId('tc-form');
    const settings = byId('tc-settings');
    const result = byId('tc-result');

    const keys = [
        'step1',
        'decision',
        'branchYes',
        'branchNo'
    ];

    const op = {
        gte: '>=',
        gt: '>',
        lte: '<=',
        lt: '<'
    };

    let active = 'step1';
    let spec;
    let steps;

    const get = name =>
        form.elements.namedItem(`coding[${name}]`)?.value ?? '';

    const compact = value =>
        String(value).replace(/\s+/g, '');

    const printLine = value =>
        `print(${JSON.stringify(value)})`;

    const answer = key =>
        document.querySelector(`[data-answer="${key}"]`);

    // BACA PENGATURAN GURU
    function readSpec() {

        const variableRaw = get('variable').trim();

        const variable =
            /^[A-Za-z_][A-Za-z0-9_]*$/.test(variableRaw)
                ? variableRaw
                : 'bilangan';

        const condition = get('condition');
        const threshold = Number(get('threshold') || 0);
        const yes = get('yes_output');
        const no = get('no_output');

        const expression =
            condition === 'even'
                ? `${variable} % 2 == 0`
                : condition === 'odd'
                    ? `${variable} % 2 != 0`
                    : `${variable} ${op[condition] || '>='} ${threshold}`;

        return {
            variable,
            condition,
            threshold,
            yes,
            no,
            expression
        };
    }

    function printMatches(value, expected) {

        const match =
            /^print\s*\(\s*(["'])(.*?)\1\s*\)$/
                .exec(String(value).trim());

        return Boolean(match && match[2] === expected);
    }

    // SUSUN KUNCI DAN PETUNJUK
    function buildSteps(s) {

        return {
            step1: {
                label: 'Langkah 1: Blok Input',
                desc: `Input ${s.variable}`,
                hint: 'Isi variabel dengan perintah int(input()) untuk menerima bilangan.',
                sample: 'int(input())',
                tokens: ['int(input())', 'input()'],
                valid: v =>
                    /^int\s*\(\s*input\s*\(\s*\)\s*\)$/
                        .test(v.trim())
            },

            decision: {
                label: 'Langkah 2: Blok Kondisi',
                desc: `${s.expression}?`,
                hint: `Tuliskan kondisi ${s.expression} setelah if.`,
                sample: s.expression,
                tokens: [
                    s.variable,
                    s.condition === 'even'
                        ? '% 2 == 0'
                        : s.condition === 'odd'
                            ? '% 2 != 0'
                            : `${op[s.condition]} ${s.threshold}`
                ],
                valid: v =>
                    compact(v) === compact(s.expression)
            },

            branchYes: {
                label: 'Langkah 3: Cabang Ya',
                desc: `Output: ${s.yes}`,
                hint: `Jika kondisi benar, gunakan ${printLine(s.yes)}.`,
                sample: printLine(s.yes),
                tokens: ['print(', JSON.stringify(s.yes), ')'],
                valid: v => printMatches(v, s.yes)
            },

            branchNo: {
                label: 'Langkah 4: Cabang Tidak',
                desc: `Output: ${s.no}`,
                hint: `Jika kondisi salah, gunakan ${printLine(s.no)}.`,
                sample: printLine(s.no),
                tokens: ['print(', JSON.stringify(s.no), ')'],
                valid: v => printMatches(v, s.no)
            }
        };
    }

    // FOKUS LANGKAH
    function focusStep(key, shouldFocus = false) {

        active = key;

        const step = steps[key];
        const index = keys.indexOf(key) + 1;

        byId('tc-active-label').textContent = step.label;
        byId('tc-step-counter').textContent = `${index} / 4`;
        byId('tc-progress').style.width = `${index * 25}%`;
        byId('tc-hint-title').textContent = step.label;
        byId('tc-hint').textContent = step.hint;

        keys.forEach(k => {

            byId(`mini-node-${k}`)
                .classList.toggle('tc-focused', k === key);

            document.querySelector(`[data-row="${k}"]`)
                .classList.toggle('tc-focused', k === key);

            const badge = document.querySelector(
                `[data-badge="${k}"]`
            );

            badge.textContent =
                k === key
                    ? 'Sedang diketik'
                    : answer(k).value.trim()
                        ? 'Terisi'
                        : 'Menunggu';
        });

        // TOKEN CEPAT
        const tokens = byId('tc-tokens');
        tokens.replaceChildren();

        step.tokens.forEach(token => {

            const button = document.createElement('button');
            button.type = 'button';

            button.className =
                'px-3 py-1.5 bg-white hover:bg-blue-50 ' +
                'border border-blue-200 rounded-lg text-xs ' +
                'font-bold text-blue-700 font-mono';

            button.textContent = '+ ' + token;

            button.addEventListener('click', () => {

                const input = answer(active);
                const at = input.selectionStart ?? input.value.length;

                const before = input.value.slice(0, at);
                const after = input.value.slice(
                    input.selectionEnd ?? at
                );

                const space =
                    before &&
                    !before.endsWith(' ') &&
                    !before.endsWith('(') &&
                    !token.startsWith(')')
                        ? ' '
                        : '';

                input.value = before + space + token + after;
                input.focus();

                const pos = (before + space + token).length;
                input.setSelectionRange(pos, pos);

                updateScore();
            });

            tokens.appendChild(button);
        });

        if (shouldFocus) {
            answer(key).focus();
        }
    }

    // HITUNG SKOR
    function updateScore() {

        let correct = 0;

        keys.forEach(key => {

            const value = answer(key).value;
            const valid = steps[key].valid(value);

            if (valid) correct++;

            const dot = byId(`mini-status-${key}`);

            dot.className =
                'w-2.5 h-2.5 rounded-full shrink-0 ' +
                (
                    valid
                        ? 'bg-emerald-500'
                        : value.trim()
                            ? 'bg-amber-400'
                            : 'bg-slate-300'
                );
        });

        const score = correct * 25;
        byId('tc-score').textContent = score;

        return score;
    }

    // SINKRONKAN PENGATURAN DENGAN EDITOR
    function syncConfig(reset = false) {

        spec = readSpec();
        steps = buildSteps(spec);

        byId('tc-heading').textContent =
            byId('tc-title').value || 'Praktik Coding Python';

        byId('tc-instruction-preview').textContent =
            get('instruction') || 'Tuliskan instruksi untuk siswa.';

        byId('tc-var-prefix').textContent =
            `${spec.variable} =`;

        byId('tc-threshold-wrap').hidden =
            ['even', 'odd'].includes(spec.condition);

        byId('tc-test-run').value = get('test_input') || 0;

        keys.forEach(key => {

            byId(`mini-desc-${key}`).textContent =
                steps[key].desc;

            answer(key).placeholder =
                `ketik: ${steps[key].sample}`;

            if (reset) {
                answer(key).value = '';
            }
        });

        focusStep(active);
        updateScore();

        byId('tc-console').textContent =
            'Klik "Jalankan Kode" untuk menguji program Python kamu...';

        byId('tc-console-status').textContent =
            'Siap dijalankan';

        byId('tc-console').className =
            'text-xs text-slate-300 whitespace-pre-wrap mt-2 min-h-[45px]';
    }

    // EVALUASI KONDISI
    function outputFor(n) {

        switch (spec.condition) {
            case 'even':
                return n % 2 === 0 ? spec.yes : spec.no;

            case 'odd':
                return n % 2 !== 0 ? spec.yes : spec.no;

            case 'gte':
                return n >= spec.threshold ? spec.yes : spec.no;

            case 'gt':
                return n > spec.threshold ? spec.yes : spec.no;

            case 'lte':
                return n <= spec.threshold ? spec.yes : spec.no;

            case 'lt':
                return n < spec.threshold ? spec.yes : spec.no;
        }

        return '';
    }

    // JALANKAN SIMULASI
    function runCode(showModal) {

        const score = updateScore();
        const test = byId('tc-test-run');

        if (
            !test.value ||
            !Number.isInteger(Number(test.value))
        ) {
            byId('tc-console').textContent =
                'Masukkan bilangan bulat untuk input pengujian.';

            byId('tc-console-status').textContent =
                'Input tidak valid';

            return;
        }

        if (score === 100) {

            const number = Number(test.value);

            byId('tc-console').textContent =
                `>>> Input uji: ${number}\n>>> Output: ${outputFor(number)}`;

            byId('tc-console').className =
                'text-xs text-emerald-300 whitespace-pre-wrap mt-2 min-h-[45px]';

            byId('tc-console-status').textContent =
                'Sukses (simulasi)';

        } else {

            const first = keys.find(
                key => !steps[key].valid(answer(key).value)
            );

            byId('tc-console').textContent =
                `Baris ${keys.indexOf(first) + 1}: periksa sintaks.\n` +
                `Contoh: ${steps[first].sample}`;

            byId('tc-console').className =
                'text-xs text-rose-300 whitespace-pre-wrap mt-2 min-h-[45px]';

            byId('tc-console-status').textContent =
                'Syntax / Logic Check';
        }

        if (showModal) {

            byId('tc-result-score').textContent = score;

            byId('tc-result-title').textContent =
                score === 100
                    ? 'Kode Python Tepat!'
                    : 'Kode Belum Lengkap!';

            byId('tc-result-desc').textContent =
                score === 100
                    ? 'Empat blok sesuai tantangan Guru. Kamu bisa menyimpan materinya.'
                    : 'Periksa kembali baris yang belum sesuai dengan flowchart.';

            byId('tc-result-mascot').src =
                score === 100
                    ? @json(asset('images/mascot_happy.png'))
                    : @json(asset('images/mascot_angry.png'));

            result.classList.remove('hidden');
            result.classList.add('flex');
        }
    }

    function closeResult() {
        result.classList.add('hidden');
        result.classList.remove('flex');
    }

    // EVENT HASIL
    byId('tc-result-close').addEventListener(
        'click',
        closeResult
    );

    byId('tc-result-settings').addEventListener('click', () => {
        closeResult();
        settings.scrollIntoView({behavior: 'smooth', block: 'start'});
    });

    // EVENT SIMULASI
    byId('tc-run').addEventListener('click', () => {
        runCode(false);
    });

    byId('tc-check').addEventListener('click', () => {
        runCode(true);
    });

    byId('tc-reset').addEventListener('click', () => {

        keys.forEach(key => {
            answer(key).value = '';
        });

        focusStep('step1');
        updateScore();

        byId('tc-console').textContent =
            'Kode direset. Silakan tulis lagi.';
    });

    byId('tc-fill-sample').addEventListener('click', () => {

        answer(active).value = steps[active].sample;

        updateScore();
        answer(active).focus();
    });

    // KLIK BLOK FLOWCHART
    document.querySelectorAll('[data-focus]').forEach(node => {

        node.addEventListener('click', () => {
            focusStep(node.dataset.focus, true);
        });
    });

    // INPUT KODE PYTHON
    document.querySelectorAll('[data-answer]').forEach(input => {

        input.addEventListener('focus', () => {
            focusStep(input.dataset.answer);
        });

        input.addEventListener('input', updateScore);
    });

    // PERUBAHAN FORM GURU
    form.addEventListener('input', event => {

        if (
            ['title', 'coding[instruction]']
                .includes(event.target.name)
        ) {
            syncConfig(false);

        } else if (
            event.target.name?.startsWith('coding[')
        ) {
            syncConfig(true);
        }
    });

    form.addEventListener('change', event => {

        if (event.target.name?.startsWith('coding[')) {
            syncConfig(true);
        }
    });

    // Kelas wajib ketika terbit atau membuat pasangan materi + evaluasi.
    const refreshSave = () => {
        const combined = form.querySelector('[name="content_mode"]:checked')?.value === 'material_evaluation';
        byId('tc-class').required = combined || byId('tc-status').value === 'published';
        if (combined) {
            byId('tc-save-label').textContent = 'Simpan & Lanjut ke Evaluasi →';
        } else {
            window.setIconText(byId('tc-save-label'), 'save', 'Simpan Materi');
        }
    };
    byId('tc-status').addEventListener('change', refreshSave);
    form.querySelectorAll('[name="content_mode"]').forEach(r => r.addEventListener('change', refreshSave));
    byId('tc-class').addEventListener('change', () => {
        const jenjang = byId('tc-class').selectedOptions[0]?.dataset.jenjang;
        if (['SMP','SMA'].includes(jenjang)) byId('tc-level').value = jenjang;
    });
    byId('tc-default-test').addEventListener('input', () => { byId('cb-run-input').value = byId('tc-default-test').value; });
    refreshSave();

    // INISIALISASI
    syncConfig();

    @if($errors->any() || session('success') || session('warning'))
        settings.scrollIntoView({behavior: 'auto', block: 'start'});
    @endif

});
</script>
@endpush

{{-- FITUR TAMBAHAN FLOWCHART BUILDER DAN CONTOH KODE GURU; DESIGN BAWAAN TIDAK DIUBAH --}}
@push('styles')
<style>
    .cb-controls { display:flex; flex-wrap:wrap; gap:7px; margin:6px 0 12px; }
    .cb-btn { border:1px solid #bfdbfe; background:#eff6ff; color:#1d4ed8; font-size:11px;
        font-weight:800; border-radius:11px; padding:8px 11px; cursor:pointer; transition:background .15s; }
    .cb-btn:hover { background:#dbeafe; }
    .cb-btn[aria-pressed="true"], .cb-btn.cb-primary { background:#2563eb; border-color:#2563eb; color:white; }
    .cb-btn.cb-primary:hover { background:#1d4ed8; }
    .cb-surface { padding:12px; border:1px solid #bfdbfe; border-radius:16px; background:#f3f8ff; }
    .cb-palette { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:7px; }
    .cb-palette button { border:1px solid #dbeafe; background:white; color:#334155; padding:9px 3px;
        border-radius:11px; font-weight:700; font-size:10px; cursor:pointer; display:flex;
        flex-direction:column; gap:3px; align-items:center; }
    .cb-palette button:hover { border-color:#60a5fa; background:#eff6ff; }
    .cb-palette svg { max-width:100%; }
    .cb-canvas { display:block; width:100%; height:auto; border:1px dashed #bfdbfe; border-radius:13px;
        background:white; touch-action:none; margin-top:12px; }
    .cb-canvas [data-node] { cursor:grab; }
    .cb-canvas [data-node]:active { cursor:grabbing; }
    .cb-row { display:flex; gap:7px; align-items:center; flex-wrap:wrap; margin-top:10px; }
    .cb-input,.cb-select { border:1px solid #cbd5e1; background:white; color:#334155;
        border-radius:9px; padding:8px 9px; font-size:12px; min-width:0; }
    .cb-input { flex:1; }
    .cb-help { font-size:11px; color:#64748b; line-height:1.6; margin-top:8px; }
    .cb-code { display:block; width:100%; min-height:290px; resize:vertical; background:#0f172a;
        color:#bbf7d0; border:1px solid #334155; padding:15px; outline:none;
        font:13px/1.75 Consolas,monospace; border-radius:0 0 13px 13px; }
    .cb-code:focus { border-color:#60a5fa; }
    .cb-darkbar { background:#1e293b; padding:12px 15px; color:#e2e8f0;
        border-radius:13px 13px 0 0; font:700 12px Consolas,monospace; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    // layout bisa memuat script stack lebih dari sekali; jangan pasang event ganda.
    if (window.__cpTeacherFlowBuilderV2) return;
    window.__cpTeacherFlowBuilderV2 = true;

    function initBuilder() {
        const byId = id => document.getElementById(id);
        const form = byId('tc-form');
        const originalFlow = byId('cb-original-flowchart');
        const builder = byId('cb-builder-panel');
        const originalCode = byId('cb-original-code');
        const codePanel = byId('cb-code-panel');
        const storage = byId('cb-graph-storage');

        if (!form || !originalFlow || !builder || !originalCode || !codePanel || !storage) {
            console.warn('CodePawth: elemen Flowchart Builder belum ditemukan.');
            return;
        }

        const savedGraph = @json(old('coding.flowchart_json', $coding['flowchart'] ?? null));
        const savedExample = @json(old('coding.example_code', $coding['example_code'] ?? ''));
        const savedStarter = @json(old('coding.starter_code', $coding['starter_code'] ?? ''));
        const savedVisibility = @json(old('coding.show_example_to_students', $coding['show_example_to_students'] ?? false));

        const defaultGraph = {
            nodes: [
                {id:'start', type:'start', label:'Mulai', x:340, y:48},
                {id:'input', type:'input', label:'Input bilangan', x:340, y:145},
                {id:'condition', type:'decision', label:'bilangan % 2 == 0?', x:340, y:255},
                {id:'yes', type:'output', label:'Tampilkan Genap', x:165, y:375},
                {id:'no', type:'output', label:'Tampilkan Ganjil', x:515, y:375},
                {id:'end', type:'end', label:'Selesai', x:340, y:500}
            ],
            edges: [
                {source:'start',target:'input',label:''},
                {source:'input',target:'condition',label:''},
                {source:'condition',target:'yes',label:'Ya'},
                {source:'condition',target:'no',label:'Tidak'},
                {source:'yes',target:'end',label:''},
                {source:'no',target:'end',label:''}
            ]
        };
        let graph = defaultGraph;
        try {
            const parsed = typeof savedGraph === 'string' ? JSON.parse(savedGraph) : savedGraph;
            if (parsed && Array.isArray(parsed.nodes) && Array.isArray(parsed.edges)) graph = parsed;
        } catch (error) {
            console.warn('CodePawth: gagal membaca flowchart tersimpan, memakai contoh awal.', error);
        }

        const shapes = [
            ['start','Mulai'],['end','Selesai'],['process','Proses'],
            ['input','Input'],['output','Output'],['decision','Kondisi'],
            ['document','Dokumen'],['subprocess','Subproses'],['connector','Konektor']
        ];
        let selected = graph.nodes[0]?.id || null;
        let linking = null;
        let dragging = null;
        let nextId = 1;

        const svg = byId('cb-svg');
        const nodeLayer = byId('cb-nodes');
        const edgeLayer = byId('cb-edges');
        const labelInput = byId('cb-label');
        const notice = byId('cb-notice');
        const escapeXml = value => String(value).replace(/[&<>"']/g,
            ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
        const getNode = id => graph.nodes.find(node => node.id === id);
        const shapeSize = type => ({
            w: type === 'decision' ? 196 : type === 'connector' ? 62 : 164,
            h: type === 'decision' ? 84 : type === 'connector' ? 62 : 66
        });
        const saveGraph = () => { storage.value = JSON.stringify(graph); };

    // Satu sumber kebenaran: diagram (node + panah) -> contoh Python.
    // Tahap awal mendukung alur lurus + satu percabangan if/else.
    function compileFlowchart(model) {
        const problems = [];
        const addProblem = message => {
            if (!problems.includes(message)) problems.push(message);
        };
        const nodes = Array.isArray(model.nodes) ? model.nodes : [];
        const edges = Array.isArray(model.edges) ? model.edges : [];
        const byNode = new Map(nodes.map(node => [node.id, node]));
        const exits = id => edges.filter(edge => edge.source === id && byNode.has(edge.target));
        const visited = new Set();
        const lines = [];
        const ranges = {};
        const variables = new Set();
        const assign = (node, code, depth) => {
            const start = lines.join('\n').length + (lines.length ? 1 : 0);
            const entries = String(code).split('\n');
            for (const entry of entries) lines.push('    '.repeat(depth) + entry);
            ranges[node.id] = {start, end: lines.join('\n').length};
        };
        const outputString = value => JSON.stringify(String(value));

        function normalExpression(input) {
            let expression = String(input).trim()
                .replace(/^\s*(?:jika|kondisi\s*:?|if)\s+/i, '')
                .replace(/\?\s*$/, '').trim()
                .replace(/≥/g, '>=').replace(/≤/g, '<=')
                .replace(/≠/g, '!=').replace(/\bDAN\b/gi, 'and')
                .replace(/\bATAU\b/gi, 'or');
            if (!/[=!<>]=|[<>]/.test(expression) ||
                /[;\n\r`{}\[\]#\\]/.test(expression) ||
                !/^[\w\s.%+*\/()!<>=&|,'"-]+$/.test(expression)) return null;
            return expression;
        }

        function emitPlain(node, depth) {
            const label = String(node.label ?? '').trim();
            if (node.type === 'start' || node.type === 'end' || node.type === 'connector') return;
            if (node.type === 'document') {
                // Simbol dokumentasi adalah keterangan visual, bukan perintah Python.
                return;
            }
            if (node.type === 'input') {
                const raw = label.replace(/^(?:input|masukkan|baca)\s*:?\s*/i, '').trim();
                const fullCode = /^([A-Za-z_]\w*)\s*=\s*(?:(?:int|float|str)\s*\(\s*)?input\s*\(.*\)\s*\)?$/.test(raw) ? raw : null;
                if (fullCode && !/[;\n\r]/.test(fullCode)) {
                    const name = /^([A-Za-z_]\w*)/.exec(fullCode)[1];
                    variables.add(name);
                    assign(node, fullCode, depth);
                    return;
                }
                const m = /^([A-Za-z_]\w*)\s*(?::\s*(int|float|str))?$/i.exec(raw);
                if (!m || ['True','False','None','if','else','for','while','class','def'].includes(m[1])) {
                    addProblem(`Input "${label}": gunakan contoh "Input nilai" atau "Input nama: str".`);
                    assign(node, '# TODO: perbaiki bentuk Input', depth);
                    return;
                }
                const name = m[1];
                const type = (m[2] || 'int').toLowerCase();
                variables.add(name);
                assign(node, `${name} = ${type === 'str' ? 'input()' : type + '(input())'}`, depth);
                return;
            }
            if (node.type === 'output') {
                const raw = label.replace(/^(?:output|tampilkan|cetak)\s*:?\s*/i, '').trim();
                if (!raw) {
                    addProblem('Bentuk Output masih kosong.');
                    assign(node, '# TODO: isi teks Output', depth);
                } else if (/^print\s*\([^\n;]+\)$/.test(raw)) {
                    assign(node, raw, depth);
                } else if (variables.has(raw)) {
                    assign(node, `print(${raw})`, depth);
                } else if (/^(['"]).*\1$/.test(raw)) {
                    assign(node, `print(${raw})`, depth);
                } else {
                    assign(node, `print(${outputString(raw)})`, depth);
                }
                return;
            }
            if (node.type === 'process') {
                const raw = label.replace(/^(?:proses|hitung)\s*:?\s*/i, '').trim();
                if (/^[A-Za-z_]\w*\s*(?:(?<![=!<>])=(?!=)|\+=|-=|\*=|\/=|%=|\/\/=)\s*[^;\n\r]+$/.test(raw)) {
                    variables.add(/^([A-Za-z_]\w*)/.exec(raw)[1]);
                    assign(node, raw, depth);
                } else {
                    addProblem(`Proses "${label}": isi seperti "total = harga * jumlah".`);
                    assign(node, '# TODO: isi perhitungan Proses', depth);
                }
                return;
            }
            if (node.type === 'subprocess') {
                const raw = label.replace(/^(?:subproses|panggil)\s*:?\s*/i, '').trim();
                if (/^[A-Za-z_]\w*\s*\([^;\n\r]*\)$/.test(raw)) {
                    assign(node, raw, depth);
                } else {
                    addProblem(`Subproses "${label}": tulis pemanggilan fungsi seperti "hitung_total()".`);
                    assign(node, '# TODO: isi pemanggilan fungsi', depth);
                }
            }
        }

        // Cari pertemuan dua cabang; posisi gambar tidak dipakai sebagai urutan program.
        function distanceMap(origin) {
            const distance = new Map();
            const queue = [[origin, 0]];
            while (queue.length) {
                const [id, dist] = queue.shift();
                if (distance.has(id) || !byNode.has(id)) continue;
                distance.set(id, dist);
                if (dist < 100) for (const edge of exits(id)) queue.push([edge.target, dist + 1]);
            }
            return distance;
        }
        function meetingPoint(yesId, noId) {
            const first = distanceMap(yesId), second = distanceMap(noId);
            return [...first.entries()]
                .filter(([id]) => second.has(id))
                .sort((a, b) => a[1] + second.get(a[0]) - b[1] - second.get(b[0]))[0]?.[0] || null;
        }
        let branching = false;
        function walk(origin, stop = null, depth = 0, ancestry = new Set()) {
            let current = origin;
            let steps = 0;
            while (current && current !== stop && steps++ < 105) {
                if (ancestry.has(current)) {
                    addProblem('Ada panah yang berputar. Perulangan belum didukung generator ini.');
                    assign({id:current}, '# TODO: perulangan belum didukung', depth);
                    return;
                }
                ancestry = new Set([...ancestry, current]);
                const node = byNode.get(current);
                if (!node) { addProblem('Ada panah menuju bentuk yang tidak ditemukan.'); return; }
                visited.add(current);
                if (node.type === 'end') return;
                const outgoing = exits(current);
                if (node.type === 'decision') {
                    if (branching) {
                        addProblem('Versi awal mendukung satu bentuk Kondisi per alur (belum mendukung percabangan bersarang).');
                        assign(node, '# TODO: percabangan berikutnya', depth);
                        return;
                    }
                    branching = true;
                    const yes = outgoing.find(edge => /^(ya|true)$/i.test(edge.label.trim()));
                    const no = outgoing.find(edge => /^(tidak|false)$/i.test(edge.label.trim()));
                    const expression = normalExpression(node.label);
                    if (!expression) addProblem(`Kondisi "${node.label}" harus berupa perbandingan, misalnya "nilai >= 75".`);
                    if (outgoing.length !== 2 || !yes || !no || yes.target === no.target) {
                        addProblem('Bentuk Kondisi harus mempunyai dua panah berbeda berlabel Ya dan Tidak.');
                        assign(node, `if ${expression || 'False'}:\n    pass\nelse:\n    pass`, depth);
                        return;
                    }
                    const join = meetingPoint(yes.target, no.target);
                    assign(node, `if ${expression || 'False'}:`, depth);
                    const beforeYes = lines.length;
                    walk(yes.target, join, depth + 1, ancestry);
                    if (lines.length === beforeYes) assign({id:`${node.id}_yes`}, 'pass', depth + 1);
                    lines.push('    '.repeat(depth) + 'else:');
                    const beforeNo = lines.length;
                    walk(no.target, join, depth + 1, ancestry);
                    if (lines.length === beforeNo) assign({id:`${node.id}_no`}, 'pass', depth + 1);
                    current = join;
                    continue;
                }
                emitPlain(node, depth);
                if (!outgoing.length) {
                    addProblem(`Bentuk "${node.label}" tidak memiliki panah menuju Selesai.`);
                    return;
                }
                if (outgoing.length !== 1) {
                    addProblem(`Bentuk "${node.label}" punya lebih dari satu panah. Gunakan Kondisi untuk percabangan.`);
                    return;
                }
                current = outgoing[0].target;
            }
            if (steps >= 105) addProblem('Flowchart terlalu panjang untuk dibuat menjadi kode otomatis.');
        }
        const starts = nodes.filter(node => node.type === 'start');
        if (starts.length !== 1) addProblem('Flowchart memerlukan tepat satu bentuk Mulai.');
        if (starts[0]) walk(starts[0].id);
        if (!nodes.some(node => node.type === 'end')) addProblem('Tambahkan bentuk Selesai.');
        for (const node of nodes) if (!visited.has(node.id)) {
            // Cabang yang bertemu pada Selesai tetap akan dilewati.
            addProblem(`Bentuk "${node.label}" belum terhubung dari Mulai.`);
        }
        const text = lines.join('\n').trimEnd();
        const code = (text || '# Susun flowchart terlebih dahulu') + '\n';
        return {code, problems, ranges};
    }

        // Sinkron otomatis setiap kali ada perubahan diagram.
        const codeField = byId('cb-example-code');
        const codeStatus = byId('cb-code-status');
        const issueField = byId('cb-code-issues');
        const nodeHint = byId('cb-node-hint');
        let currentProblems = [];
        let codeRanges = {};
        let lastGeneratedCode = null;
        function regenerateCode() {
            const result = compileFlowchart(graph);
            if (lastGeneratedCode !== null && result.code !== lastGeneratedCode) {
                const resultArea = byId('cb-run-output');
                const statusArea = byId('cb-run-status');
                if (resultArea && statusArea) {
                    statusArea.textContent = 'Kode berubah · jalankan ulang';
                    statusArea.style.color = '#fcd34d';
                    resultArea.textContent = 'Flowchart telah diubah. Klik Jalankan Program untuk melihat output terbaru.';
                    resultArea.classList.remove('text-rose-300', 'text-emerald-300');
                    resultArea.classList.add('text-slate-300');
                }
            }
            lastGeneratedCode = result.code;
            codeField.value = result.code;
            currentProblems = result.problems;
            codeRanges = result.ranges;
            const valid = currentProblems.length === 0;
            window.setIconText(
                codeStatus,
                valid ? 'check' : 'warning',
                valid ? 'Alur siap disimpan' : `${currentProblems.length} hal perlu diperiksa`,
                'h-3 w-3 shrink-0'
            );
            codeStatus.style.color = valid ? '#86efac' : '#fcd34d';
            issueField.textContent = valid
                ? 'Kode dibuat otomatis mengikuti bentuk dan panah. Klik bentuk untuk melihat barisnya.'
                : currentProblems.slice(0, 4).map((issue, index) => `${index+1}. ${issue}`).join('  •  ');
            issueField.style.color = valid ? '#475569' : '#b45309';
        }
    // Simulasi aman untuk subset Python yang dihasilkan oleh Flowchart Builder.
    // Tanpa eval(), Function(), server Python, atau eksekusi shell.
    function simulatePythonSubset(source, rawInput) {
        if (source.length > 30000) throw new Error('Kode terlalu panjang untuk simulasi.');
        const supplied = String(rawInput).replace(/\r/g, '').split('\n');
        const variables = Object.create(null);
        const messages = [];
        let inputAt = 0;
        let instructions = 0;
        const maxInstructions = 250;
        const pyString = value => value === true ? 'True' : value === false ? 'False' : value === null ? 'None' : String(value);
        const getInput = () => {
            if (inputAt >= supplied.length || (supplied.length === 1 && !supplied[0].length)) {
                throw new Error('Program meminta input tambahan. Masukkan satu nilai per baris.');
            }
            return supplied[inputAt++];
        };
        function evaluate(expression) {
            const tokens = [];
            let pos = 0;
            const src = String(expression);
            while (pos < src.length) {
                if (/\s/.test(src[pos])) { pos++; continue; }
                const rest = src.slice(pos);
                const number = /^(?:\d+(?:\.\d*)?|\.\d+)/.exec(rest);
                if (number) {
                    tokens.push({t:'number', v:Number(number[0])});
                    pos += number[0].length; continue;
                }
                const ident = /^[A-Za-z_]\w*/.exec(rest);
                if (ident) {
                    tokens.push({t:'id', v:ident[0]});
                    pos += ident[0].length; continue;
                }
                if (rest[0] === '"' || rest[0] === "'") {
                    const quote = rest[0];
                    let at = 1, out = '', closed = false;
                    while (at < rest.length) {
                        const ch = rest[at++];
                        if (ch === quote) { closed = true; break; }
                        if (ch === '\\') {
                            if (at >= rest.length) throw new Error('Teks memiliki escape tidak lengkap.');
                            const escaped = rest[at++];
                            out += ({n:'\n', t:'\t', r:'\r', '\\':'\\', '"':'"', "'":"'"})[escaped] ?? escaped;
                        } else out += ch;
                    }
                    if (!closed) throw new Error('Tanda kutip pada ekspresi belum ditutup.');
                    tokens.push({t:'string', v:out});
                    pos += at; continue;
                }
                const op = ['**','//','>=','<=','==','!=','+','-','*','/','%','(',')',',','>','<'].find(x=>rest.startsWith(x));
                if (!op) throw new Error('Operator atau karakter belum didukung: ' + rest.slice(0, 12));
                tokens.push({t:'op',v:op});
                pos += op.length;
            }
            let at = 0;
            const see = () => tokens[at]?.v;
            const take = value => see() === value ? (at++, true) : false;
            const required = value => { if (!take(value)) throw new Error('Diharapkan tanda ' + value + ' dalam ekspresi.'); };
            function primary() {
                const token = tokens[at++];
                if (!token) throw new Error('Ekspresi Python tidak lengkap.');
                if (token.t === 'number' || token.t === 'string') return token.v;
                if (token.v === '(') {
                    const inner = orExpr(); required(')'); return inner;
                }
                if (token.t !== 'id') throw new Error('Ekspresi belum didukung pada ' + token.v);
                if (token.v === 'True') return true;
                if (token.v === 'False') return false;
                if (token.v === 'None') return null;
                if (take('(')) {
                    const args = [];
                    if (!take(')')) {
                        do { args.push(orExpr()); } while (take(','));
                        required(')');
                    }
                    if (token.v === 'input') {
                        if (args.length > 1) throw new Error('input() hanya menerima satu prompt.');
                        return getInput();
                    }
                    if (token.v === 'int') {
                        if (args.length !== 1 || !/^[+-]?\d+$/.test(pyString(args[0]).trim())) throw new Error('int() membutuhkan bilangan bulat yang valid.');
                        return Number(args[0]);
                    }
                    if (token.v === 'float') {
                        if (args.length !== 1 || !String(args[0]).trim() || !Number.isFinite(Number(args[0]))) throw new Error('float() membutuhkan angka yang valid.');
                        return Number(args[0]);
                    }
                    if (token.v === 'str') {
                        if (args.length !== 1) throw new Error('str() membutuhkan satu nilai.');
                        return pyString(args[0]);
                    }
                    if (token.v === 'abs' && args.length === 1 && typeof args[0] === 'number') return Math.abs(args[0]);
                    if (token.v === 'round' && args.length === 1 && typeof args[0] === 'number') return Math.round(args[0]);
                    throw new Error('Fungsi ' + token.v + '() belum didukung simulasi.');
                }
                if (!Object.hasOwn(variables, token.v)) throw new Error('Variabel ' + token.v + ' belum diberi nilai.');
                return variables[token.v];
            }
            function unary() {
                if (take('+')) return Number(unary());
                if (take('-')) return -Number(unary());
                return primary();
            }
            function power() {
                let left=unary();
                if (take('**')) left = Number(left) ** Number(power());
                return left;
            }
            function term() {
                let left=power();
                while (['*','/','//','%'].includes(see())) {
                    const op=tokens[at++].v, right=power();
                    if (typeof left !== 'number' || typeof right !== 'number') throw new Error('Operasi aritmetika membutuhkan angka.');
                    if (['/','//','%'].includes(op) && right === 0) throw new Error('Tidak bisa dibagi nol.');
                    left=op==='*'?left*right:op==='/'?left/right:op==='//'?Math.floor(left/right):((left%right)+right)%right;
                }
                return left;
            }
            function addition() {
                let left=term();
                while (['+','-'].includes(see())) {
                    const op=tokens[at++].v, right=term();
                    if (op==='+' && typeof left==='string' && typeof right==='string') left+=right;
                    else if (typeof left==='number' && typeof right==='number') left=op==='+'?left+right:left-right;
                    else throw new Error('Operator + atau - memerlukan dua angka atau dua teks.');
                }
                return left;
            }
            function comparison() {
                let left=addition();
                while (['==','!=','>','<','>=','<='].includes(see())) {
                    const op=tokens[at++].v, right=addition();
                    if (op==='==') left=left===right;
                    if (op==='!=') left=left!==right;
                    if (op==='>') left=left>right;
                    if (op==='<') left=left<right;
                    if (op==='>=') left=left>=right;
                    if (op==='<=') left=left<=right;
                }
                return left;
            }
            function notExpr() { return take('not') ? !notExpr() : comparison(); }
            function andExpr() { let v=notExpr(); while (take('and')) { const rhs=notExpr(); v=Boolean(v)&&Boolean(rhs); } return v; }
            function orExpr() { let v=andExpr(); while (take('or')) { const rhs=andExpr(); v=Boolean(v)||Boolean(rhs); } return v; }
            const result=orExpr();
            if (at !== tokens.length) throw new Error('Ekspresi belum didukung dekat: ' + tokens[at].v);
            if (typeof result==='number' && !Number.isFinite(result)) throw new Error('Hasil perhitungan bukan angka terhingga.');
            return result;
        }
        const program = source.split(/\r?\n/).map((raw, index) => ({
            indent: /^ */.exec(raw)[0].length,
            text: raw.trim(), line: index+1
        })).filter(line => line.text && !line.text.startsWith('#'));
        if (program.some(row => /^(?:for|while|def|class|try|with|async)\b/.test(row.text))) {
            throw new Error('Perulangan, fungsi buatan, dan blok lanjutan belum didukung simulasi lokal.');
        }
        if (program.some(row => row.indent % 4 !== 0)) throw new Error('Indentasi Python harus kelipatan empat spasi.');
        let index=0;
        function parseBlock(indent) {
            const block=[];
            while (index<program.length) {
                const line=program[index];
                if (line.indent < indent) break;
                if (line.indent !== indent) throw new Error('Indentasi tidak sesuai pada baris '+line.line+'.');
                if (line.text.startsWith('else:')) break;
                if (/^if\s+.+:$/.test(line.text)) {
                    const condition=line.text.slice(3,-1);
                    index++;
                    const yes=parseBlock(indent+4);
                    let no=[];
                    if (program[index]?.indent===indent && program[index]?.text==='else:') {
                        index++;
                        no=parseBlock(indent+4);
                    }
                    if (!yes.length) throw new Error('Blok if belum memiliki isi pada baris '+line.line+'.');
                    block.push({kind:'if', condition, yes, no});
                } else {
                    block.push({kind:'stmt', text:line.text, line:line.line});
                    index++;
                }
            }
            return block;
        }
        const ast=parseBlock(0);
        if (index<program.length) throw new Error('Struktur else/indentasi tidak valid dekat baris '+program[index].line+'.');
        function execute(block) {
            for (const item of block) {
                if (++instructions>maxInstructions) throw new Error('Batas langkah simulasi tercapai.');
                if (item.kind==='if') {
                    execute(evaluate(item.condition) ? item.yes : item.no);
                    continue;
                }
                const line=item.text;
                if (line==='pass') continue;
                const print = /^print\s*\((.*)\)$/.exec(line);
                if (print) {
                    messages.push(print[1].trim() ? pyString(evaluate(print[1])) : '');
                    if (messages.join('\n').length > 12000) throw new Error('Output terlalu panjang.');
                    continue;
                }
                const assign=/^([A-Za-z_]\w*)\s*(\+=|-=|\*=|\/=|\/\/=|%=|=(?!=))\s*(.+)$/.exec(line);
                if (assign) {
                    const [,name,operator,rhs]=assign;
                    const value=evaluate(rhs);
                    if (operator==='=') { variables[name]=value; continue; }
                    if (!Object.hasOwn(variables,name)) throw new Error('Variabel '+name+' belum diberi nilai.');
                    const left=variables[name];
                    if (typeof left!=='number' || typeof value!=='number') throw new Error('Operator '+operator+' membutuhkan nilai angka.');
                    if (['/=','//=','%='].includes(operator) && value===0) throw new Error('Tidak bisa dibagi nol.');
                    variables[name]=operator==='+='?left+value:operator==='-='?left-value:operator==='*='?left*value:operator==='/='?left/value:operator==='//='?Math.floor(left/value):((left%value)+value)%value;
                    continue;
                }
                throw new Error('Perintah pada baris '+item.line+' belum didukung oleh simulasi: '+line.slice(0,55));
            }
        }
        execute(ast);
        return {output:messages.join('\n'), usedInputs:inputAt};
    }

        const exampleHints = {
            start: 'Mulai: tidak membuat baris Python.',
            end: 'Selesai: tidak membuat baris Python.',
            input: 'Contoh: "Input nilai" → nilai = int(input()). Untuk teks: "Input nama: str".',
            process: 'Contoh: "total = harga * jumlah" → perhitungan Python.',
            decision: 'Contoh: "nilai >= 75?" → if nilai >= 75:. Hubungkan panah Ya dan Tidak.',
            output: 'Contoh: "Tampilkan Lulus" → print("Lulus"). Jika nilai variabel, tulis "Tampilkan nilai".',
            document: 'Dokumen: hanya simbol visual, tidak menghasilkan baris Python.',
            subprocess: 'Contoh: "hitung_total()" → memanggil fungsi yang sudah dibuat.',
            connector: 'Konektor: menyambungkan bagian diagram, tidak membuat kode.'
        };
        function highlightGeneratedCode() {
            const range = codeRanges[selected];
            if (!range) return;
            codeField.setSelectionRange(range.start, range.end);
            const textBefore = codeField.value.slice(0, range.start);
            const lineNumber = textBefore.split('\n').length;
            codeField.scrollTop = Math.max(0, (lineNumber - 2) * 22);
        }


        function shapeSvg(type, isSelected = false) {
            const {w,h} = shapeSize(type), x=-w/2, y=-h/2;
            const attrs = `fill="white" stroke="${isSelected ? '#2563eb' : '#93c5fd'}" stroke-width="${isSelected ? 4 : 2.5}"`;
            if (type === 'start' || type === 'end')
                return `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="33" ${attrs}/>`;
            if (type === 'decision')
                return `<polygon points="0,${y} ${w/2},0 0,${h/2} ${-w/2},0" ${attrs}/>`;
            if (type === 'input' || type === 'output')
                return `<polygon points="${x+20},${y} ${-x},${y} ${-x-20},${-y} ${x},${-y}" ${attrs}/>`;
            if (type === 'connector')
                return `<circle r="31" ${attrs}/>`;
            if (type === 'document')
                return `<path d="M${x},${y}H${-x}V${h/2-8} Q40 ${h/2-26} 0 ${h/2-8} T${x} ${h/2-8}Z" ${attrs}/>`;
            if (type === 'subprocess')
                return `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="5" ${attrs}/><path d="M${x+15} ${y}V${-y} M${-x-15} ${y}V${-y}" stroke="#93c5fd" stroke-width="2"/>`;
            return `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="5" ${attrs}/>`;
        }
        function labelSvg(label) {
            const words = String(label).match(/.{1,23}(?:\s|$)|.{1,23}/g) || [''];
            const lines = words.slice(0,3).map(s => s.trim());
            const startY = -((lines.length-1)*9);
            return `<text text-anchor="middle" fill="#1e293b" font-size="15" font-weight="700" y="${startY}">` +
                lines.map((line,i) => `<tspan x="0" dy="${i ? 18 : 0}">${escapeXml(line)}</tspan>`).join('') + '</text>';
        }
        function renderGraph() {
            edgeLayer.innerHTML = graph.edges.map(edge => {
                const source=getNode(edge.source), target=getNode(edge.target);
                if (!source || !target) return '';
                const dx=target.x-source.x, dy=target.y-source.y, len=Math.hypot(dx,dy)||1;
                const sx=source.x+dx/len*38, sy=source.y+dy/len*38;
                const tx=target.x-dx/len*48, ty=target.y-dy/len*39;
                const midx=(sx+tx)/2, midy=(sy+ty)/2;
                return `<path d="M${sx} ${sy}L${tx} ${ty}" fill="none" stroke="#60a5fa" stroke-width="3" marker-end="url(#cb-arrow)"/>` +
                    `<text x="${midx}" y="${midy-8}" font-size="15" text-anchor="middle" fill="#2563eb" font-weight="700">${escapeXml(edge.label || '')}</text>`;
            }).join('');
            nodeLayer.innerHTML = graph.nodes.map(node => `<g data-node="${escapeXml(node.id)}" transform="translate(${node.x},${node.y})">` +
                shapeSvg(node.type, selected===node.id) + labelSvg(node.label) + '</g>').join('');
            const current=getNode(selected);
            if (labelInput.value !== (current?.label || '')) labelInput.value=current?.label || '';
            labelInput.disabled = !current;
            saveGraph();
            regenerateCode();
            nodeHint.textContent = current
                ? (exampleHints[current.type] || 'Pilih bentuk untuk mengedit.')
                : 'Klik bentuk untuk mengedit isi dan menghasilkan kode.';
            highlightGeneratedCode();
        }
        byId('cb-palette').innerHTML=shapes.map(([type,name]) =>
            `<button type="button" data-add="${type}" aria-label="Tambah simbol ${name}">`+
            `<svg viewBox="-110 -55 220 110" width="58" height="32" aria-hidden="true">${shapeSvg(type)}</svg><span>＋ ${name}</span></button>`
        ).join('');
        byId('cb-palette').addEventListener('click', event => {
            const button=event.target.closest('button[data-add]');
            if (!button) return;
            if (graph.nodes.length >= 100) { notice.textContent='Batas maksimal 100 bentuk dalam satu flowchart.'; return; }
            const type=button.dataset.add;
            const name=shapes.find(s => s[0] === type)?.[1] || 'Proses';
            let id;
            do { id=`node_${nextId++}`; } while (getNode(id));
            graph.nodes.push({id,type,label:name,x:340+Math.round(Math.random()*60-30),y:275+Math.round(Math.random()*60-30)});
            selected=id;renderGraph();labelInput.focus();labelInput.select();
        });

        function chooseNode(id) {
            if (linking) {
                if (linking !== id && !graph.edges.some(e => e.source===linking && e.target===id)) {
                    if (graph.edges.length < 200) graph.edges.push({source:linking,target:id,label:byId('cb-edge-label').value});
                    notice.textContent='Panah berhasil disambungkan.';
                } else notice.textContent='Panah itu sudah ada atau tidak boleh menyambung ke bentuk yang sama.';
                linking=null;
            }
            selected=id;renderGraph();
        }
        function clientPoint(event) {
            const bounds=svg.getBoundingClientRect();
            return {x:(event.clientX-bounds.left)/bounds.width*680,
                y:(event.clientY-bounds.top)/bounds.height*555};
        }
        svg.addEventListener('pointerdown', event => {
            const group=event.target.closest('[data-node]');
            if (!group) return;
            const id=group.dataset.node;
            if (linking) { chooseNode(id); return; }
            chooseNode(id);
            const node=getNode(id), point=clientPoint(event);
            if (!node) return;
            dragging={id,dx:point.x-node.x,dy:point.y-node.y};
            svg.setPointerCapture(event.pointerId);
        });
        svg.addEventListener('pointermove', event => {
            if (!dragging) return;
            const node=getNode(dragging.id);
            if (!node) return;
            const p=clientPoint(event);
            node.x=Math.max(52,Math.min(628,Math.round(p.x-dragging.dx)));
            node.y=Math.max(45,Math.min(511,Math.round(p.y-dragging.dy)));
            renderGraph();
        });
        svg.addEventListener('pointerup', () => { dragging=null; });
        svg.addEventListener('pointercancel', () => { dragging=null; });
        labelInput.addEventListener('input', () => {
            const node=getNode(selected);
            if (!node) return;
            node.label=labelInput.value;renderGraph();
        });
        byId('cb-delete').addEventListener('click', () => {
            graph.nodes=graph.nodes.filter(node => node.id!==selected);
            graph.edges=graph.edges.filter(edge => edge.source!==selected && edge.target!==selected);
            selected=graph.nodes[0]?.id || null;renderGraph();
            notice.textContent='Bentuk terpilih sudah dihapus beserta panah yang terhubung.';
        });
        byId('cb-link').addEventListener('click', () => {
            if (!selected) return;
            linking=selected;
            notice.textContent='Klik bentuk tujuan pada diagram untuk menyambungkan panah.';
        });
        byId('cb-remove-edge').addEventListener('click', () => {
            if (!selected) return;
            graph.edges=graph.edges.filter(edge => edge.source!==selected);
            renderGraph();
            notice.textContent='Semua panah yang keluar dari bentuk terpilih telah dihapus.';
        });
        function switchFlow(editing) {
            originalFlow.style.display=editing ? 'none' : '';
            builder.style.display=editing ? '' : 'none';
            byId('cb-flow-preview').setAttribute('aria-pressed',String(!editing));
            byId('cb-flow-builder').setAttribute('aria-pressed',String(editing));
        }
        byId('cb-flow-preview').addEventListener('click', () => switchFlow(false));
        byId('cb-flow-builder').addEventListener('click', () => switchFlow(true));

        // Mode kode bebas: tak mengubah fungsi validasi kode 4 langkah yang sudah ada.
        const example=byId('cb-example-code'), starter=byId('cb-starter-code'), visibility=byId('cb-show-example');
        // Contoh kode sekarang selalu dibuat dari flowchart, bukan diisi dua kali.
        example.readOnly = true;
        starter.value = savedStarter || '';
        visibility.checked = savedVisibility === true || savedVisibility === 1 || savedVisibility === '1';
        function switchCode(free) {
            originalCode.style.display=free ? 'none' : '';
            codePanel.style.display=free ? '' : 'none';
            byId('cb-guided').setAttribute('aria-pressed',String(!free));
            byId('cb-example').setAttribute('aria-pressed',String(free));
        }
        byId('cb-guided').addEventListener('click', () => switchCode(false));
        byId('cb-example').addEventListener('click', () => switchCode(true));

        switchFlow(true);
        switchCode(true);
        const runButton=byId('cb-run-button');
        const runInput=byId('cb-run-input');
        const runOutput=byId('cb-run-output');
        const runStatus=byId('cb-run-status');
        runButton.addEventListener('click', () => {
            runOutput.className='bg-[#020617] rounded-xl border border-slate-800 p-3 min-h-[75px] text-xs text-slate-300 font-mono whitespace-pre-wrap break-words overflow-x-auto';
            if (currentProblems.length) {
                runStatus.textContent='Alur belum siap';
                runStatus.style.color='#fcd34d';
                runOutput.textContent='Perbaiki flowchart terlebih dahulu:\n' +
                    currentProblems.map((problem,i)=>`${i+1}. ${problem}`).join('\n');
                return;
            }
            try {
                const outcome=simulatePythonSubset(codeField.value,runInput.value);
                runOutput.textContent='>>> Input: '+(runInput.value||'(kosong)')+'\n'+
                    (outcome.output || '(Program selesai tanpa output)')+'\n\nSimulasi selesai';
                runOutput.classList.remove('text-slate-300');
                runOutput.classList.add('text-emerald-300');
                window.setIconText(runStatus, 'check', 'Simulasi berhasil', 'h-3 w-3 shrink-0');
                runStatus.style.color='#86efac';
            } catch (error) {
                window.setIconText(runStatus, 'warning', 'Tidak dapat disimulasikan', 'h-3 w-3 shrink-0');
                runStatus.style.color='#fda4af';
                runOutput.classList.remove('text-slate-300');
                runOutput.classList.add('text-rose-300');
                runOutput.textContent=(error?.message||'Terjadi kesalahan saat simulasi.')+
                    '\n\nPeriksa input atau gunakan perintah Python dasar yang didukung.';
            }
        });
        // Hanya tandai hasil lama saat kode berubah (memilih bentuk tidak menghapus hasil konsol).
        renderGraph(); // sejak awal memuat flowchart dan menghasilkan contoh Python.
        form.addEventListener('submit', event => {
            saveGraph();
            regenerateCode();
            if (byId('tc-status')?.value === 'published' && currentProblems.length) {
                event.preventDefault();
                byId('cb-code-issues').scrollIntoView({behavior:'smooth', block:'center'});
                alert('Perbaiki alur flowchart sebelum diterbitkan. Kamu masih bisa menyimpan sebagai Draft.');
            }
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initBuilder, {once:true});
    } else {
        initBuilder();
    }
})();
</script>
@endpush

{{-- TAMBAHAN KHUSUS PENEMPATAN LEVEL --}}
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const panel = document.querySelector('[data-teacher-level-picker]');
    if (!panel) return;
    const mode = panel.querySelector('[data-level-mode]');
    const list = panel.querySelector('[data-level-existing-select]');
    const newFields = panel.querySelector('[data-level-new]');
    const existingFields = panel.querySelector('[data-level-existing]');
    const empty = panel.querySelector('[data-level-empty]');
    const help = panel.querySelector('[data-level-help]');
    const targetClass = document.getElementById(panel.dataset.classSelectId || 'learning_class_id');
    const publish = document.getElementById(panel.dataset.statusSelectId || 'status');
    if (!mode || !list || !targetClass) return;

    function refresh() {
        const chosen = targetClass.value;
        let available = 0;
        Array.from(list.options).forEach(option => {
            if (!option.value) return;
            const matches = !!chosen && option.dataset.classId === chosen;
            option.hidden = !matches;
            option.disabled = !matches;
            if (matches) available++;
        });
        if (list.value && list.selectedOptions[0]?.disabled) list.value = '';
        if (!chosen && mode.value !== 'unassigned') mode.value = 'unassigned';
        if (chosen && mode.value === 'unassigned' && publish?.value === 'published') mode.value = 'new';
        const isNew = mode.value === 'new';
        const isExisting = mode.value === 'existing';
        newFields.hidden = !isNew;
        existingFields.hidden = !isExisting;
        newFields.querySelector('input').disabled = !isNew;
        list.disabled = !isExisting;
        list.required = isExisting && !!chosen;
        empty.classList.toggle('hidden', available > 0);
        if (help) help.textContent = !chosen
            ? 'Pilih kelas tujuan untuk membuat atau memilih level. Materi tanpa kelas hanya dapat disimpan sebagai Draft.'
            : (isExisting ? 'Materi ini akan bergabung dengan konten lain pada level yang kamu pilih.'
                          : (isNew ? 'Nomor level baru mengikuti urutan level kelas ini secara otomatis.'
                                   : 'Draft belum ditempatkan pada level.'));
    }
    targetClass.addEventListener('change', () => {
        if (targetClass.value && mode.value === 'unassigned') mode.value = 'new';
        refresh();
    });
    mode.addEventListener('change', refresh);
    publish?.addEventListener('change', refresh);
    refresh();
});
</script>
@endpush


{{-- Pengaturan isi level: tidak menyentuh builder flowchart dan generator Python. --}}
@push('scripts')
<script>
(function () {
    function initLevelContents() {
        const panel = document.getElementById('tc-content-mode-panel');
        const choices = document.getElementById('tc-evaluation-template-panel');
        const order = document.getElementById('tc-learning-order');
        if (!panel || !choices || !order || panel.dataset.initialized === '1') return;
        panel.dataset.initialized = '1';

        const modeRadios = [...panel.querySelectorAll('input[name="content_mode"]')];
        const evalRadios = [...panel.querySelectorAll('input[name="evaluation_template"]')];
        const refresh = () => {
            const withEvaluation = modeRadios.find(r => r.checked)?.value === 'material_evaluation';
            choices.hidden = !withEvaluation;
            // Kolom evaluasi tidak dikirim ketika mode Materi Saja dipilih.
            evalRadios.forEach(r => { r.disabled = !withEvaluation || r.value === 'coding_blocks'; });
            if (withEvaluation && !evalRadios.some(r => r.checked && !r.disabled)) evalRadios.find(r => !r.disabled).checked = true;

            panel.querySelectorAll('[data-tc-mode-card], [data-tc-eval-card]').forEach(card => {
                const checked = Boolean(card.querySelector('input')?.checked);
                card.classList.toggle('border-blue-600', checked);
                card.classList.toggle('ring-2', checked);
                card.classList.toggle('ring-blue-100', checked);
                card.classList.toggle('bg-blue-50', checked);
                card.classList.toggle('bg-white', !checked);
            });
            order.textContent = withEvaluation
                ? '1. Materi Coding → 2. Evaluasi → Selesai!'
                : '1. Materi Coding → Selesai!';
        };
        panel.addEventListener('change', refresh);
        refresh();
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initLevelContents, {once: true});
    } else {
        initLevelContents();
    }
})();
</script>
@endpush

@push('styles')
<style>
    /* Agar pilihan evaluasi benar-benar tersembunyi pada mode Materi Saja. */
    #tc-evaluation-template-panel[hidden] { display: none !important; }
</style>
@endpush
@include('guru.studio-konten.shared.arsip-publikasi-script')
