@extends('layouts.materi')

@section('title', $material->title . ' — CodePawth')
@section('materi_step', 'material')
@section('materi_speech', 'Amati gambar, baca penjelasan, lalu lanjutkan petualanganmu!')

@php
    // Agar layouts.materi mengenali halaman ini sebagai materi kelas Guru.
    // Controller juga mengirim $teacherMaterial; baris ini menjaga kompatibilitas.
    $teacherMaterial = $material;
    $articleBlocks = array_values(array_filter(
        is_array($material->content['blocks'] ?? null) ? $material->content['blocks'] : [],
        fn ($block) => is_array($block)
    ));
    $articleTotal = count($articleBlocks);
    $articleTypeLabel = $material->type === 'foto' ? 'Foto & Penjelasan' : 'Penjelasan dengan Gambar';

    // Pilihan Guru saat membuat materi adalah RENCANA evaluasi.
    // Evaluasi baru bisa dimainkan setelah ada record terbit di learning_evaluations.
    $articleLevelSetup = $material->content['level_setup'] ?? [];
    $articleSelectedTemplate = ($articleLevelSetup['content_mode'] ?? '') === 'material_evaluation'
        ? ($articleLevelSetup['evaluation_template'] ?? null)
        : null;
    $articleEvaluationNames = [
        'matching' => 'Mencocokkan Pasangan',
        'code_choice' => 'Quiz Pemrograman',
        'flowchart' => 'Flowchart + Preview Kode',
        'coding_blocks' => 'Coding Blocks',
    ];

    // Sesuai aturan CodePawth: maksimal 1 materi dan 1 evaluasi per level.
    // Hanya evaluasi yang sudah published dan dalam kelas/level yang sama.
    $articleEvaluation = null;
    $articleEvaluationUrl = null;
    $articleEvaluationSupported = false;
    $articleNextLevelUrl = null;
    $articleHasNextLevel = false;
    $articleCurrentLevel = null;

    if ($material->learning_level_id && $material->learning_class_id) {
        $articleCurrentLevel = \App\Models\LearningLevel::query()
            ->where('teacher_id', $material->teacher_id)
            ->where('learning_class_id', $material->learning_class_id)
            ->find($material->learning_level_id);

        if ($articleCurrentLevel) {
            $articleEvaluation = \App\Models\LearningEvaluation::query()
                ->where('teacher_id', $material->teacher_id)
                ->where('learning_class_id', $material->learning_class_id)
                ->where('learning_level_id', $articleCurrentLevel->id)
                ->where('status', 'published')
                ->orderBy('id')
                ->first();

            // Template matching sudah punya halaman mengerjakan.
            // Jangan arahkan Quiz/Flowchart ke halaman EDIT Guru.
            $articleEvaluationSupported = in_array($articleEvaluation?->template, ['matching', 'code_choice', 'flowchart'], true);
            if ($articleEvaluationSupported && \Illuminate\Support\Facades\Route::has('evaluasi.kelas.show')) {
                $articleEvaluationUrl = route('evaluasi.kelas.show', ['evaluation' => $articleEvaluation->id]);
            }

            // Cari level berikutnya di kelas Guru yang sama.
            $articleCandidates = \App\Models\LearningLevel::query()
                ->where('teacher_id', $material->teacher_id)
                ->where('learning_class_id', $material->learning_class_id)
                ->where('position', '>', $articleCurrentLevel->position)
                ->orderBy('position')
                ->get(['id']);

            foreach ($articleCandidates as $candidate) {
                $nextMaterial = \App\Models\LearningMaterial::query()
                    ->where('teacher_id', $material->teacher_id)
                    ->where('learning_class_id', $material->learning_class_id)
                    ->where('learning_level_id', $candidate->id)
                    ->where('status', 'published')
                    ->orderBy('id')
                    ->first(['id']);
                $nextEvaluation = null;

                if (!$nextMaterial) {
                    $nextEvaluation = \App\Models\LearningEvaluation::query()
                        ->where('teacher_id', $material->teacher_id)
                        ->where('learning_class_id', $material->learning_class_id)
                        ->where('learning_level_id', $candidate->id)
                        ->where('status', 'published')
                        ->orderBy('id')
                        ->first(['id', 'template']);
                }

                if (!$nextMaterial && !$nextEvaluation) {
                    continue;
                }

                $articleHasNextLevel = true;
                if ($nextMaterial) {
                    $articleNextLevelUrl = route('materi.kelas.show', ['material' => $nextMaterial->id]);
                } elseif (in_array($nextEvaluation->template, ['matching', 'code_choice', 'flowchart'], true) && \Illuminate\Support\Facades\Route::has('evaluasi.kelas.show')) {
                    $articleNextLevelUrl = route('evaluasi.kelas.show', ['evaluation' => $nextEvaluation->id]);
                }
                break;
            }
        }
    }

    if ($material->visibility === 'public') {
        $articleEvaluation = \App\Services\PublicLearning::linkedEvaluation($material);
        $articleEvaluationSupported = $articleEvaluation !== null;
        $articleEvaluationUrl = $articleEvaluation ? route('evaluasi.kelas.show',$articleEvaluation) : null;
    }
    // Gunakan template aktual yang diterbitkan. Jika belum ada, tampilkan jenis
    // evaluasi yang direncanakan Guru, TETAPI jangan mengklaim evaluasi siap.
    $articleHasEvaluationStep = $articleEvaluation !== null || $articleSelectedTemplate !== null;
    $articleEvaluationTemplate = $articleEvaluation?->template ?? $articleSelectedTemplate;
    $articleEvaluationName = $articleEvaluationNames[$articleEvaluationTemplate] ?? 'Evaluasi';
    $articleEvaluationPublished = $articleEvaluation !== null;
    $articleEvaluationPlayable = $articleEvaluationUrl !== null;

    $articleBackUrl = auth()->user()?->role === 'guru'
        ? route('guru.peta-level', ['class_id' => $material->learning_class_id])
        : route('murid.peta-level', ['class_id' => $material->learning_class_id]);

    if ($material->visibility === 'public') $articleBackUrl = auth()->user()?->role === 'guru' ? route('guru.materi.index') : route('murid.mandiri');
    $articleNextUrl = $articleHasEvaluationStep
        ? $articleEvaluationUrl
        : ($articleNextLevelUrl ?? $articleBackUrl);
    $articleNextLabel = $articleHasEvaluationStep
        ? 'Lanjut untuk Evaluasi'
        : ($articleNextLevelUrl ? 'Level Selanjutnya' : ($material->visibility === 'public' ? 'Selesaikan Materi' : 'Kembali ke Peta Level'));
    $articleCanContinue = !$articleHasEvaluationStep || $articleEvaluationPlayable;
