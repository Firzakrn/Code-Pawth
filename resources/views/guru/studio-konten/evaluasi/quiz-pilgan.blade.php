@extends('layouts.app')

@php
    $isEdit = isset($evaluation) && $evaluation !== null;
    $activeTemplate = $isEdit ? $evaluation->template : ($template ?? 'code_choice');
    abort_unless($activeTemplate === 'code_choice', 404);

    $setup = $isEdit ? ($evaluation->content['level_setup'] ?? []) : [];
    $currentMode = old('content_mode', $setup['content_mode'] ?? 'evaluation_only');
    $materialTemplate = old('material_template', $setup['material_template'] ?? 'flashcard');
    $classId = old('learning_class_id', $selectedClassId ?? ($evaluation?->learning_class_id ?? request('class_id', '')));
    $levelId = old('learning_level_id', $selectedLevelId ?? ($evaluation?->learning_level_id ?? request('learning_level_id', '')));
    $placement = old('level_mode', $levelId ? 'existing' : 'new');
    $sourceMaterial = $sourceMaterial ?? null;
    if ($sourceMaterial) {
        $currentMode = 'evaluation_material';
        $materialTemplate = $sourceMaterial->type;
        $classId = $sourceMaterial->learning_class_id;
        $levelId = $sourceMaterial->learning_level_id;
        $placement = 'existing';
    }
    if ($sourceMaterial?->visibility === 'public' || $evaluation?->visibility === 'public' || old('public_target') === 'public') { $classId = 'public'; $placement = 'new'; }
    $selectedJenjang = $sourceMaterial?->level ?? old('level', $evaluation?->level ?? 'SMP');
    $initialQuestions = old('questions', $evaluation?->content['questions'] ?? [
        [
            'type' => 'single_choice',
            'prompt' => '',
            'options' => ['', '', '', ''],
            'correct_answers' => ['0'],
            'explanation' => '',
            'mascot' => 'mascot_think.png',
            'points' => 10,
            'model_answer' => '',
        ],
    ]);
@endphp

@section('title', ($isEdit ? 'Edit' : 'Buat') . ' Quiz Pemrograman — CodePawth')

