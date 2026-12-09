@extends('layouts.app')

@php
    $isEdit = isset($evaluation) && $evaluation !== null;
    $activeTemplate = $isEdit ? $evaluation->template : ($template ?? 'matching');
    abort_unless($activeTemplate === 'matching', 404);

    $setup = $isEdit ? ($evaluation->content['level_setup'] ?? []) : [];
    $currentMode = old('content_mode', $setup['content_mode'] ?? 'evaluation_only');
    $materialTemplate = old('material_template', $setup['material_template'] ?? 'flashcard');
    $classId = old('learning_class_id', $selectedClassId ?? ($evaluation?->learning_class_id ?? ''));
    $levelId = old('learning_level_id', $selectedLevelId ?? ($evaluation?->learning_level_id ?? ''));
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
    $initialPairs = old('questions', $evaluation?->content['questions'] ?? [
        ['left' => '', 'right' => ''],
        ['left' => '', 'right' => ''],
    ]);
@endphp

@section('title', ($isEdit ? 'Edit' : 'Buat') . ' Evaluasi Mencocokkan — CodePawth')

@section('content')
<div class="relative min-h-full w-full overflow-x-hidden bg-gradient-to-br from-[#f0f7ff] via-[#eaf3ff] to-[#dfeaff] pb-12">
    <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -top-24 -right-20 w-96 h-96 rounded-full bg-white/50"></div>
        <div class="absolute top-80 -left-36 w-80 h-80 rounded-full bg-blue-200/30"></div>
        <div class="absolute bottom-0 right-1/4 w-96 h-64 rounded-full bg-white/40"></div>
    </div>

    <div class="relative z-10 max-w-7xl mx-auto px-5 sm:px-8 py-7 space-y-6">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <a href="{{ route('guru.studio') }}" class="inline-flex items-center gap-2 text-blue-600 font-bold hover:text-blue-800">← Studio Konten</a>
            <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white border border-blue-100 text-xs font-bold text-blue-600"><x-icon name="puzzle" class="h-4 w-4" /> Template Evaluasi Guru</span>
        </div>

        <header class="bg-white/95 border border-white rounded-3xl p-6 sm:p-9 shadow-soft-card flex items-center gap-5">
            <img src="{{ asset('images/mascot_card.png') }}" alt="Maskot CodePawth" class="h-20 w-20 sm:h-28 sm:w-28 object-contain shrink-0">
            <div>
                <p class="text-xs font-extrabold tracking-wide uppercase text-blue-600 mb-2">Studio Konten Guru · Evaluasi</p>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $isEdit ? 'Edit' : 'Buat' }} Mencocokkan Pasangan</h1>
                <p class="text-slate-500 mt-2 text-sm sm:text-base">Guru menulis pasangan pada kotak kiri dan kanan. Siswa nanti mencocokkan jawabannya.</p>
            </div>
        </header>

        @if ($errors->any())
            <div class="bg-rose-50 border border-rose-200 rounded-2xl px-5 py-4 text-sm text-rose-700" role="alert">
                <p class="font-extrabold mb-1">Ada data yang perlu diperbaiki:</p>
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('success'))
            <p class="bg-emerald-50 border border-emerald-200 rounded-2xl px-5 py-4 text-sm font-bold text-emerald-700">{{ session('success') }}</p>
        @endif

        <form id="matching-form" method="POST" action="{{ $isEdit ? route('guru.evaluasi.update', $evaluation) : route('guru.evaluasi.store') }}" class="space-y-6">
            @csrf
            @if($sourceMaterial)
                <input type="hidden" name="source_material_id" value="{{ $sourceMaterial->id }}">
                <div class="rounded-2xl border border-blue-200 bg-blue-50 px-5 py-4 text-sm text-blue-800">
                    <strong>Materi tersambung: {{ $sourceMaterial->title }}</strong>
                    <p class="mt-1">Kelas, jenjang, jenis materi, dan level mengikuti materi ini. Simpan sebagai Draft untuk melanjutkan nanti, atau pilih Terbitkan untuk menerbitkan materi dan evaluasi bersama.</p>
                </div>
            @endif
            @if ($isEdit) @method('PUT') @endif
            <input type="hidden" name="template" value="matching">

            <section class="bg-white/95 rounded-3xl border border-white shadow-soft-card p-6 sm:p-8 space-y-5">
                <div class="flex items-center gap-3 mb-2">
                    <span class="bg-blue-50 rounded-2xl p-3 text-blue-600 text-xl">▤</span>
                    <div>
                        <h2 class="text-xl font-extrabold text-slate-900">Informasi Evaluasi</h2>
                        <p class="text-sm text-slate-500">Atur judul, kelas, jenjang, dan nilai kelulusan.</p>
                    </div>
                </div>
                <div>
                    <label for="ev-title" class="block text-sm font-bold text-slate-700 mb-2">Judul Evaluasi</label>
                    <input id="ev-title" name="title" required maxlength="255" value="{{ old('title', $evaluation?->title ?? '') }}" placeholder="Contoh: Mencocokkan Perintah Python" class="w-full rounded-2xl bg-slate-50 border border-slate-200 p-4 text-slate-800 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                </div>
                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <label for="ev-level" class="block text-sm font-bold text-slate-700 mb-2">Jenjang</label>
                        <select name="level" id="ev-level" required class="w-full rounded-2xl bg-slate-50 border border-slate-200 p-4 text-slate-800">
                            @foreach (['SD','SMP','SMA'] as $jenjang)
                                <option value="{{ $jenjang }}" @selected($selectedJenjang === $jenjang)>{{ $jenjang }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ev-class" class="block text-sm font-bold text-slate-700 mb-2">Target Publikasi</label>
                        <select name="learning_class_id" id="ev-class" class="w-full rounded-2xl bg-slate-50 border border-slate-200 p-4 text-slate-800">@if(!$sourceMaterial?->learning_class_id && !$evaluation?->learning_class_id)<option value="public" @selected((string)$classId === 'public')>Publik — Belajar Mandiri (tanpa kelas)</option>@endif
                            <option value="">Belum memilih kelas (Draft)</option>
                            @foreach ($classes as $kelas)
                                <option value="{{ $kelas->id }}" @selected((string)$classId === (string)$kelas->id)>{{ $kelas->name }} ({{ $kelas->level }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ev-pass" class="block text-sm font-bold text-slate-700 mb-2">Nilai Minimum Lulus</label>
                        <input type="number" id="ev-pass" name="passing_score" value="{{ old('passing_score', $evaluation?->passing_score ?? 80) }}" min="0" max="100" required class="w-full rounded-2xl bg-slate-50 border border-slate-200 p-4 text-slate-800">
                    </div>
                </div>
            </section>

            <section class="bg-white/95 rounded-3xl border border-white shadow-soft-card p-6 sm:p-8 space-y-4">
                <h2 class="text-xl font-extrabold text-slate-900">Mode Pembelajaran</h2>
                <p class="text-sm text-slate-500">Evaluasi bisa berdiri sendiri atau digabung dengan materi di level yang sama.</p>
                <div class="grid sm:grid-cols-2 gap-3">
                    <label class="flex items-start gap-3 rounded-2xl border-2 border-blue-100 bg-[#f6faff] p-4 cursor-pointer has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
                        <input type="radio" name="content_mode" value="evaluation_only" @checked($currentMode === 'evaluation_only') class="mt-1 accent-blue-600">
                        <span><strong class="block text-slate-900">Evaluasi Saja</strong><small class="text-slate-500">Siswa langsung mengerjakan evaluasi.</small></span>
                    </label>
                    <label class="flex items-start gap-3 rounded-2xl border-2 border-blue-100 bg-[#f6faff] p-4 cursor-pointer has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
                        <input type="radio" name="content_mode" value="evaluation_material" @checked($currentMode === 'evaluation_material') class="mt-1 accent-blue-600">
                        <span><strong class="block text-slate-900">Evaluasi + Materi</strong><small class="text-slate-500">Di siswa tetap Materi → Evaluasi.</small></span>
                    </label>
                </div>
                <div id="ev-material-panel" class="hidden border border-blue-100 bg-blue-50/80 rounded-2xl p-4 space-y-2">
                    <label for="ev-material-template" class="block text-sm font-bold text-slate-700">Pilih Template Materi Pendamping</label>
                    <select name="material_template" id="ev-material-template" class="w-full rounded-xl bg-white border border-blue-200 p-3 text-slate-800">
                        <option value="flashcard" @selected($materialTemplate === 'flashcard')>Flashcard Interaktif</option>
                        <option value="foto" @selected($materialTemplate === 'foto')>Penjelasan dengan Gambar</option><option value="artikel" @selected($materialTemplate === 'artikel')>Artikel / Tulisan + Gambar</option>
                        <option value="coding" @selected($materialTemplate === 'coding')>Praktik Coding Python</option>
                    </select>
                    <p class="text-xs text-slate-600">Template ini dicatat sebagai pilihan. Materi pendamping tetap harus dibuat/diterbitkan pada level yang sama.</p>
                </div>
            </section>

            <section class="bg-white/95 rounded-3xl border border-white shadow-soft-card p-6 sm:p-8 space-y-4">
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <div>
                        <h2 class="text-xl font-extrabold text-slate-900">Susun Pasangan Soal</h2>
                        <p class="text-sm text-slate-500 mt-1">Isi kedua kotak dalam setiap baris sebagai pasangan jawaban yang benar.</p>
                    </div>
                    <span id="pair-total" class="px-3 py-1.5 rounded-full bg-blue-50 text-blue-700 text-sm font-extrabold">2 pasangan</span>
                </div>
                <div class="grid grid-cols-[1fr_1fr] gap-3 text-xs sm:text-sm font-extrabold text-blue-700 uppercase tracking-wide px-1">
                    <div>Domain · Kotak Kiri</div>
                    <div>Kodomain · Kotak Kanan</div>
                </div>
                <div id="teacher-pairs" class="space-y-3"></div>
                <button id="add-pair-btn" type="button" class="w-full rounded-2xl bg-[#f3f8ff] hover:bg-blue-50 border-2 border-dashed border-blue-200 hover:border-blue-400 px-4 py-4 text-blue-600 font-extrabold transition-colors">＋ Tambah Pasangan</button>
                <p class="text-xs text-slate-500">Minimal 2 pasangan, maksimal 50 pasangan. Pasangan kanan akan diacak di tampilan siswa.</p>
            </section>

            <section class="bg-white/95 rounded-3xl border border-white shadow-soft-card p-6 sm:p-8 space-y-4">
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <div>
                        <h2 class="text-xl font-extrabold text-slate-900">Live Preview Siswa</h2>
                        <p class="text-sm text-slate-500">Contoh tampilan latihan mencocokkan seperti evaluasi asli CodePawth.</p>
                    </div>
                    <button type="button" id="shuffle-preview-btn" class="rounded-full px-4 py-2 bg-blue-50 border border-blue-200 text-blue-600 text-sm font-bold hover:bg-blue-100">⟳ Acak Jawaban Kanan</button>
                </div>
                <div class="rounded-3xl bg-[#f5f9ff] border border-blue-100 p-4 sm:p-6">
                    <div class="grid grid-cols-2 gap-4 sm:gap-8 mb-3 text-xs font-extrabold tracking-wide uppercase">
                        <div class="text-blue-600">Domain (Kiri)</div>
                        <div class="text-indigo-600">Kodomain (Kanan)</div>
                    </div>
                    <div class="grid grid-cols-2 gap-4 sm:gap-8">
                        <div id="left-preview" class="space-y-3"></div>
                        <div id="right-preview" class="space-y-3"></div>
                    </div>
                </div>
                <div class="flex items-center gap-2 text-xs text-slate-500"><img src="{{ asset('images/mascot_peek.png') }}" alt="" class="h-10 w-10 object-contain">Saat ujian, siswa menghubungkan kiri dan kanan; pratinjau Guru tidak membocorkan kunci.</div>
            </section>

            <section class="bg-white/95 rounded-3xl border border-white shadow-soft-card p-6 sm:p-8 space-y-4">
                <h2 class="text-xl font-extrabold text-slate-900">Penempatan Level dan Publikasi</h2>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="ev-level-mode" class="block text-sm font-bold text-slate-700 mb-2">Penempatan Evaluasi</label>
                        <select name="level_mode" id="ev-level-mode" class="w-full rounded-2xl bg-slate-50 border border-slate-200 p-4 text-slate-800">
                            <option value="new" @selected($placement === 'new')>Buat Level Baru</option>
                            <option value="existing" @selected($placement === 'existing')>Pakai Level yang Sudah Ada</option>
                            <option value="unassigned" @selected($placement === 'unassigned')>Belum Ditempatkan (Draft)</option>
                        </select>
                    </div>
                    <div>
                        <label for="ev-status" class="block text-sm font-bold text-slate-700 mb-2">Status Evaluasi</label>
                        <select name="status" id="ev-status" class="w-full rounded-2xl bg-slate-50 border border-slate-200 p-4 text-slate-800">
                            <option value="draft" @selected(old('status', $evaluation?->status ?? 'draft') === 'draft')>Simpan sebagai Draft</option>
                            <option value="published" @selected(old('status', $evaluation?->status ?? 'draft') === 'published')>Terbitkan</option>
                        </select>
                    </div>
                </div>
                <div id="ev-new-level-panel">
                    <label for="ev-new-level-title" class="block text-sm font-bold text-slate-700 mb-2">Nama Level Baru (opsional)</label>
                    <input name="new_level_title" id="ev-new-level-title" value="{{ old('new_level_title') }}" placeholder="Contoh: Mengenal Python" maxlength="255" class="w-full rounded-2xl bg-slate-50 border border-slate-200 p-4 text-slate-800">
                </div>
                <div id="ev-existing-level-panel" class="hidden">
                    <label for="ev-existing-level" class="block text-sm font-bold text-slate-700 mb-2">Pilih Level pada Target Publikasi</label>
                    <select name="learning_level_id" id="ev-existing-level" class="w-full rounded-2xl bg-slate-50 border border-slate-200 p-4 text-slate-800">
                        <option value="">Pilih level</option>
                        @foreach ($teacherLevelOptions as $existing)
                            <option data-class-id="{{ $existing->learning_class_id }}" value="{{ $existing->id }}" @selected((string) $levelId === (string) $existing->id)>Level {{ $existing->position }} — {{ $existing->title }}</option>
                        @endforeach
                    </select>
                </div>
                <p id="eval-form-note" class="text-xs text-slate-500">Kalau ingin membuat evaluasi terlebih dahulu lalu menambahkan materi, simpan sebagai Draft.</p>
                <div class="flex flex-wrap justify-end items-center gap-3 pt-3">
                    <a href="{{ route('guru.studio') }}" class="rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 px-6 py-3 text-sm font-bold">Kembali</a>
                    <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 text-sm font-extrabold shadow-lg shadow-blue-200"><x-icon name="save" class="h-4 w-4" /> Simpan Evaluasi</button>
                </div>
            </section>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('matching-form');
    if (!form) return;

    const container = document.getElementById('teacher-pairs');
    const leftPreview = document.getElementById('left-preview');
    const rightPreview = document.getElementById('right-preview');
    const total = document.getElementById('pair-total');
    const addBtn = document.getElementById('add-pair-btn');
    const classSelect = document.getElementById('ev-class');
    const modeSelect = document.getElementById('ev-level-mode');
    const levelSelect = document.getElementById('ev-existing-level');
    const statusSelect = document.getElementById('ev-status');
    const materialPanel = document.getElementById('ev-material-panel');
    const materialTemplate = document.getElementById('ev-material-template');

    const initial = @json($initialPairs);
    let pairs = Array.isArray(initial)
        ? initial.map(p => ({ left: String(p?.left ?? ''), right: String(p?.right ?? '') })).slice(0, 50)
        : [];
    while (pairs.length < 2) pairs.push({ left: '', right: '' });

    let shuffledIndices = [];
    const shuffle = () => {
        shuffledIndices = pairs.map((_, i) => i);
        for (let i = shuffledIndices.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [shuffledIndices[i], shuffledIndices[j]] = [shuffledIndices[j], shuffledIndices[i]];
        }
    };

    function makeInput(value, index, side) {
        const input = document.createElement('textarea');
        input.name = `questions[${index}][${side}]`;
        input.rows = 2;
        input.maxLength = 500;
        input.value = value;
        input.placeholder = side === 'left' ? 'Contoh: print()' : 'Contoh: Menampilkan output ke layar';
        input.dataset.index = String(index);
        input.dataset.side = side;
        input.setAttribute('aria-label', `${side === 'left' ? 'Domain' : 'Kodomain'} pasangan ${index + 1}`);
        input.className = 'block w-full rounded-xl border-2 border-blue-100 bg-white px-3 py-3 text-sm font-semibold text-slate-800 outline-none focus:border-blue-500 resize-y';
        return input;
    }

    function renderInputs() {
        container.replaceChildren();
        pairs.forEach((pair, index) => {
            const row = document.createElement('div');
            row.className = 'rounded-2xl border border-blue-100 bg-[#f6faff] p-3 sm:p-4';
            const heading = document.createElement('div');
            heading.className = 'flex justify-between items-center mb-3';
            const name = document.createElement('strong');
            name.className = 'text-xs text-blue-600 font-extrabold';
            name.textContent = `Pasangan ${index + 1}`;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.dataset.remove = String(index);
            remove.className = 'text-xs font-bold text-rose-500 hover:text-rose-700 disabled:opacity-40';
            remove.textContent = 'Hapus Pasangan';
            remove.disabled = pairs.length <= 2;
            heading.append(name, remove);
            const columns = document.createElement('div');
            columns.className = 'grid grid-cols-2 gap-3';
            columns.append(makeInput(pair.left, index, 'left'), makeInput(pair.right, index, 'right'));
            row.append(heading, columns);
            container.append(row);
        });
        total.textContent = `${pairs.length} pasangan`;
        addBtn.disabled = pairs.length >= 50;
        addBtn.classList.toggle('opacity-40', pairs.length >= 50);
        refreshPreview();
    }

    function makePreview(text, isRight) {
        const item = document.createElement('div');
        item.className = isRight
            ? 'min-h-16 flex items-center gap-3 rounded-2xl border-2 border-dashed border-blue-200 bg-white px-3 py-3'
            : 'min-h-16 flex items-center justify-between gap-3 rounded-2xl border-2 border-blue-100 bg-white px-3 py-3';
        const label = document.createElement('span');
        label.className = 'text-sm font-bold text-slate-700 break-words min-w-0';
        label.textContent = text.trim() || (isRight ? 'Jawaban kanan…' : 'Soal kiri…');
        const dot = document.createElement('span');
        dot.className = 'w-3.5 h-3.5 rounded-full bg-white border-2 border-blue-400 shrink-0';
        if (isRight) item.append(dot, label);
        else item.append(label, dot);
        return item;
    }

    function refreshPreview() {
        if (shuffledIndices.length !== pairs.length) shuffle();
        leftPreview.replaceChildren(...pairs.map(p => makePreview(p.left, false)));
        rightPreview.replaceChildren(...shuffledIndices.map(i => makePreview(pairs[i].right, true)));
    }

    container.addEventListener('input', e => {
        const input = e.target.closest('[data-index][data-side]');
        if (!input) return;
        const i = Number(input.dataset.index);
        const side = input.dataset.side;
        if (!pairs[i] || !['left', 'right'].includes(side)) return;
        pairs[i][side] = input.value;
        refreshPreview();
    });

    container.addEventListener('click', e => {
        const btn = e.target.closest('[data-remove]');
        if (!btn || pairs.length <= 2) return;
        pairs.splice(Number(btn.dataset.remove), 1);
        shuffle();
        renderInputs();
    });

    addBtn.addEventListener('click', () => {
        if (pairs.length >= 50) return;
        pairs.push({ left: '', right: '' });
        shuffle();
        renderInputs();
        container.lastElementChild?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });

    document.getElementById('shuffle-preview-btn').addEventListener('click', () => {
        shuffle();
        refreshPreview();
    });

    function toggleMode() {
        const selected = form.querySelector('[name="content_mode"]:checked')?.value;
        const combined = selected === 'evaluation_material';
        materialPanel.classList.toggle('hidden', !combined);
        materialTemplate.disabled = !combined;
    }
    form.querySelectorAll('[name="content_mode"]').forEach(r => r.addEventListener('change', toggleMode));

    function updateLevelOptions() {
        const classId = classSelect.value;
        for (const option of levelSelect.options) {
            if (!option.value) continue;
            option.hidden = option.dataset.classId !== classId;
            option.disabled = option.hidden;
        }
        if (levelSelect.selectedOptions[0]?.disabled) levelSelect.value = '';
    }

    function toggleLevelPlacement() {
        const mode = modeSelect.value;
        document.getElementById('ev-new-level-panel').classList.toggle('hidden', mode !== 'new');
        document.getElementById('ev-existing-level-panel').classList.toggle('hidden', mode !== 'existing');
        document.getElementById('ev-new-level-title').disabled = mode !== 'new';
        levelSelect.disabled = mode !== 'existing';
        if (mode === 'unassigned' && classSelect.value !== 'public') statusSelect.value = 'draft';
    }

    classSelect.addEventListener('change', updateLevelOptions);
    modeSelect.addEventListener('change', toggleLevelPlacement);
    statusSelect.addEventListener('change', () => {
        if (statusSelect.value === 'published' && modeSelect.value === 'unassigned') {
            modeSelect.value = 'new';
            toggleLevelPlacement();
        }
    });

    form.addEventListener('submit', e => {
        if (statusSelect.value !== 'published') return;
        if (pairs.some(p => !p.left.trim() || !p.right.trim())) {
            e.preventDefault();
            alert('Sebelum diterbitkan, semua kotak Domain dan Kodomain harus diisi.');
            return;
        }
        if (classSelect.value !== 'public' && (!classSelect.value || (modeSelect.value === 'existing' && !levelSelect.value))) {
            e.preventDefault();
            alert('Pilih kelas dan level tujuan sebelum menerbitkan evaluasi.');
            return;
        }
        if (classSelect.value !== 'public' && form.querySelector('[name="content_mode"]:checked')?.value === 'evaluation_material'
            && modeSelect.value === 'new') {
            e.preventDefault();
            alert('Simpan sebagai Draft dulu. Buat materi pendamping di level ini, lalu terbitkan evaluasinya.');
        }
    });

    shuffle();
    renderInputs();
    updateLevelOptions();
    toggleLevelPlacement();
    toggleMode();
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
