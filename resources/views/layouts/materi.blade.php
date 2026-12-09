@extends('layouts.app')

@php
    // MODE KELAS GURU: hanya 1 materi, 1 evaluasi, atau kombinasi keduanya.
    // TeacherEvaluationController versi sekarang mengirim $teacherMaterial sebagai alias
    // LearningEvaluation, maka identifikasi menggunakan instanceof agar tidak tertukar.
    $kelasEvaluation = ($teacherEvaluation ?? null) instanceof \App\Models\LearningEvaluation
        ? $teacherEvaluation : null;
    $kelasMaterial = ($teacherMaterial ?? null) instanceof \App\Models\LearningMaterial
        ? $teacherMaterial : null;
    $kelasReference = $kelasEvaluation ?? $kelasMaterial;
    $isKelasGuru = $kelasReference !== null;
    $isPublicLearning = $kelasReference?->visibility === 'public';

    $jenjangParam = strtoupper($kelasReference?->level ?? request('jenjang', 'SD'));
    $levelParam = (int) request('level', 1);
    $isAdvancedJenjang = in_array($jenjangParam, ['SMP', 'SMA'], true);

    // Untuk kelas Guru, bentuk tab ditentukan isi database, BUKAN jenjang.
    // Pada belajar mandiri, seluruh perilaku lama tetap dipertahankan.
    $hasFlowchart = !$isKelasGuru && (request()->has('flowchart')
        ? filter_var(request('flowchart'), FILTER_VALIDATE_BOOLEAN)
        : $isAdvancedJenjang);
    $hasCoding = !$isKelasGuru && (request()->has('coding')
        ? filter_var(request('coding'), FILTER_VALIDATE_BOOLEAN)
        : $isAdvancedJenjang);

    $kelasPilihan = match ($jenjangParam) {
        'SD' => range(1, 6),
        'SMP' => range(7, 9),
        'SMA' => range(10, 12),
        default => [],
    };
    $kelasDariUrl = filter_var(request('kelas'), FILTER_VALIDATE_INT);
    $kelasParam = in_array($kelasDariUrl, $kelasPilihan, true) ? $kelasDariUrl : null;

    $materiQuery =
        "jenjang={$jenjangParam}&level={$levelParam}&flowchart=" .
        ($hasFlowchart ? '1' : '0') .
        '&coding=' . ($hasCoding ? '1' : '0') .
        ($kelasParam !== null ? '&kelas=' . $kelasParam : '');
    $currentStep = trim($__env->yieldContent('materi_step', 'flashcard'));
    $materiCatalog = config('codepawth_free_decks', []);
    $deckKey = "{$jenjangParam}-{$levelParam}";
    $fallbackKey = $hasFlowchart ? 'SMP-1' : 'SD-1';
    $activeDeckData = $teacherDeck ?? ($isPublicLearning ? ['levelTitle'=>$kelasReference->title,'items'=>[]] : (
        $materiCatalog[$deckKey] ?? $materiCatalog[$fallbackKey] ?? [
            'levelTitle' => 'Materi Pembelajaran', 'items' => [],
        ]
    ));

    $kelasLevel = null;
    $kelasLevelMaterial = null;
    $kelasLevelEvaluation = null;
    $kelasTabs = [];
    $kelasTabActive = $kelasEvaluation ? 'evaluation' : 'material';
    $isGuruOwner = $isKelasGuru && auth()->check()
        && (int) auth()->id() === (int) $kelasReference->teacher_id;

    if ($isKelasGuru) {
        // Pastikan level benar-benar milik kelas dan Guru yang sama.
        if ($kelasReference->learning_level_id) {
            $kelasLevel = \App\Models\LearningLevel::query()
                ->where('teacher_id', $kelasReference->teacher_id)
                ->where('learning_class_id', $kelasReference->learning_class_id)
                ->find($kelasReference->learning_level_id);
        }

        if ($kelasLevel) {
            $levelParam = (int) $kelasLevel->position;
            $kelasLevelMaterial = \App\Models\LearningMaterial::query()
                ->where('teacher_id', $kelasReference->teacher_id)
                ->where('learning_class_id', $kelasReference->learning_class_id)
                ->where('learning_level_id', $kelasLevel->id)
                ->where('status', 'published')->orderBy('id')->first();

            $kelasLevelEvaluation = \App\Models\LearningEvaluation::query()
                ->where('teacher_id', $kelasReference->teacher_id)
                ->where('learning_class_id', $kelasReference->learning_class_id)
                ->where('learning_level_id', $kelasLevel->id)
                ->where('status', 'published')->orderBy('id')->first();
        }

        if ($isPublicLearning) {
            $kelasLevelMaterial = $kelasMaterial ?? ($kelasEvaluation ? \App\Services\PublicLearning::linkedMaterial($kelasEvaluation) : null);
            $kelasLevelEvaluation = $kelasEvaluation ?? ($kelasMaterial ? \App\Services\PublicLearning::linkedEvaluation($kelasMaterial) : null);
        }
        // Guru boleh melihat konten miliknya sendiri yang masih draft.
        if ($isGuruOwner) {
            if ($kelasMaterial && !$kelasLevelMaterial) $kelasLevelMaterial = $kelasMaterial;
            if ($kelasEvaluation && !$kelasLevelEvaluation) $kelasLevelEvaluation = $kelasEvaluation;
        }

        if ($kelasLevelMaterial) {
            $kelasMaterialName = match ($kelasLevelMaterial->type) {
                'flashcard' => 'Flashcard',
                'artikel' => 'Artikel',
                'foto' => 'Foto',
                'coding' => 'Coding',
                default => 'Materi',
            };
            $kelasTabs[] = [
                'key' => 'material', 'label' => $kelasMaterialName,
                'url' => route('materi.kelas.show', ['material' => $kelasLevelMaterial->id]),
                'available' => true,
            ];
        }
        if ($kelasLevelEvaluation) {
            // Evaluasi tersedia jika halaman pengerjaannya sudah dibuat.
            $isPlayableEvaluation = in_array(
                $kelasLevelEvaluation->template,
                ['matching', 'code_choice', 'flowchart'],
                true
            );
            $kelasTabs[] = [
                'key' => 'evaluation',
                'label' => match ($kelasLevelEvaluation->template) {
                    'matching' => 'Mencocokkan',
                    'code_choice' => 'Quiz Pemrograman',
                    'flowchart' => 'Flowchart',
                    default => 'Evaluasi',
                },
                'url' => $isPlayableEvaluation
                    ? route('evaluasi.kelas.show', ['evaluation' => $kelasLevelEvaluation->id])
                    : null,
                'available' => $isPlayableEvaluation,
            ];
        }

        // Bila sebuah item draft sedang dipratinjau Guru tanpa level,
        // tetap tampilkan satu tab untuk item saat ini saja.
        if (!$kelasTabs && $isGuruOwner) {
            $kelasTabs[] = [
                'key' => $kelasTabActive,
                'label' => $kelasTabActive === 'evaluation' ? 'Evaluasi' : 'Materi',
                'url' => null,
                'available' => true,
            ];
        }
    }

    $kelasBackUrl = $isKelasGuru
        ? ($isGuruOwner
            ? route('guru.peta-level', ['class_id' => $kelasReference->learning_class_id])
            : route('murid.peta-level', ['class_id' => $kelasReference->learning_class_id]))
        : url('/level-view') . '?jenjang=' . $jenjangParam
            . ($kelasParam !== null ? '&kelas=' . $kelasParam : '');

    if ($isPublicLearning) $kelasBackUrl = $isGuruOwner ? route('guru.materi.index') : route('murid.mandiri');

    // Cari level BERIKUTNYA di kelas yang sama dengan konten terbit.
    // Urutan selalu materi dulu, lalu evaluasi. Tidak melompati level yang
    // sudah memiliki konten terbit tetapi belum tersedia halaman pengerjaannya.
    $kelasNextLevelUrl = null;
    $kelasHasNextLevel = false;
    $kelasNextLevelPlayable = false;

    if ($isKelasGuru && $kelasLevel) {
        $nextLevels = \App\Models\LearningLevel::query()
            ->where('teacher_id', $kelasReference->teacher_id)
            ->where('learning_class_id', $kelasReference->learning_class_id)
            ->where('position', '>', $kelasLevel->position)
            ->orderBy('position')
            ->get(['id']);

        if ($nextLevels->isNotEmpty()) {
            $nextIds = $nextLevels->pluck('id');
            $nextMaterials = \App\Models\LearningMaterial::query()
                ->where('teacher_id', $kelasReference->teacher_id)
                ->where('learning_class_id', $kelasReference->learning_class_id)
                ->whereIn('learning_level_id', $nextIds)
                ->where('status', 'published')
                ->orderBy('id')
                ->get(['id', 'learning_level_id'])
                ->keyBy('learning_level_id');
            $nextEvaluations = \App\Models\LearningEvaluation::query()
                ->where('teacher_id', $kelasReference->teacher_id)
                ->where('learning_class_id', $kelasReference->learning_class_id)
                ->whereIn('learning_level_id', $nextIds)
                ->where('status', 'published')
                ->orderBy('id')
                ->get(['id', 'learning_level_id', 'template'])
                ->keyBy('learning_level_id');

            foreach ($nextLevels as $nextLevel) {
                $nextMaterial = $nextMaterials->get($nextLevel->id);
                $nextEvaluation = $nextEvaluations->get($nextLevel->id);
                if (!$nextMaterial && !$nextEvaluation) continue;

                $kelasHasNextLevel = true;
                if ($nextMaterial) {
                    $kelasNextLevelUrl = route('materi.kelas.show', ['material' => $nextMaterial->id]);
                } elseif (in_array($nextEvaluation->template, ['matching', 'code_choice', 'flowchart'], true)) {
                    $kelasNextLevelUrl = route('evaluasi.kelas.show', ['evaluation' => $nextEvaluation->id]);
                }
                $kelasNextLevelPlayable = $kelasNextLevelUrl !== null;
                break;
            }
        }
    }

    $kelasEvaluationReady = in_array($kelasLevelEvaluation?->template, ['matching', 'code_choice', 'flowchart'], true);

    $kelasEvaluationUrl = $isKelasGuru
        ? (collect($kelasTabs)->firstWhere('key', 'evaluation')['url'] ?? $kelasBackUrl)
        : url('/materi/evaluasi') . '?' . $materiQuery;