@endphp

{{-- Gunakan header dan sidebar asli milik layouts.materi. --}}
@section('materi_stats')
    <div class="bg-white/95 backdrop-blur-sm rounded-2xl border border-white shadow-sm px-5 py-3 sm:px-6 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3 shrink-0">
        <div class="flex flex-wrap items-center gap-4 sm:gap-7">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="m12 2 3.1 6.3 7 1-5 4.9 1.2 7-6.3-3.3-6.3 3.3 1.2-7-5-4.9 7-1L12 2Z"/></svg>
                </div>
                <div>
                    <div class="text-sm font-extrabold text-slate-900"><span id="ag-progress-count">0</span> / {{ $articleTotal }}</div>
                    <div class="text-[11px] text-slate-500">Bagian Dipelajari</div>
                </div>
            </div>
            <div class="hidden sm:block w-px h-7 bg-slate-200"></div>
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8" cy="9" r="1"/><path d="m5 17 5-5 4 3 3-4 2 2"/></svg>
                </div>
                <div>
                    <div class="text-sm font-extrabold text-slate-900">{{ $articleTypeLabel }}</div>
                    <div class="text-[11px] text-slate-500">{{ $material->title }}</div>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-3 flex-1 md:max-w-md">
            <div class="flex-1 h-2.5 bg-slate-100 rounded-full overflow-hidden border border-slate-200/60">
                <div id="ag-progress-bar" class="h-full rounded-full bg-gradient-to-r from-blue-400 to-blue-600 transition-all duration-300" style="width:0%"></div>
            </div>
            <span id="ag-progress-percent" class="text-xs font-extrabold text-slate-700 w-10 text-right">0%</span>
        </div>
    </div>
@endsection

@section('materi_tab_right')
    <span class="text-xs font-bold text-slate-600"><span id="ag-current-index">{{ $articleTotal ? 1 : 0 }}</span> / {{ $articleTotal }}</span>
    <span id="ag-dots" class="inline-flex gap-1.5" aria-label="Navigasi bagian"></span>