@section('content')
<div class="relative min-h-full w-full overflow-x-hidden bg-gradient-to-br from-[#f0f7ff] via-[#e9f2ff] to-[#dfeaff] pb-12">
    <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-white/50"></div>
        <div class="absolute top-96 -left-28 w-80 h-80 rounded-full bg-blue-200/25"></div>
    </div>

    <div class="relative z-10 w-full max-w-7xl mx-auto px-4 sm:px-8 py-7 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('guru.studio') }}" class="inline-flex items-center gap-2 text-blue-600 font-bold hover:text-blue-800">← Studio Konten</a>
            <span class="rounded-full bg-white border border-blue-100 px-4 py-2 text-xs font-extrabold text-blue-600">Studio Konten Guru · Evaluasi</span>
        </div>

        <header class="bg-white/95 border border-white rounded-3xl p-6 sm:p-8 shadow-soft-card flex items-center gap-4 sm:gap-6">
            <img src="{{ asset('images/mascot_card.png') }}" alt="Maskot CodePawth" class="h-20 w-20 sm:h-28 sm:w-28 object-contain shrink-0">
            <div class="min-w-0">
                <div class="text-xs uppercase tracking-widest font-extrabold text-blue-600 mb-2">Template Evaluasi</div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $isEdit ? 'Edit' : 'Buat' }} Quiz Pemrograman</h1>
                <p class="text-sm sm:text-base text-slate-500 mt-2">Seperti Quizizz: soal dengan maskot, jawaban A–D, pilihan banyak, benar/salah, dan uraian.</p>
            </div>
        </header>

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-700" role="alert">
                <p class="font-extrabold mb-1">Ada data yang perlu diperiksa:</p>
                <ul class="list-disc pl-5 space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-bold text-emerald-700">{{ session('success') }}</div>
        @endif

        <form id="cp-quiz-form" method="POST" action="{{ $isEdit ? route('guru.evaluasi.update', $evaluation) : route('guru.evaluasi.store') }}" class="space-y-6">
            @csrf
            @if($sourceMaterial)
                <input type="hidden" name="source_material_id" value="{{ $sourceMaterial->id }}">
                <div class="rounded-2xl border border-blue-200 bg-blue-50 px-5 py-4 text-sm text-blue-800">
                    <strong>Materi tersambung: {{ $sourceMaterial->title }}</strong>
                    <p class="mt-1">Kelas, jenjang, jenis materi, dan level mengikuti materi ini. Simpan sebagai Draft untuk melanjutkan nanti, atau pilih Terbitkan untuk menerbitkan materi dan evaluasi bersama.</p>
                </div>
            @endif
            @if($isEdit) @method('PUT') @endif
            <input type="hidden" name="template" value="code_choice">
            <div id="cp-quiz-payload"></div>

            <section class="bg-white/95 border border-white rounded-3xl shadow-soft-card p-5 sm:p-8 space-y-5">
                <div class="flex items-center gap-3">
                    <span class="w-11 h-11 rounded-2xl bg-blue-50 flex items-center justify-center text-blue-600 text-2xl">▤</span>
                    <div><h2 class="text-xl font-extrabold text-slate-900">Informasi Quiz</h2><p class="text-sm text-slate-500">Atur nama, kelas, jenjang, dan standar kelulusan.</p></div>
                </div>
                <div><label for="quiz-title" class="block text-sm font-bold text-slate-700 mb-2">Judul Evaluasi</label><input id="quiz-title" name="title" value="{{ old('title', $evaluation?->title ?? '') }}" required maxlength="255" placeholder="Contoh: Quiz Dasar Pemrograman Python" class="w-full rounded-2xl bg-slate-50 border border-slate-200 px-4 py-3 text-slate-800 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"></div>
                <div class="grid sm:grid-cols-3 gap-4">
                    <div><label for="quiz-level" class="block text-sm font-bold text-slate-700 mb-2">Jenjang</label><select id="quiz-level" name="level" required class="w-full rounded-2xl bg-slate-50 border border-slate-200 px-4 py-3 text-slate-800">@foreach(['SD','SMP','SMA'] as $jenjang)<option value="{{ $jenjang }}" @selected($selectedJenjang === $jenjang)>{{ $jenjang }}</option>@endforeach</select></div>
                    <div><label for="quiz-class" class="block text-sm font-bold text-slate-700 mb-2">Target Publikasi</label><select id="quiz-class" name="learning_class_id" class="w-full rounded-2xl bg-slate-50 border border-slate-200 px-4 py-3 text-slate-800">@if(!$sourceMaterial?->learning_class_id && !$evaluation?->learning_class_id)<option value="public" @selected((string)$classId === 'public')>Publik — Belajar Mandiri (tanpa kelas)</option>@endif<option value="">Belum dipilih (Draft)</option>@foreach($classes as $kelas)<option value="{{ $kelas->id }}" @selected((string)$classId === (string)$kelas->id)>{{ $kelas->name }} ({{ $kelas->level }})</option>@endforeach</select></div>
                    <div><label for="quiz-pass" class="block text-sm font-bold text-slate-700 mb-2">Nilai Minimum Lulus</label><input id="quiz-pass" type="number" name="passing_score" min="0" max="100" required value="{{ old('passing_score', $evaluation?->passing_score ?? 80) }}" class="w-full rounded-2xl bg-slate-50 border border-slate-200 px-4 py-3 text-slate-800"></div>
                </div>
            </section>

            <section class="bg-white/95 border border-white rounded-3xl shadow-soft-card p-5 sm:p-8 space-y-4">
                <h2 class="text-xl font-extrabold text-slate-900">Isi Level Pembelajaran</h2>
                <p class="text-sm text-slate-500">Mulai dari evaluasi saja, atau gabungkan dengan materi. Untuk siswa urutannya selalu Materi → Evaluasi.</p>
                <div class="grid sm:grid-cols-2 gap-3">
                    <label class="flex items-start gap-3 rounded-2xl border-2 border-blue-100 bg-[#f6faff] p-4 cursor-pointer has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50"><input type="radio" name="content_mode" value="evaluation_only" @checked($currentMode === 'evaluation_only') class="accent-blue-600 mt-1"><span><strong class="block text-slate-900">Evaluasi Saja</strong><span class="text-xs text-slate-500">Siswa langsung mengerjakan Quiz.</span></span></label>
                    <label class="flex items-start gap-3 rounded-2xl border-2 border-blue-100 bg-[#f6faff] p-4 cursor-pointer has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50"><input type="radio" name="content_mode" value="evaluation_material" @checked($currentMode === 'evaluation_material') class="accent-blue-600 mt-1"><span><strong class="block text-slate-900">Evaluasi + Materi</strong><span class="text-xs text-slate-500">Siswa tetap belajar Materi dahulu.</span></span></label>
                </div>
                <div id="quiz-material-panel" class="hidden rounded-2xl bg-blue-50/80 border border-blue-100 p-4 space-y-2"><label for="quiz-material-template" class="block text-sm font-bold text-slate-700">Pilih Materi Pendamping</label><select id="quiz-material-template" name="material_template" class="w-full rounded-xl border border-blue-200 bg-white p-3 text-slate-800"><option value="flashcard" @selected($materialTemplate === 'flashcard')>Flashcard Interaktif</option><option value="foto" @selected($materialTemplate === 'foto')>Penjelasan dengan Gambar</option><option value="artikel" @selected($materialTemplate === 'artikel')>Artikel / Tulisan + Gambar</option><option value="coding" @selected($materialTemplate === 'coding')>Praktik Coding Python</option></select><p class="text-xs text-slate-600">Materi pendamping dibuat terpisah lalu ditempatkan pada level yang sama.</p></div>
            </section>

            <div class="grid lg:grid-cols-12 gap-5 items-start">
                <section class="lg:col-span-6 bg-white/95 border border-white rounded-3xl shadow-soft-card p-5 sm:p-6 space-y-4">
                    <div class="flex items-start justify-between gap-3 flex-wrap">
                        <div><h2 class="text-xl font-extrabold text-slate-900">Buat Soal Quiz</h2><p class="text-sm text-slate-500 mt-1">Tulis soal dan tandai jawaban yang benar.</p></div>
                        <span id="quiz-total" class="rounded-full bg-blue-50 text-blue-700 text-xs font-extrabold px-3 py-2">1 soal</span>
                    </div>
                    <div class="flex gap-2 overflow-x-auto pb-1" id="quiz-question-tabs" aria-label="Pilih soal"></div>
                    <div id="quiz-question-editor" class="space-y-4"></div>
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" id="quiz-add" class="rounded-2xl border-2 border-dashed border-blue-200 bg-[#f3f8ff] hover:bg-blue-50 px-3 py-3 text-blue-600 font-extrabold text-sm">＋ Tambah Soal</button>
                        <button type="button" id="quiz-remove" class="rounded-2xl border border-rose-200 bg-rose-50 hover:bg-rose-100 px-3 py-3 text-rose-600 font-bold text-sm">Hapus Soal Ini</button>
                    </div>
                    <p class="text-xs text-slate-500">Maksimal 50 soal. Tipe uraian memerlukan penilaian Guru secara manual.</p>
                </section>

                <section class="lg:col-span-6 bg-white/95 border border-white rounded-3xl shadow-soft-card p-5 sm:p-6 space-y-4 lg:sticky lg:top-4">
                    <div class="flex items-center justify-between gap-2"><div><div class="text-xs text-blue-600 font-extrabold uppercase tracking-wide">Live Preview Siswa</div><h2 class="text-xl font-extrabold text-slate-900 mt-1">Pratinjau Quiz</h2></div><span id="preview-type" class="bg-blue-50 text-blue-600 text-xs font-bold rounded-full px-3 py-2">Pilihan Ganda</span></div>
                    <div class="rounded-3xl overflow-hidden border border-blue-100 bg-[#eef5ff]">
                        <div class="bg-gradient-to-r from-[#eaf3ff] to-[#dfeaff] px-4 sm:px-5 py-4 flex items-start gap-2 justify-between min-h-36">
                            <div class="min-w-0 flex-1"><span id="preview-counter" class="text-xs font-extrabold text-blue-600">SOAL 1</span><h3 id="preview-prompt" class="font-extrabold text-slate-900 text-lg leading-relaxed whitespace-pre-wrap break-words mt-2">Pertanyaan kamu akan tampil di sini...</h3><span id="preview-points" class="block text-xs text-slate-500 font-semibold mt-3">10 poin</span></div>
                            <img id="preview-mascot" src="{{ asset('images/mascot_think.png') }}" alt="Maskot CodePawth" class="w-20 h-24 sm:w-28 sm:h-28 object-contain shrink-0">
                        </div>
                        <div id="quiz-answer-preview" class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-3 bg-white"></div>
                        <p id="preview-hint" class="px-4 pb-4 bg-white text-xs text-slate-500">Pilih satu jawaban.</p>
                    </div>
                    <button id="preview-check" type="button" class="w-full rounded-2xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-extrabold py-3">Uji Jawaban di Preview</button>
                    <p id="preview-result" class="hidden rounded-xl p-3 text-sm font-bold" role="status"></p>
                    <div class="flex items-center gap-2 rounded-2xl border border-blue-100 bg-[#f3f8ff] p-3"><img src="{{ asset('images/mascot_peek.png') }}" class="w-10 h-10 object-contain" alt=""><p class="text-xs text-slate-600">Ini hanya preview Guru. Penilaian dan penyimpanan jawaban siswa dibuat pada halaman ujian siswa nanti.</p></div>
                </section>
            </div>

            <section class="bg-white/95 border border-white rounded-3xl shadow-soft-card p-5 sm:p-8 space-y-4">
                <h2 class="text-xl font-extrabold text-slate-900">Penempatan Level dan Publikasi</h2>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div><label for="quiz-placement" class="block text-sm font-bold text-slate-700 mb-2">Penempatan Evaluasi</label><select name="level_mode" id="quiz-placement" class="w-full rounded-2xl bg-slate-50 border border-slate-200 px-4 py-3 text-slate-800"><option value="new" @selected($placement === 'new')>Buat Level Baru</option><option value="existing" @selected($placement === 'existing')>Pakai Level yang Sudah Ada</option><option value="unassigned" @selected($placement === 'unassigned')>Belum Ditempatkan (Draft)</option></select></div>
                    <div><label for="quiz-status" class="block text-sm font-bold text-slate-700 mb-2">Status Evaluasi</label><select name="status" id="quiz-status" class="w-full rounded-2xl bg-slate-50 border border-slate-200 px-4 py-3 text-slate-800"><option value="draft" @selected(old('status', $evaluation?->status ?? 'draft') === 'draft')>Simpan sebagai Draft</option><option value="published" @selected(old('status', $evaluation?->status ?? 'draft') === 'published')>Terbitkan</option></select></div>
                </div>
                <div id="quiz-new-level"><label for="quiz-new-title" class="block text-sm font-bold text-slate-700 mb-2">Nama Level Baru (opsional)</label><input id="quiz-new-title" name="new_level_title" value="{{ old('new_level_title', '') }}" maxlength="255" placeholder="Contoh: Dasar Pemrograman Python" class="w-full rounded-2xl bg-slate-50 border border-slate-200 px-4 py-3 text-slate-800"></div>
                <div id="quiz-existing-level" class="hidden"><label for="quiz-existing-select" class="block text-sm font-bold text-slate-700 mb-2">Pilih Level dalam Kelas</label><select name="learning_level_id" id="quiz-existing-select" class="w-full rounded-2xl bg-slate-50 border border-slate-200 px-4 py-3 text-slate-800"><option value="">Pilih level</option>@foreach($teacherLevelOptions as $existing)<option value="{{ $existing->id }}" data-class-id="{{ $existing->learning_class_id }}" @selected((string)$levelId === (string)$existing->id)>Level {{ $existing->position }} — {{ $existing->title }}</option>@endforeach</select></div>
                <p class="text-xs text-slate-500">Untuk Evaluasi + Materi, simpan sebagai Draft dahulu jika materi pendamping belum diterbitkan.</p>
                <div id="quiz-error" class="hidden rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700 font-bold" role="alert"></div>
                <div class="flex items-center justify-end flex-wrap gap-3 pt-2"><a href="{{ route('guru.studio') }}" class="rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 px-6 py-3 text-sm font-bold">Kembali</a><button type="submit" class="inline-flex items-center gap-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 text-sm font-extrabold shadow-lg shadow-blue-200"><x-icon name="save" class="h-4 w-4" /> Simpan Quiz</button></div>
            </section>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    if (window.__codepawthProgrammingQuizEditor) return;
    window.__codepawthProgrammingQuizEditor = true;

    const ready = () => {
        const form = document.getElementById('cp-quiz-form');
        if (!form) return;
        const $ = id => document.getElementById(id);
        const types = {
            single_choice: 'Pilihan Ganda (A–D)',
            multiple_choice: 'Beberapa Jawaban Benar',
            true_false: 'Benar / Salah',
            essay: 'Uraian',
        };
        const mascots = ['mascot_think.png', 'mascot_card.png', 'mascot_happy.png', 'mascot_run.png', 'mascot_what.png'];
        const mascotBase = @json(asset('images'));
        const initial = @json($initialQuestions);
        const defaults = () => ({
            type: 'single_choice', prompt: '', options: ['', '', '', ''], correct_answers: ['0'],
            model_answer: '', explanation: '', mascot: 'mascot_think.png', points: 10,
        });
        const normalize = q => {
            const d = defaults();
            if (!q || typeof q !== 'object') return d;
            return {
                type: Object.hasOwn(types, q.type) ? q.type : d.type,
                prompt: String(q.prompt ?? ''),
                options: Array.isArray(q.options) ? Array.from({length: 4}, (_,i) => String(q.options[i] ?? '')) : d.options,
                correct_answers: Array.isArray(q.correct_answers) ? q.correct_answers.map(String) : d.correct_answers,
                model_answer: String(q.model_answer ?? ''),
                explanation: String(q.explanation ?? ''),
                mascot: mascots.includes(q.mascot) ? q.mascot : d.mascot,
                points: Number(q.points ?? 10),
            };
        };
        const questions = Array.isArray(initial) && initial.length ? initial.slice(0, 50).map(normalize) : [defaults()];
        let active = 0;
        let previewAnswers = [];
        let essayDraft = '';

        const esc = v => String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
        const answerLetters = ['A','B','C','D'];
        const field = 'w-full rounded-xl border-2 border-blue-100 bg-white px-3 py-3 text-sm text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100';
        const activeQ = () => questions[active];

        function renderTabs() {
            $('quiz-question-tabs').replaceChildren();
            questions.forEach((q,i) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `shrink-0 rounded-xl px-4 py-2 text-sm font-extrabold transition-colors ${active === i ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-600 hover:bg-blue-100'}`;
                btn.textContent = `Soal ${i+1}`;
                btn.addEventListener('click', () => { active = i; previewAnswers = []; essayDraft = ''; render(); });
                $('quiz-question-tabs').append(btn);
            });
            $('quiz-total').textContent = `${questions.length} soal`;
            $('quiz-add').disabled = questions.length >= 50;
            $('quiz-remove').disabled = questions.length <= 1;
            $('quiz-add').classList.toggle('opacity-40', questions.length >= 50);
            $('quiz-remove').classList.toggle('opacity-40', questions.length <= 1);
        }

        function renderEditor() {
            const q = activeQ();
            const choiceFields = q.type === 'single_choice' || q.type === 'multiple_choice'
                ? `<div class="space-y-3"><p class="font-bold text-sm text-slate-700">Pilihan jawaban · isi A–D lalu tandai kuncinya</p>${q.options.map((val,i) => `<label class="flex items-center gap-3 border border-blue-100 bg-[#f7faff] rounded-2xl p-3"><input data-correct="${i}" type="${q.type === 'single_choice' ? 'radio' : 'checkbox'}" name="teacher-answers" value="${i}" ${q.correct_answers.includes(String(i)) ? 'checked' : ''} class="accent-blue-600 w-4 h-4 shrink-0"><span class="w-7 h-7 rounded-xl bg-blue-600 text-white font-extrabold text-xs flex items-center justify-center shrink-0">${answerLetters[i]}</span><input data-choice="${i}" value="${esc(val)}" maxlength="500" placeholder="Tulis jawaban ${answerLetters[i]}" class="${field} min-w-0"></label>`).join('')}</div>`
                : q.type === 'true_false'
                    ? `<div class="space-y-2"><p class="text-sm font-bold text-slate-700">Jawaban yang benar</p><div class="grid grid-cols-2 gap-3">${['Benar','Salah'].map((v,i) => `<label class="rounded-2xl bg-[#f7faff] border-2 border-blue-100 p-4 flex items-center gap-3 font-bold text-sm text-slate-700 cursor-pointer"><input name="teacher-answers" data-correct="${i}" type="radio" ${q.correct_answers.includes(String(i)) ? 'checked' : ''} class="accent-blue-600">${v}</label>`).join('')}</div></div>`
                    : `<div class="space-y-2"><label class="block font-bold text-sm text-slate-700">Contoh Jawaban / Pedoman Koreksi Guru</label><textarea data-field="model_answer" maxlength="10000" rows="4" class="${field}" placeholder="Tulis contoh jawaban yang diharapkan…">${esc(q.model_answer)}</textarea><p class="text-xs text-amber-700">Uraian tidak dinilai otomatis. Guru perlu memeriksa jawabannya.</p></div>`;
            $('quiz-question-editor').innerHTML = `
                <div class="rounded-2xl border border-blue-100 bg-[#f6faff] p-4 space-y-4">
                    <div><label class="block font-bold text-sm text-slate-700 mb-2">Jenis Pertanyaan</label><select data-field="type" class="${field}">${Object.entries(types).map(([k,v]) => `<option value="${k}" ${q.type === k ? 'selected' : ''}>${esc(v)}</option>`).join('')}</select></div>
                    <div><label class="block font-bold text-sm text-slate-700 mb-2">Pertanyaan</label><textarea data-field="prompt" maxlength="2000" rows="4" class="${field}" placeholder="Contoh: Apa hasil dari print(2 + 3)?">${esc(q.prompt)}</textarea></div>
                    <div class="grid grid-cols-2 gap-3"><div><label class="block font-bold text-sm text-slate-700 mb-2">Maskot di Samping Soal</label><select data-field="mascot" class="${field}">${mascots.map(m => `<option value="${m}" ${q.mascot === m ? 'selected' : ''}>${m.replace('.png','').replace('mascot_','').replace(/_/g,' ')}</option>`).join('')}</select></div><div><label class="block font-bold text-sm text-slate-700 mb-2">Bobot Poin</label><input data-field="points" type="number" min="1" max="100" value="${Number(q.points)}" class="${field}"></div></div>
                </div>
                ${choiceFields}
                <div><label class="block font-bold text-sm text-slate-700 mb-2">Pembahasan (opsional)</label><textarea data-field="explanation" maxlength="3000" rows="2" class="${field}" placeholder="Penjelasan yang bisa ditampilkan setelah siswa menjawab…">${esc(q.explanation)}</textarea></div>
                <p class="text-xs text-slate-500">Kunci jawaban disimpan untuk pemeriksaan; tidak ditampilkan kepada siswa sebelum menjawab.</p>
            `;
        }

        function renderPreview() {
            const q = activeQ();
            $('preview-type').textContent = types[q.type];
            $('preview-counter').textContent = `SOAL ${active+1} / ${questions.length}`;
            $('preview-prompt').textContent = q.prompt.trim() || 'Tuliskan pertanyaan pada editor di sebelah kiri…';
            $('preview-points').textContent = `${q.points || 10} poin`;
            $('preview-mascot').src = `${mascotBase}/${q.mascot}`;
            const target = $('quiz-answer-preview');
            target.replaceChildren();
            const isEssay = q.type === 'essay';
            target.className = isEssay ? 'p-4 bg-white' : 'p-4 grid grid-cols-1 sm:grid-cols-2 gap-3 bg-white';
            $('preview-result').classList.add('hidden');
            if (isEssay) {
                const textarea = document.createElement('textarea');
                textarea.rows = 5;
                textarea.placeholder = 'Di sini siswa akan mengetik jawaban uraian…';
                textarea.className = field;
                textarea.value = essayDraft;
                textarea.addEventListener('input', () => { essayDraft = textarea.value; });
                target.append(textarea);
                $('preview-hint').textContent = 'Soal uraian akan diperiksa oleh Guru.';
                $('preview-check').textContent = 'Lihat Status Uraian';
                return;
            }
            $('preview-check').textContent = 'Uji Jawaban di Preview';
            const values = q.type === 'true_false' ? ['Benar','Salah'] : q.options;
            values.forEach((value,i) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                const selected = previewAnswers.includes(String(i));
                btn.className = `min-h-16 rounded-2xl border-2 px-3 py-3 text-left flex items-start gap-3 transition-all ${selected ? 'border-blue-600 bg-blue-100' : 'border-blue-100 bg-[#f7faff] hover:border-blue-400'}`;
                const tag = document.createElement('span');
                tag.className = 'w-8 h-8 shrink-0 bg-blue-600 rounded-xl text-white font-extrabold flex items-center justify-center text-sm';
                if (q.type === 'true_false') {
                    tag.appendChild(window.createSvgIcon(i === 0 ? 'check' : 'x', 'h-3 w-3'));
                } else {
                    tag.textContent = answerLetters[i];
                }
                const text = document.createElement('span');
                text.className = 'font-semibold text-slate-800 text-sm break-words pt-1';
                text.textContent = value || `Pilihan ${answerLetters[i]}`;
                btn.append(tag,text);
                btn.addEventListener('click', () => {
                    const n = String(i);
                    if (q.type === 'multiple_choice') previewAnswers = selected ? previewAnswers.filter(v => v !== n) : [...previewAnswers,n];
                    else previewAnswers = [n];
                    renderPreview();
                });
                target.append(btn);
            });
            $('preview-hint').textContent = q.type === 'multiple_choice' ? 'Bisa memilih lebih dari satu jawaban.' : q.type === 'true_false' ? 'Pilih Benar atau Salah.' : 'Pilih satu jawaban A–D.';
        }

        function render() { renderTabs(); renderEditor(); renderPreview(); }
        const editor = $('quiz-question-editor');
        editor.addEventListener('input', e => {
            const el = e.target;
            if (el.dataset.field && el.dataset.field !== 'type') {
                activeQ()[el.dataset.field] = el.dataset.field === 'points' ? Number(el.value) : el.value;
                renderPreview();
            }
            if (el.dataset.choice !== undefined) { activeQ().options[Number(el.dataset.choice)] = el.value; renderPreview(); }
        });
        editor.addEventListener('change', e => {
            const el = e.target;
            if (el.dataset.field === 'type') {
                activeQ().type = el.value;
                activeQ().correct_answers = el.value === 'essay' ? [] : ['0'];
                previewAnswers = [];
                render();
            } else if (el.dataset.field === 'mascot') { activeQ().mascot = el.value; renderPreview(); }
            if (el.dataset.correct !== undefined) {
                const n = String(el.dataset.correct);
                activeQ().correct_answers = activeQ().type === 'multiple_choice'
                    ? Array.from(editor.querySelectorAll('[data-correct]:checked')).map(x => String(x.dataset.correct))
                    : [n];
            }
        });
        $('quiz-add').addEventListener('click', () => { if (questions.length >= 50) return; questions.push(defaults()); active = questions.length - 1; previewAnswers=[]; essayDraft=''; render(); });
        $('quiz-remove').addEventListener('click', () => { if (questions.length <= 1) return; questions.splice(active,1); active = Math.min(active,questions.length-1); previewAnswers=[]; essayDraft=''; render(); });
        $('preview-check').addEventListener('click', () => {
            const q = activeQ();
            const box = $('preview-result');
            box.classList.remove('hidden','bg-emerald-50','text-emerald-800','bg-rose-50','text-rose-800','bg-blue-50','text-blue-800');
            if (q.type === 'essay') {
                box.textContent = essayDraft.trim() ? 'Jawaban uraian sudah terisi. Penilaian harus dilakukan Guru.' : 'Coba isi jawaban uraian terlebih dahulu.';
                box.classList.add('bg-blue-50','text-blue-800');
                return;
            }
            if (!previewAnswers.length) { box.textContent = 'Pilih jawaban dahulu ya!'; box.classList.add('bg-rose-50','text-rose-800'); return; }
            const same = q.correct_answers.length === previewAnswers.length && q.correct_answers.every(v => previewAnswers.includes(String(v)));
            box.textContent = same ? `Benar! ${q.explanation || 'Jawaban kamu sesuai kunci Guru.'}` : `Belum tepat. ${q.explanation || 'Coba lagi, ya!'}`;
            box.classList.add(same ? 'bg-emerald-50' : 'bg-rose-50', same ? 'text-emerald-800' : 'text-rose-800');
        });

        function syncModes() {
            const combined = form.querySelector('[name="content_mode"]:checked')?.value === 'evaluation_material';
            $('quiz-material-panel').classList.toggle('hidden', !combined);
            $('quiz-material-template').disabled = !combined;
        }
        form.querySelectorAll('[name="content_mode"]').forEach(el => el.addEventListener('change', syncModes));
        const classSelect = $('quiz-class');
        const placementSelect = $('quiz-placement');
        const levelSelect = $('quiz-existing-select');
        const statusSelect = $('quiz-status');
        function syncPlacement() {
            const mode = placementSelect.value;
            $('quiz-new-level').classList.toggle('hidden', mode !== 'new');
            $('quiz-existing-level').classList.toggle('hidden', mode !== 'existing');
            for (const option of levelSelect.options) {
                if (!option.value) continue;
                option.hidden = option.dataset.classId !== classSelect.value;
                option.disabled = option.hidden;
            }
            if (levelSelect.selectedOptions[0]?.disabled) levelSelect.value = '';
            if (!classSelect.value && statusSelect.value === 'published') statusSelect.value = 'draft';
            if (classSelect.value !== 'public' && mode === 'unassigned' && statusSelect.value === 'published') statusSelect.value = 'draft';
        }
        [classSelect,placementSelect,statusSelect].forEach(el=>el.addEventListener('change',syncPlacement));

        function validate() {
            if (statusSelect.value === 'published') {
                if (!classSelect.value) return 'Untuk terbitkan evaluasi, pilih Target Publikasi.';
                if (classSelect.value !== 'public' && placementSelect.value === 'unassigned') return 'Evaluasi terbit wajib ditempatkan ke level.';
            }
            if (classSelect.value !== 'public' && placementSelect.value === 'existing' && !levelSelect.value) return 'Pilih Level yang Sudah Ada untuk kelas tersebut.';
            if (questions.length < 1 || questions.length > 50) return 'Jumlah soal harus 1 sampai 50.';
            if (statusSelect.value === 'draft') return '';
            for (let i=0; i<questions.length; i++) {
                const q=questions[i];
                if (!q.prompt.trim()) return `Pertanyaan soal ${i+1} belum diisi.`;
                if (!Number.isInteger(q.points) || q.points < 1 || q.points > 100) return `Bobot soal ${i+1} harus antara 1 sampai 100.`;
                if (['single_choice','multiple_choice'].includes(q.type) && q.options.some(x=>!x.trim())) return `Isi semua pilihan A–D pada soal ${i+1}.`;
                if (q.type !== 'essay' && (!q.correct_answers.length || q.correct_answers.some(x=>!['0','1','2','3'].includes(String(x))))) return `Pilih kunci jawaban soal ${i+1}.`;
                if (['single_choice','true_false'].includes(q.type) && q.correct_answers.length !== 1) return `Soal ${i+1} harus memiliki satu jawaban benar.`;
                if (q.type === 'multiple_choice' && q.correct_answers.length < 2) return `Soal ${i+1} perlu minimal dua jawaban benar.`;
                if (q.type === 'essay' && !q.model_answer.trim() && statusSelect.value === 'published') return `Isi pedoman koreksi untuk uraian pada soal ${i+1}.`;
            }
            return '';
        }
        form.addEventListener('submit', e => {
            const error = validate();
            $('quiz-error').classList.toggle('hidden', !error);
            $('quiz-error').textContent = error;
            if (error) { e.preventDefault(); $('quiz-error').scrollIntoView({behavior:'smooth',block:'center'}); return; }
            const payload = $('cp-quiz-payload');
            payload.replaceChildren();
            const add = (name,value) => { const input=document.createElement('input');input.type='hidden';input.name=name;input.value=String(value ?? '');payload.append(input); };
            questions.forEach((q,i)=>{
                const base=`questions[${i}]`;
                ['type','prompt','mascot','points','explanation','model_answer'].forEach(k=>add(`${base}[${k}]`,q[k]));
                if (q.type === 'single_choice' || q.type === 'multiple_choice') q.options.forEach((v,j)=>add(`${base}[options][${j}]`,v));
                if (q.type === 'true_false') ['Benar','Salah'].forEach((v,j)=>add(`${base}[options][${j}]`,v));
                q.correct_answers.forEach((v,j)=>add(`${base}[correct_answers][${j}]`,v));
            });
        });
        syncModes(); syncPlacement(); render();
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',ready,{once:true});
    else ready();
})();
</script>
@endpush

@if($sourceMaterial)
@push('scripts')
<script>
(() => {
    const lockLinkedFields = () => {
        const form = document.querySelector('input[name="source_material_id"]')?.form;
        if (!form) return;
        for (const name of ['level','learning_class_id','learning_level_id','level_mode','material_template','content_mode','new_level_title']) {
            form.querySelectorAll(`[name="${name}"]`).forEach(control => {
                const target = control.type === 'radio' ? (control.closest('label') || control) : control;
                target.inert = true;
                target.setAttribute('aria-disabled', 'true');
                target.classList.add('opacity-70');
                target.title = 'Mengikuti materi yang sudah disimpan';
            });
        }
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', lockLinkedFields, {once:true});
    else lockLinkedFields();
})();
</script>
@endpush
@endif

@include('guru.studio-konten.shared.arsip-publikasi-script')