@endphp

@section('content')
    <!-- Dekorasi Awan & Kilau Background -->
    <div class="pointer-events-none absolute inset-0 overflow-hidden z-0" aria-hidden="true">
        <div class="absolute -top-10 left-24 w-60 h-60 rounded-full bg-white/50"></div>
        <svg class="absolute -top-6 -right-10 w-[420px] h-auto" viewBox="0 0 560 300" fill="none">
            <circle cx="430" cy="70" r="145" fill="#DCEAFF" fill-opacity="0.75" />
            <circle cx="310" cy="115" r="95" fill="#E3EFFF" fill-opacity="0.8" />
        </svg>
        <svg class="absolute -bottom-8 -left-10 w-[360px] h-auto" viewBox="0 0 420 220" fill="none">
            <circle cx="60" cy="185" r="110" fill="#D7E7FF" fill-opacity="0.8" />
            <circle cx="175" cy="200" r="95" fill="#E2EEFF" fill-opacity="0.85" />
        </svg>
        <svg class="hidden md:block absolute top-10 left-[46%] w-5 h-5 text-blue-300" viewBox="0 0 24 24"
            fill="currentColor">
            <path d="M12 1L14.5 9.5L23 12L14.5 14.5L12 23L9.5 14.5L1 12L9.5 9.5L12 1Z" />
        </svg>
    </div>

    <!-- Top Navigation Bar (Format Awal) -->
    <header class="relative z-10 px-5 sm:px-7 pt-3 pb-1 flex items-center justify-between shrink-0">
        