@endsection

@section('materi_content')
    <style>
        /* Gambar selalu utuh, tidak dipotong. */
        .ag-image { display:block; max-height: 240px; max-width:100%; width:auto; height:auto; object-fit:contain; border-radius:14px; }
        .ag-body { white-space:pre-line; overflow-wrap:anywhere; }
        .ag-slide[hidden] { display:none !important; }
        .ag-btn:disabled { opacity:.45; cursor:not-allowed; }
        .ag-side-button:disabled { background:#dbe2ec; box-shadow:none; cursor:not-allowed; }

        /* Satu scrollbar: halaman utama milik layouts.materi.
           Kartu materi dan kartu kanan memanjang alami mengikuti isinya. */
        .ag-lesson-grid {
            flex: 0 0 auto !important;
            height: auto !important;
            min-height: 0;
            max-height: none !important;
            overflow: visible !important;
            align-items: start;
        }
        .ag-main-box {
            height: auto !important;
            min-height: 0;
            max-height: none !important;
            overflow: visible !important;
        }
        .ag-slide {
            flex: 0 0 auto !important;
            height: auto !important;
            max-height: none !important;
            overflow: visible !important;
        }
        .ag-lesson-side {
            align-self: start;
            height: auto !important;
            min-height: 390px;
            max-height: none !important;
            overflow: visible !important;
        }
        .ag-image {
            max-height: 460px;
        }
        .ag-card-actions { flex-shrink: 0; }
        @media (max-width: 1023px) {
            .ag-lesson-side { min-height: 320px; }
        }
    </style>

    <div id="ag-lesson-panel" class="ag-lesson-grid flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-12 gap-4 pb-2">
        {{-- KOLOM KIRI: MATERI YANG DIBUAT GURU --}}
        <section class="ag-main-box lg:col-span-8 min-w-0 bg-white/95 rounded-3xl rounded-tl-xl border-2 border-white shadow-sm p-4 sm:p-5 flex flex-col gap-3">
            <div class="flex items-center justify-between gap-3 px-1">
                <span class="inline-flex items-center gap-2 text-xs font-extrabold text-blue-700 bg-blue-50 border border-blue-100 px-3 py-1.5 rounded-full"><x-icon name="book-open" class="h-4 w-4" /> {{ $articleTypeLabel }}</span>
                <span class="text-xs font-semibold text-slate-400">{{ $articleCurrentLevel ? 'Level ' . $articleCurrentLevel->position : 'Materi Guru' }}</span>
            </div>

            @forelse($articleBlocks as $index => $block)
                <article class="ag-slide flex-1 min-w-0 rounded-2xl border-2 border-blue-100/80 bg-gradient-to-br from-[#F4F9FF] via-white to-[#EBF3FF] px-4 py-4 sm:px-6 sm:py-5" data-slide="{{ $index }}" @if($index !== 0) hidden @endif>
                    <div class="flex justify-between items-center gap-3 mb-3">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-600">Bagian {{ $index + 1 }} dari {{ $articleTotal }}</span>
                        <span class="text-[11px] font-bold text-slate-400">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 mb-3 break-words">{{ $block['heading'] ?? 'Materi Pembelajaran' }}</h2>
                    @if(!empty($block['image']))
                        <figure class="bg-white rounded-2xl border border-blue-100 p-2 sm:p-3 mb-3 shadow-sm text-center">
                            <img class="ag-image mx-auto" src="{{ asset('storage/' . ltrim($block['image'], '/')) }}" alt="{{ $block['caption'] ?? $block['heading'] ?? 'Gambar materi' }}">
                            @if(!empty($block['caption']))
                                <figcaption class="text-[11px] text-slate-500 pt-2">{{ $block['caption'] }}</figcaption>
                            @endif
                        </figure>
                    @endif
                    <p class="ag-body text-sm text-slate-700 leading-relaxed">{{ $block['body'] ?? '' }}</p>
                </article>
            @empty
                <div class="flex-1 rounded-2xl bg-blue-50/70 flex flex-col items-center justify-center p-8 text-center">
                    <img src="{{ asset('images/mascot_think.png') }}" alt="Maskot" class="w-24 h-24 object-contain mb-3">
                    <h2 class="text-lg font-extrabold text-slate-900">Materi belum memiliki bagian</h2>
                    <p class="text-sm text-slate-500 mt-1">Guru belum menambahkan gambar atau penjelasan.</p>
                </div>
            @endforelse

            <div class="ag-card-actions flex items-center justify-between gap-2 mt-auto">
                <button type="button" id="ag-prev" class="ag-btn w-10 h-10 rounded-full border border-slate-200 bg-white text-slate-600 hover:text-blue-600 hover:bg-blue-50 flex items-center justify-center transition" aria-label="Bagian sebelumnya" disabled>
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <span id="ag-help" class="text-xs text-slate-500 text-center">Baca penjelasannya, lalu tandai bagian selesai.</span>
                <button type="button" id="ag-mark" class="ag-btn shrink-0 inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 px-4 py-2.5 text-white text-xs sm:text-sm font-bold shadow-sm transition" @if(!$articleTotal) disabled @endif>
                    <span id="ag-mark-text">{{ $articleTotal > 1 ? 'Sudah Paham' : 'Selesai Membaca' }}</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m5 12 4 4L19 6"/></svg>
                </button>
                <button type="button" id="ag-next" class="ag-btn w-10 h-10 rounded-full border border-slate-200 bg-white text-slate-600 hover:text-blue-600 hover:bg-blue-50 flex items-center justify-center transition" aria-label="Bagian berikutnya" @if($articleTotal <= 1) disabled @endif>
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 18 6-6-6-6"/></svg>
                </button>
            </div>
        </section>

        {{-- KOLOM KANAN: TAHAP LANJUTAN, SAMA SEPERTI FLASHCARD --}}
        <aside class="ag-lesson-side lg:col-span-4 bg-white/95 rounded-3xl border-2 border-white shadow-sm p-5 sm:p-6 flex flex-col items-center justify-between gap-3 text-center min-h-[390px]">
            <span id="ag-side-status" class="self-start inline-flex items-center gap-2 px-3 py-1.5 rounded-full border border-slate-200 bg-slate-100 text-slate-500 text-xs font-bold"><x-icon name="lock" class="h-3.5 w-3.5" /> Tahap Berikutnya Terkunci</span>
            <div class="flex flex-col items-center gap-3 my-auto">
                <div class="w-36 h-36 sm:w-40 sm:h-40 bg-blue-50 border border-blue-100 rounded-full flex items-center justify-center">
                    <img id="ag-side-mascot" src="{{ asset('images/mascot_dashboard.png') }}" alt="Maskot CodePawth" class="w-32 h-32 sm:w-36 sm:h-36 object-contain">
                </div>
                <h2 id="ag-side-title" class="text-xl font-extrabold text-slate-900 leading-snug">Siap untuk tahap berikutnya?</h2>
                @if($articleHasEvaluationStep)
                    <div id="ag-evaluation-kind" class="inline-flex justify-center items-center gap-1.5 rounded-xl bg-blue-50 border border-blue-100 text-blue-700 px-3 py-2 text-xs font-extrabold">
                        <x-icon name="clipboard" class="h-4 w-4" /> {{ $articleEvaluationName }}
                    </div>
                @endif
                <p id="ag-side-desc" class="text-xs sm:text-sm text-slate-500 leading-relaxed">Pelajari semua bagian gambar dan penjelasan terlebih dahulu.</p>
            </div>
            @if($articleCanContinue && $articleTotal > 0)
                <a id="ag-side-link" href="{{ $articleNextUrl }}" class="ag-side-button w-full rounded-2xl bg-slate-200 px-4 py-3 text-sm font-extrabold text-slate-400 pointer-events-none" aria-disabled="true" tabindex="-1">Selesaikan Materi (0/{{ $articleTotal }})</a>
            @else
                <button id="ag-side-disabled" type="button" class="ag-side-button w-full rounded-2xl bg-slate-200 px-4 py-3 text-sm font-bold text-slate-500" disabled>Selesaikan Materi (0/{{ $articleTotal }})</button>
            @endif
            @if($articleHasEvaluationStep && !$articleEvaluationPublished && auth()->user()?->role === 'guru')
                <p class="text-[11px] text-amber-700">Evaluasi {{ $articleEvaluationName }} belum diterbitkan. Buat atau terbitkan soal lewat Studio Konten Guru.</p>
            @elseif($articleHasEvaluationStep && $articleEvaluationPublished && !$articleEvaluationPlayable)
                <p class="text-[11px] text-amber-700">Evaluasi sudah terbit, tetapi halaman pengerjaan {{ $articleEvaluationName }} belum tersedia.</p>
            @endif
        </aside>
    </div>

    <script>
    (() => {
        if (window.__codepawthArticleLevelLoaded) return;
        window.__codepawthArticleLevelLoaded = true;

        const boot = () => {
            const slides = [...document.querySelectorAll('.ag-slide')];
            // Jangan mewarisi posisi scroll lama dari halaman sebelumnya.
            // Ini juga menghindari tab/awal kartu tertutup di bawah header.
            const pageScroller = document.getElementById('ag-lesson-panel')?.closest('main');
            if (pageScroller) pageScroller.scrollTop = 0;
            const total = slides.length;
            if (!total) return;
            const byId = id => document.getElementById(id);
            const currentNumber = byId('ag-current-index');
            const statsCount = byId('ag-progress-count');
            const percentText = byId('ag-progress-percent');
            const progressBar = byId('ag-progress-bar');
            const btnPrev = byId('ag-prev');
            const btnNext = byId('ag-next');
            const btnMark = byId('ag-mark');
            const btnMarkText = byId('ag-mark-text');
            const status = byId('ag-side-status');
            const sideTitle = byId('ag-side-title');
            const sideDesc = byId('ag-side-desc');
            const sideLink = byId('ag-side-link');
            const disabledButton = byId('ag-side-disabled');
            const sideMascot = byId('ag-side-mascot');
            const dots = byId('ag-dots');
            const key = 'codepawth-read-article-' + @json(auth()->id()) + '-' + @json($material->id);
            let viewed = new Set();
            let active = 0;
            const hasEvaluation = @json($articleHasEvaluationStep);
            const evaluationPublished = @json($articleEvaluationPublished);
            const evaluationSupported = @json($articleEvaluationPlayable);
            const evaluationName = @json($articleEvaluationName);
            const nextLevelExists = @json($articleHasNextLevel);
            const nextLevelPlayable = @json($articleNextLevelUrl !== null);
            const finalLabel = @json($articleNextLabel);
            const mascotHappy = @json(asset('images/mascot_cheers.png'));
            const mascotEvaluation = @json(asset('images/mascot_dashboard.png'));
            const mascotThink = @json(asset('images/mascot_think.png'));

            try {
                const previous = JSON.parse(sessionStorage.getItem(key) || '[]');
                if (Array.isArray(previous)) {
                    previous.forEach(index => {
                        if (Number.isInteger(index) && index >= 0 && index < total) viewed.add(index);
                    });
                }
            } catch (_) { /* Tampilkan progres sesi baru jika penyimpanan browser tidak tersedia. */ }

            const persist = () => {
                try { sessionStorage.setItem(key, JSON.stringify([...viewed])); } catch (_) {}
            };
            const complete = () => viewed.size === total;

            function paint() {
                slides.forEach((el, i) => { el.hidden = i !== active; });
                if (currentNumber) currentNumber.textContent = active + 1;
                if (statsCount) statsCount.textContent = viewed.size;
                const percentage = Math.round(viewed.size / total * 100);
                if (percentText) percentText.textContent = percentage + '%';
                if (progressBar) progressBar.style.width = percentage + '%';
                btnPrev.disabled = active === 0;
                btnNext.disabled = active === total - 1;
                btnMarkText.textContent = viewed.has(active)
                    ? (complete() ? 'Materi Selesai' : 'Sudah Dipelajari')
                    : (active === total - 1 ? 'Selesai Membaca' : 'Sudah Paham');
                btnMark.disabled = viewed.has(active);
                if (dots) {
                    dots.replaceChildren();
                    slides.forEach((_, i) => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.title = 'Bagian ' + (i + 1);
                        button.setAttribute('aria-label', 'Buka bagian ' + (i + 1));
                        button.className = 'w-2 h-2 rounded-full transition-all ' +
                            (i === active ? 'w-6 bg-blue-600' : (viewed.has(i) ? 'bg-emerald-400' : 'bg-slate-300'));
                        button.addEventListener('click', () => { active = i; paint(); });
                        dots.appendChild(button);
                    });
                }
                if (complete()) {
                    if (hasEvaluation) {
                        if (evaluationPublished && evaluationSupported) {
                            window.setIconText(status, 'check-circle', 'Evaluasi Siap!');
                            sideTitle.textContent = 'Siap menguji pemahamanmu?';
                            sideDesc.textContent = 'Selanjutnya: ' + evaluationName + '. Yuk, kerjakan evaluasi dari Guru!';
                        } else if (!evaluationPublished) {
                            window.setIconText(status, 'clock', 'Evaluasi Belum Diterbitkan');
                            sideTitle.textContent = 'Materi selesai!';
                            sideDesc.textContent = 'Tahap berikutnya adalah ' + evaluationName + '. Guru belum menerbitkan evaluasinya.';
                        } else {
                            window.setIconText(status, 'clock', 'Evaluasi Belum Bisa Dibuka');
                            sideTitle.textContent = 'Materi selesai!';
                            sideDesc.textContent = 'Tahap berikutnya adalah ' + evaluationName + ', tetapi halaman pengerjaannya belum tersedia.';
                        }
                    } else {
                        window.setIconText(status, 'check-circle', 'Materi Selesai!');
                        sideTitle.textContent = nextLevelExists ? 'Hebat! Lanjut ke level berikutnya?' : 'Hebat! Level ini selesai!';
                        sideDesc.textContent = nextLevelExists && !nextLevelPlayable
                            ? 'Level berikutnya belum tersedia untuk dikerjakan.'
                            : 'Kamu sudah menyelesaikan materi ini. Ayo lanjutkan petualanganmu!';
                    }
                    status.className = 'self-start inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-indigo-50 border border-indigo-100 text-indigo-600 text-xs font-bold';
                    if (sideMascot) sideMascot.src = hasEvaluation ? mascotEvaluation : mascotHappy;
                    if (sideLink) {
                        sideLink.textContent = finalLabel + ' →';
                        sideLink.className = 'ag-side-button w-full rounded-2xl bg-blue-600 hover:bg-blue-700 px-4 py-3 text-sm font-extrabold text-white shadow-md transition-all';
                        sideLink.setAttribute('aria-disabled', 'false');
                        sideLink.removeAttribute('tabindex');
                        if (hasEvaluation && evaluationPublished && evaluationSupported && typeof window.unlockMateriTab === 'function') {
                            window.unlockMateriTab('nav-tab-evaluasi', 'nav-tab-evaluasi-icon', evaluationName);
                        }
                    }
                    if (disabledButton) {
                        disabledButton.textContent = hasEvaluation
                            ? (!evaluationPublished ? 'Evaluasi Belum Diterbitkan' : 'Evaluasi Belum Bisa Dibuka')
                            : 'Belum Tersedia';
                    }
                } else {
                    window.setIconText(status, 'lock', 'Tahap Berikutnya Terkunci');
                    sideTitle.textContent = 'Siap untuk tahap berikutnya?';
                    sideDesc.textContent = 'Pelajari setiap bagian gambar dan penjelasan terlebih dahulu.';
                    if (sideMascot) sideMascot.src = hasEvaluation ? mascotEvaluation : mascotThink;
                    if (disabledButton) disabledButton.textContent = 'Selesaikan Materi (' + viewed.size + '/' + total + ')';
                    if (sideLink) {
                        sideLink.textContent = 'Selesaikan Materi (' + viewed.size + '/' + total + ')';
                        sideLink.className = 'ag-side-button w-full rounded-2xl bg-slate-200 px-4 py-3 text-sm font-extrabold text-slate-400 pointer-events-none';
                        sideLink.setAttribute('aria-disabled', 'true');
                        sideLink.setAttribute('tabindex', '-1');
                    }
                }
            }

            btnPrev.addEventListener('click', () => { if (active > 0) { active--; paint(); slides[active].scrollTop = 0; } });
            btnNext.addEventListener('click', () => { if (active < total - 1) { active++; paint(); slides[active].scrollTop = 0; } });
            btnMark.addEventListener('click', () => {
                viewed.add(active);
                persist();
                if (active < total - 1) active++;
                paint();
                slides[active].scrollTop = 0;
            });
            window.CLASS_LEARNING?.bindCompletion('ag-side-link',()=>complete());
            paint();
        };
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot, {once:true});
        else boot();
    })();
    </script>
@endsection