<a id="materi-back-map"
    href="{{ $kelasBackUrl }}"
            class="inline-flex items-center gap-2 text-slate-700 hover:text-blue-600 font-bold text-sm transition-colors group">
            <span
                class="w-7 h-7 rounded-full bg-white shadow-2xs border border-slate-200/80 flex items-center justify-center group-hover:border-blue-300 group-hover:-translate-x-0.5 transition-all">
                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="2.5"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </span>
            <span>{{ $isPublicLearning ? 'Belajar Mandiri' : 'Peta Level' }}</span>
        </a>

        <div class="flex items-center gap-2.5">
            <span
                class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/90 border border-blue-100 text-xs font-semibold text-slate-600 shadow-2xs">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                {{ $isPublicLearning ? 'Belajar Mandiri' : ($isKelasGuru ? ($isGuruOwner ? 'Pratinjau Guru' : 'Belajar Bersama Guru') : (auth()->check() ? 'Mode Belajar Aktif' : 'Mode Tamu Aktif')) }}
            </span>
            <a href="{{ auth()->check() ? route('dashboard') : url('/login') }}"
                class="inline-flex items-center gap-1.5 bg-white hover:bg-blue-50 text-blue-600 border border-blue-200/80 text-xs font-bold px-3.5 py-1.5 rounded-full shadow-2xs transition-colors">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor">
                    <path fill-rule="evenodd"
                        d="M7.5 6a4.5 4.5 0 119 0 4.5 4.5 0 01-9 0zM3.751 20.105a8.25 8.25 0 0116.498 0 .75.75 0 01-.437.695A18.683 18.683 0 0112 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 01-.437-.695z"
                        clip-rule="evenodd" />
                </svg>
                <span>{{ auth()->check() ? 'Dashboard' : 'Simpan Akun' }}</span>
            </a>

            <!-- Tombol Sembunyikan / Tampilkan Header Materi -->
            <button type="button" id="btn-toggle-materi-header" onclick="toggleMateriHeader()"
                title="Sembunyikan / Tampilkan Header"
                class="inline-flex items-center gap-1.5 bg-white/90 hover:bg-white text-slate-600 hover:text-blue-600 border border-blue-100 text-xs font-bold px-3 py-1.5 rounded-full shadow-2xs transition-colors cursor-pointer">
                <svg id="icon-toggle-materi-header" class="w-3.5 h-3.5 transition-transform duration-200" fill="none"
                    stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                </svg>
                <span id="text-toggle-materi-header" class="hidden sm:inline">Sembunyikan Header</span>
            </button>
        </div>
    </header>

    <!-- Main Container -->
    <main
        class="relative z-10 flex-1 min-h-0 flex flex-col px-5 sm:px-7 pb-4 max-w-6xl w-full mx-auto gap-2.5 overflow-y-auto">

        <!-- BAGIAN HEADER YANG BISA DISEMBUNYIKAN (Format Awal: Kartu Jenjang + Maskot + Bar Skor) -->
        <div id="materi-collapsible-header" class="flex flex-col gap-2.5 shrink-0">
            <!-- Header Jenjang + Mascot Penyemangat -->
            <div class="relative flex flex-col md:flex-row md:items-center justify-between gap-2 shrink-0">
                <div
                    class="bg-white/95 backdrop-blur-xs rounded-2xl border border-white shadow-soft-card px-4 py-2 flex items-center gap-3.5 max-w-md z-10">
                    <div
                        class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center overflow-hidden shrink-0">
                        <img src="{{ asset('images/mascot_think.png') }}" alt="Avatar" class="w-9 h-9 object-contain">
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <h1 id="materi-jenjang-label" class="text-base sm:text-lg font-extrabold text-slate-900">
                                {{ $jenjangParam }}</h1>
                            <span id="materi-level-pill"
                                class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700 text-[11px] font-bold">
{{ $isPublicLearning ? 'Publik' : 'Level '.$levelParam }}
                            </span>
                        </div>
                        <p id="materi-level-subtitle" class="text-xs text-slate-500 truncate">
                            {{ $isKelasGuru ? ($kelasLevel?->title ?? $kelasReference->title) : $activeDeckData['levelTitle'] }}</p>
                    </div>
                </div>

                <div class="hidden md:flex items-center gap-2.5 self-end z-10">
                    <div id="materi-mascot-speech"
                        class="bg-white/95 px-3.5 py-2 rounded-2xl rounded-br-xs shadow-soft-card border border-blue-100 text-xs font-bold text-slate-700">
                        @yield('materi_speech', 'Ayo selesaikan tahap belajar ini!')
                    </div>
                    <img src="{{ asset('images/mascot_card.png') }}" alt="Maskot"
                        class="w-16 h-14 object-contain object-bottom drop-shadow-xs">
                </div>
            </div>

            <!-- Bar Skor / Progres -->
            @yield('materi_stats')
        </div>

        <!-- TAB FOLDER TERPUSAT -->
        <div class="flex-1 min-h-0 flex flex-col">
            <div class="flex items-end justify-between px-2 shrink-0">
                <div class="flex items-center gap-1.5">

                    @if ($isKelasGuru)
                        {{-- TABS KELAS GURU: MAKSIMAL 1 MATERI + 1 EVALUASI --}}
                        @foreach ($kelasTabs as $tab)
                            @php
                                $selected = $kelasTabActive === $tab['key'];
                                $tabIsEvaluation = $tab['key'] === 'evaluation';
                                $needUnlock = $tabIsEvaluation && !$selected
                                    && $kelasLevelMaterial && !$isGuruOwner
                                    && (!$isPublicLearning || !\App\Services\PublicLearning::materialDone(auth()->id(),$kelasLevelMaterial->id));
                                $disabled = !$tab['available'];
                                $tabIcon = $tabIsEvaluation ? 'evaluasi' : 'materi';
                            @endphp
                            @if ($selected)
                                <div class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 rounded-t-2xl bg-blue-600 text-white text-xs sm:text-sm font-extrabold shadow-2xs">
                                    @if($tabIsEvaluation)
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="5" y="4" width="14" height="16" rx="2"/><path d="M8 9h8M8 13h8M8 17h5"/></svg>
                                    @else
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 6c-2-1.5-5-2-9-1v14c4-1 7-.5 9 1 2-1.5 5-2 9-1V5c-4-1-7-.5-9 1zM12 6v14"/></svg>
                                    @endif
                                    <span>{{ $tab['label'] }}</span>
                                </div>
                            @elseif($disabled)
                                <span title="Halaman pengerjaan evaluasi ini belum tersedia" class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 rounded-t-2xl bg-slate-100 text-slate-400 text-xs sm:text-sm font-bold border-t border-x border-white cursor-not-allowed">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                    <span>{{ $tab['label'] }}</span>
                                </span>
                            @elseif($needUnlock)
                                {{-- ID ini dipakai oleh JavaScript flashcard/coding yang sudah ada --}}
                                <a id="nav-tab-evaluasi" href="{{ $tab['url'] }}"
                                    data-locked="true"
                                    onclick="if(this.dataset.locked === 'true') { event.preventDefault(); }"
                                    title="Selesaikan materi terlebih dahulu"
                                    class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 rounded-t-2xl bg-white/60 text-slate-400 text-xs sm:text-sm font-bold border-t border-x border-white/80 opacity-55 pointer-events-none cursor-not-allowed select-none transition-all duration-300">
                                    <span id="nav-tab-evaluasi-icon" class="inline-flex items-center">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                    </span>
                                    <span>{{ $tab['label'] }}</span>
                                </a>
                            @else
                                <a href="{{ $tab['url'] }}" class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 rounded-t-2xl bg-white/90 hover:bg-white text-slate-700 hover:text-blue-600 text-xs sm:text-sm font-bold border-t border-x border-white transition-all">
                                    <svg class="w-4 h-4 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="m7.5 12 3 3 6-6"/></svg>
                                    <span>{{ $tab['label'] }}</span>
                                </a>
                            @endif
                        @endforeach
                    @else
                    <!-- TAB 1: FLASHCARD -->
                    @if ($currentStep === 'flashcard')
                        <div
                            class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 rounded-t-2xl bg-blue-600 text-white text-xs sm:text-sm font-extrabold shadow-2xs">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                                <path
                                    d="M11.25 4.533A9.707 9.707 0 006 3a9.735 9.735 0 00-3.25.555.75.75 0 00-.5.707v14.25a.75.75 0 001 .707A8.237 8.237 0 016 18.75c1.995 0 3.823.707 5.25 1.886V4.533zM12.75 20.636A8.214 8.214 0 0118 18.75c.966 0 1.89.166 2.75.47a.75.75 0 001-.708V4.262a.75.75 0 00-.5-.707A9.735 9.735 0 0018 3a9.707 9.707 0 00-5.25 1.533v16.103z" />
                            </svg>
                            <span>Flashcard</span>
                        </div>
                    @else
                        <a href="{{ url('/materi/flashcard') }}?{{ $materiQuery }}"
                            class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 rounded-t-2xl bg-white/90 hover:bg-white text-slate-700 hover:text-blue-600 text-xs sm:text-sm font-bold border-t border-x border-white transition-all">
                            <svg class="w-4 h-4 text-emerald-500" viewBox="0 0 24 24" fill="currentColor">
                                <path fill-rule="evenodd"
                                    d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z"
                                    clip-rule="evenodd" />
                            </svg>
                            <span>Flashcard</span>
                        </a>
                    @endif

                    <!-- TAB 2: FLOWCHART (Kondisional berdasarkan boolean $hasFlowchart) -->
                    @if ($hasFlowchart)
                        @if ($currentStep === 'flowchart')
                            <div
                                class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 rounded-t-2xl bg-blue-600 text-white text-xs sm:text-sm font-extrabold shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2"
                                    viewBox="0 0 24 24">
                                    <rect x="7" y="3" width="10" height="5" rx="1.5" />
                                    <polygon points="12,11 17,15 12,19 7,15" />
                                    <path stroke-linecap="round" d="M12 8v3" />
                                </svg>
                                <span>Flowchart</span>
                            </div>
                        @elseif(in_array($currentStep, ['coding', 'evaluasi']))
                            <a href="{{ url('/materi/flowchart') }}?{{ $materiQuery }}"
                                class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 rounded-t-2xl bg-white/90 hover:bg-white text-slate-700 hover:text-blue-600 text-xs sm:text-sm font-bold border-t border-x border-white transition-all">
                                <svg class="w-4 h-4 text-emerald-500" viewBox="0 0 24 24" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z"
                                        clip-rule="evenodd" />
                                </svg>
                                <span>Flowchart</span>
                            </a>
                        @else
                            <a id="nav-tab-flowchart" href="{{ url('/materi/flowchart') }}?{{ $materiQuery }}"
                                data-locked="true"
                                onclick="if(this.dataset.locked === 'true') { event.preventDefault(); }"
                                title="Selesaikan semua kartu Flashcard terlebih dahulu"
                                class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 rounded-t-2xl bg-white/60 text-slate-400 text-xs sm:text-sm font-bold border-t border-x border-white/80 opacity-55 pointer-events-none cursor-not-allowed select-none transition-all duration-300">
                                <span id="nav-tab-flowchart-icon" class="inline-flex items-center">
                                    <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="currentColor">
                                        <path fill-rule="evenodd"
                                            d="M12 1.5a5.25 5.25 0 00-5.25 5.25v3a3 3 0 00-3 3v6.75a3 3 0 003 3h10.5a3 3 0 003-3v-6.75a3 3 0 00-3-3v-3c0-2.9-2.35-5.25-5.25-5.25zm3.75 8.25v-3a3.75 3.75 0 10-7.5 0v3h7.5z"
                                            clip-rule="evenodd" />
                                    </svg>
                                </span>
                                <span>Flowchart</span>
                            </a>
                        @endif
                        @endif
                    @endif

                    <!-- TAB 3: CODING PYTHON (Muncul setelah Flowchart untuk SMP & SMA) -->
                    @if ($hasCoding ?? $hasFlowchart)
                        @if ($currentStep === 'coding')
                            <div
                                class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 rounded-t-2xl bg-blue-600 text-white text-xs sm:text-sm font-extrabold shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.3"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M16 18l6-6-6-6M8 6l-6 6 6 6" />
                                </svg>
                                <span>Coding</span>
                            </div>
                        @elseif($currentStep === 'evaluasi')
                            <a href="{{ url('/materi/coding') }}?{{ $materiQuery }}"
                                class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 rounded-t-2xl bg-white/90 hover:bg-white text-slate-700 hover:text-blue-600 text-xs sm:text-sm font-bold border-t border-x border-white transition-all">
                                <svg class="w-4 h-4 text-emerald-500" viewBox="0 0 24 24" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z"
                                        clip-rule="evenodd" />
                                </svg>
                                <span>Coding</span>
                            </a>
                        @else
                            <a id="nav-tab-coding" href="{{ url('/materi/coding') }}?{{ $materiQuery }}"
                                data-locked="true"
                                onclick="if(this.dataset.locked === 'true') { event.preventDefault(); }"
                                title="Selesaikan Flowchart terlebih dahulu"
                                class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 rounded-t-2xl bg-white/60 text-slate-400 text-xs sm:text-sm font-bold border-t border-x border-white/80 opacity-55 pointer-events-none cursor-not-allowed select-none transition-all duration-300">
                                <span id="nav-tab-coding-icon" class="inline-flex items-center">
                                    <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="currentColor">
                                        <path fill-rule="evenodd"
                                            d="M12 1.5a5.25 5.25 0 00-5.25 5.25v3a3 3 0 00-3 3v6.75a3 3 0 003 3h10.5a3 3 0 003-3v-6.75a3 3 0 00-3-3v-3c0-2.9-2.35-5.25-5.25-5.25zm3.75 8.25v-3a3.75 3.75 0 10-7.5 0v3h7.5z"
                                            clip-rule="evenodd" />
                                    </svg>
                                </span>
                                <span>Coding</span>
                            </a>
                        @endif
                    @endif

                    <!-- TAB EVALUASI (ditampilkan jika Coding tidak menjadi evaluasi level) -->
                    @if (!$hasCoding)
                    @if ($currentStep === 'evaluasi')
                        <div
                            class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 rounded-t-2xl bg-blue-600 text-white text-xs sm:text-sm font-extrabold shadow-2xs">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                                <path
                                    d="M11.25 3v4.046a3 3 0 00-4.277 4.204H1.5v-6A2.25 2.25 0 013.75 3h7.5zM12.75 3v4.011a3 3 0 014.239 4.239H22.5v-6A2.25 2.25 0 0020.25 3h-7.5zM22.5 12.75h-8.983a4.125 4.125 0 004.108 3.75.75.75 0 010 1.5 5.623 5.623 0 01-4.875-2.817V21h7.5a2.25 2.25 0 002.25-2.25v-6zM11.25 21v-5.817A5.623 5.623 0 016.375 18a.75.75 0 010-1.5 4.126 4.126 0 004.108-3.75H1.5v6A2.25 2.25 0 003.75 21h7.5z" />
                            </svg>
                            <span>Evaluasi</span>
                        </div>
                    @else
                        <a id="nav-tab-evaluasi" href="{{ url('/materi/evaluasi') }}?{{ $materiQuery }}"
                            data-locked="true" onclick="if(this.dataset.locked === 'true') { event.preventDefault(); }"
                            title="{{ $hasFlowchart ? 'Selesaikan Coding terlebih dahulu' : 'Selesaikan semua kartu Flashcard terlebih dahulu' }}"
                            class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 rounded-t-2xl bg-white/60 text-slate-400 text-xs sm:text-sm font-bold border-t border-x border-white/80 opacity-55 pointer-events-none cursor-not-allowed select-none transition-all duration-300">
                            <span id="nav-tab-evaluasi-icon" class="inline-flex items-center">
                                <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M12 1.5a5.25 5.25 0 00-5.25 5.25v3a3 3 0 00-3 3v6.75a3 3 0 003 3h10.5a3 3 0 003-3v-6.75a3 3 0 00-3-3v-3c0-2.9-2.35-5.25-5.25-5.25zm3.75 8.25v-3a3.75 3.75 0 10-7.5 0v3h7.5z"
                                        clip-rule="evenodd" />
                                </svg>
                            </span>
                            <span>Evaluasi</span>
                        </a>
                    @endif
                    @endif

                </div>
                <div class="hidden sm:flex items-center gap-2.5 pb-1.5">
                    @yield('materi_tab_right')
                </div>
            </div>

            <!-- Isi Utama Halaman Materi -->
            <div class="flex-1 min-h-0 flex flex-col">
                @yield('materi_content')
            </div>
        </div>

    </main>

    @if(auth()->user()?->role === 'murid' && $kelasMaterial)
        <div id="material-result-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4" role="dialog" aria-modal="true" aria-labelledby="material-result-title">
            <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl text-center space-y-4 max-h-[90vh] overflow-y-auto">
                <img src="{{ asset('images/mascot_happy.png') }}" alt="" class="w-24 h-24 mx-auto object-contain">
                <x-rating-stars id="material-result-stars" :value="0" :total="3" class="justify-center" />
                <h3 id="material-result-title" class="text-xl font-extrabold text-slate-900">Materi Selesai!</h3>
                <p id="material-result-description" class="text-sm text-slate-600"></p>
                @include('materi.navigasi-hasil-belajar', ['backUrl'=>$kelasBackUrl,'backLabel'=>$isPublicLearning?'Kembali ke Belajar Mandiri':'Kembali ke Peta Level','retryLabel'=>'Ulangi Materi'])
            </div>
        </div>
    @endif

    <!-- =========================================================================
                                         INISIALISASI GLOBAL CONTEXT, DATA & TOGGLE HEADER
                                    ========================================================================== -->
    <script>
        window.MATERI_CTX = {
            jenjang: @json($jenjangParam),
            levelId: @json($levelParam),
            kelas: @json($kelasParam),
            hasFlowchart: @json($hasFlowchart),
            query: @json($materiQuery),
            currentStep: @json($currentStep),
            flashcardUrl: @json(url('/materi/flashcard') . '?' . $materiQuery),
            flowchartUrl: @json(url('/materi/flowchart') . '?' . $materiQuery),
            evaluasiUrl: @json($kelasEvaluationUrl),
            levelViewUrl: @json($kelasBackUrl),
            teacherLevelMode: @json($isKelasGuru),
            publicLearning: @json($isPublicLearning),
            teacherHasMaterial: @json($kelasLevelMaterial !== null),
            teacherHasEvaluation: @json($kelasLevelEvaluation !== null),
            teacherEvaluationReady: @json($kelasEvaluationReady),
            teacherHasNextLevel: @json($kelasHasNextLevel),
            teacherNextLevelPlayable: @json($kelasNextLevelPlayable),
            teacherNextLevelUrl: @json($kelasNextLevelUrl),
            isDemoPreview: @json($isDemoPreview ?? false),
            canSaveProgress: @json($canSaveProgress ?? false),
            progressStoreUrl: @json(route('materi.progress.store')),
            csrfToken: @json(csrf_token()),
            isGuest: @json(auth()->guest()),
            flowchartChallenge: @json($flowchartChallenge ?? null),
            codingMaterial: @json($codingMaterial ?? null),
            hasCoding: @json($hasCoding),
            codingUrl: @json(url('/materi/coding') . '?' . $materiQuery)
        };

        // Navigasi hasil seragam. URL kelanjutan berasal dari respons server.
        window.configureLearningResult = function(modal, result, retry, isMaterial = false) {
            const nav = modal.querySelector('[data-result-navigation]');
            const next = nav.querySelector('[data-result-next]');
            const back = nav.querySelector('[data-result-back]');
            const repeat = nav.querySelector('[data-result-retry]');
            const dashboard = nav.querySelector('[data-result-dashboard]');
            const review = modal.querySelector('#quiz-review-btn');
            // Hasil percobaan ini, bukan nilai terbaik dari percobaan sebelumnya.
            const failed = !isMaterial && result?.passed === false && !result.pending;
            if (dashboard) dashboard.hidden = failed;
            if (review) { review.hidden = failed; review.style.display = failed ? 'none' : ''; }
            repeat.classList.toggle('bg-blue-600', failed);
            repeat.classList.toggle('hover:bg-blue-700', failed);
            repeat.classList.toggle('text-white', failed);
            repeat.classList.toggle('bg-blue-50', !failed);
            repeat.classList.toggle('hover:bg-blue-100', !failed);
            repeat.classList.toggle('text-blue-700', !failed);
            const ctx = window.MATERI_CTX;
            let url = null, label = '';
            if (result && !result.pending && !failed) {
                if (!ctx.publicLearning && result.completed && Number(result.stars) >= 2 && (isMaterial || result.passed) && result.next_level_url) {
                    url = result.next_level_url; label = 'Lanjut ke Level Berikutnya →';
                } else if (isMaterial && result.next_activity_url) {
                    url = result.next_activity_url; label = (result.next_activity_label || 'Lanjut Belajar') + ' →';
                } else if (!isMaterial && !ctx.publicLearning && result.passed && !result.completed && result.next_url && new URL(result.next_url, location.origin).href !== new URL(back.href, location.origin).href) {
                    url = result.next_url; label = 'Lanjutkan Pembelajaran →';
                } else if (ctx.publicLearning && !result.next_activity_url && result.next_url) {
                    url = result.next_url; label = 'Lihat Riwayat Belajar →';
                }
            }
            next.hidden = !url; next.style.display = url ? 'block' : 'none';
            if (url) { next.href = url; next.textContent = label; }
            else { next.removeAttribute('href'); next.textContent = ''; }
            repeat.onclick = retry;
            return url ? next : repeat;
        };

        // Progres kelas guru hanya disimpan untuk akun murid, bukan pratinjau.
        window.CLASS_LEARNING = {
            materialUrl: {{ \Illuminate\Support\Js::from(auth()->user()?->role === 'murid' && $kelasMaterial ? route('materi.kelas.complete', $kelasMaterial) : null) }},
            evaluationUrl: {{ \Illuminate\Support\Js::from(auth()->user()?->role === 'murid' && $kelasEvaluation ? route('evaluasi.kelas.submit', $kelasEvaluation) : null) }},
            async post(url, data = {}) {
                const response = await fetch(url, {method:'POST', credentials:'same-origin', headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':window.MATERI_CTX.csrfToken}, body:JSON.stringify(data)});
                const result = await response.json().catch(()=>({}));
                if(!response.ok) throw new Error(result.message || 'Penyimpanan gagal. Coba lagi.');
                return result;
            },
            bindCompletion(id, allowed = ()=>true) {
                const link=document.getElementById(id);
                if(!this.materialUrl || !link) return;
                let busy=false;
                link.addEventListener('click',async e=>{
                    e.preventDefault(); if(busy || !allowed())return;
                    busy=true; link.setAttribute('aria-busy','true');
                    try {
                        const result=await this.post(this.materialUrl);
                        // Masih ada aktivitas pada level yang sama: simpan lalu langsung lanjut.
                        // Popup ketuntasan hanya untuk akhir rangkaian pembelajaran.
                        if (result.next_activity_url) {
                            location.assign(result.next_activity_url);
                            return;
                        }
                        const modal=document.getElementById('material-result-modal');
                        if (!modal) {location.assign(result.next_url);return;}
                        const stars=Number(result.stars || 0);
                        window.renderRatingStars(document.getElementById('material-result-stars'), window.MATERI_CTX.publicLearning ? null : stars);
                        document.getElementById('material-result-title').textContent=result.completed && !window.MATERI_CTX.publicLearning?'Selamat, Level Tuntas!':'Materi Selesai!';
                        document.getElementById('material-result-description').textContent=result.completed && !window.MATERI_CTX.publicLearning?`Progres tersimpan — ${stars} bintang!`:'Progres belajarmu berhasil disimpan.';
                        const focus=window.configureLearningResult(modal,result,()=>location.reload(),true);
                        modal.classList.remove('hidden');modal.classList.add('flex');focus.focus();
                        busy=false;link.removeAttribute('aria-busy');
                    }
                    catch(error){alert(error.message);busy=false;link.removeAttribute('aria-busy');}
                });
            }
        };

        window.MATERI_DECK = @json($activeDeckData);

        window.getPairedMateriCards = function() {
            const items = Array.isArray(window.MATERI_DECK?.items) ? window.MATERI_DECK.items : [];
            const fronts = items.filter(item => item.kategori === 'front');
            const backs = items.filter(item => item.kategori === 'back');

            return fronts.map(frontItem => {
                const pairKey = frontItem.pair_id ?? frontItem.id;
                const matchedBack = backs.find(b => (b.pair_id ?? b.id) === pairKey) || {
                    id: frontItem.id,
                    pair_id: pairKey,
                    kategori: 'back',
                    judul: 'Penjelasan',
                    main_materi: '',
                    isi_materi: '-',
                    iconKey: frontItem.iconKey || 'default'
                };
                return {
                    pair_id: pairKey,
                    front: frontItem,
                    back: matchedBack
                };
            });
        };

        window.unlockMateriTab = function(tabId, iconId, titleText) {
            const tabEl = document.getElementById(tabId);
            const iconEl = document.getElementById(iconId);
            if (!tabEl) return;

            tabEl.dataset.locked = 'false';
            tabEl.title = titleText || 'Lanjut';
            tabEl.className =
                'inline-flex items-center gap-2 px-4 sm:px-5 py-2 rounded-t-2xl bg-white/90 hover:bg-white text-slate-700 hover:text-blue-600 text-xs sm:text-sm font-bold border-t border-x border-white transition-all duration-300 cursor-pointer';

            if (iconEl) {
                iconEl.innerHTML = `
                    <svg class="w-4 h-4 text-emerald-500" viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd"/>
                    </svg>
                `;
            }
        };

        window.lockMateriTab = function(tabId, iconId, titleText) {
            const tabEl = document.getElementById(tabId);
            const iconEl = document.getElementById(iconId);
            if (!tabEl) return;

            tabEl.dataset.locked = 'true';
            tabEl.title = titleText || 'Terkunci';
            tabEl.className =
                'inline-flex items-center gap-2 px-4 sm:px-5 py-2 rounded-t-2xl bg-white/60 text-slate-400 text-xs sm:text-sm font-bold border-t border-x border-white/80 opacity-55 pointer-events-none cursor-not-allowed select-none transition-all duration-300';

            if (iconEl) {
                iconEl.innerHTML = `
                    <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd" d="M12 1.5a5.25 5.25 0 00-5.25 5.25v3a3 3 0 00-3 3v6.75a3 3 0 003 3h10.5a3 3 0 003-3v-6.75a3 3 0 00-3-3v-3c0-2.9-2.35-5.25-5.25-5.25zm3.75 8.25v-3a3.75 3.75 0 10-7.5 0v3h7.5z" clip-rule="evenodd"/>
                    </svg>
                `;
            }
        };

        window.applyMateriHeaderState = function(isHidden) {
            const headerPanel = document.getElementById('materi-collapsible-header');
            const icon = document.getElementById('icon-toggle-materi-header');
            const text = document.getElementById('text-toggle-materi-header');
            if (!headerPanel) return;

            if (isHidden) {
                headerPanel.classList.add('hidden');
                if (icon) icon.classList.add('rotate-180');
                if (text) text.textContent = 'Tampilkan Header';
            } else {
                headerPanel.classList.remove('hidden');
                if (icon) icon.classList.remove('rotate-180');
                if (text) text.textContent = 'Sembunyikan Header';
            }

            window.dispatchEvent(new Event('resize'));
        };

        window.toggleMateriHeader = function() {
            const nextState = localStorage.getItem('codepawth_materi_header_hidden') !== 'true';
            localStorage.setItem('codepawth_materi_header_hidden', String(nextState));
            window.applyMateriHeaderState(nextState);
        };

        document.addEventListener('DOMContentLoaded', () => {
            const sideJenjang = document.getElementById('sidebar-jenjang-text');
            const sideLvl = document.getElementById('sidebar-current-lvl');
            if (sideJenjang) sideJenjang.textContent = window.MATERI_CTX.jenjang;
            if (sideLvl) sideLvl.textContent = window.MATERI_CTX.levelId;

            const savedHidden = localStorage.getItem('codepawth_materi_header_hidden') === 'true';
            window.applyMateriHeaderState(savedHidden);
        });
    </script>
    <script>
        window.MATERI_CTX = Object.assign(window.MATERI_CTX || {}, {
            catalog: @json($materiCatalog)
        });
    </script>

    @include('panel-tentang-bantuan')
    @stack('scripts')
@endsection