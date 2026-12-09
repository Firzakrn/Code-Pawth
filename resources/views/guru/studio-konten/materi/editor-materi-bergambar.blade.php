@extends('layouts.app')

@section('title', ($material ? 'Edit' : 'Buat') . ' Penjelasan dengan Gambar — CodePawth')

@php
    // Mendukung dua tipe yang sudah dikenal oleh TeacherMaterialController.
    $type = $type ?? $material?->type ?? 'artikel';
    abort_unless(in_array($type, ['artikel', 'foto'], true), 404);
    $isEdit = $material !== null;
    $isPhoto = $type === 'foto';
    $initialBlocks = old('blocks', $material?->content['blocks'] ?? []);
    $initialBlocks = is_array($initialBlocks) ? array_values($initialBlocks) : [];
    $selectedClassId = (string) old('learning_class_id', $material?->learning_class_id ?? request('class_id', ''));
    $selectedLevelId = (string) old('learning_level_id', $material?->learning_level_id ?? request('learning_level_id', ''));
    $selectedLevelMode = old('level_mode', $selectedLevelId !== '' ? 'existing' : 'new');
    $selectedContentMode = old('content_mode', data_get($material?->content, 'level_setup.content_mode', 'material_only'));
    $selectedEvalTemplate = old('evaluation_template', data_get($material?->content, 'level_setup.evaluation_template', 'matching'));

    // Kalau controller belum mengirim daftar level, editor tetap dapat menampilkannya.
    $availableLevels = $teacherLevelOptions ?? null;
    if ($availableLevels === null && \Illuminate\Support\Facades\Schema::hasTable('learning_levels')) {
        $availableLevels = \App\Models\LearningLevel::query()
            ->where('teacher_id', auth()->id())
            ->orderBy('learning_class_id')->orderBy('position')->get();
    }
    $availableLevels = collect($availableLevels ?? []);
@endphp

@section('content')
<div class="relative min-h-full w-full overflow-x-hidden bg-gradient-to-br from-[#edf6ff] via-[#f7faff] to-[#e6f1ff]">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="absolute -top-24 right-[-5rem] h-96 w-96 rounded-full bg-blue-200/30 blur-3xl"></div>
        <div class="absolute top-[45%] -left-40 h-96 w-96 rounded-full bg-indigo-200/30 blur-3xl"></div>
        <div class="absolute bottom-10 right-1/3 h-72 w-72 rounded-full bg-white/60 blur-3xl"></div>
    </div>

    <div class="relative z-10 mx-auto w-full max-w-7xl space-y-6 px-5 py-7 sm:px-8">
        <nav class="flex items-center gap-2 text-sm font-semibold text-slate-500">
            <a href="{{ route('guru.studio') }}" class="text-blue-600 hover:text-blue-700">← Studio Konten</a>
            <span>/</span>
            <span>Penjelasan dengan Gambar</span>
        </nav>

        <header class="relative flex flex-col items-start justify-between gap-4 overflow-hidden rounded-3xl border border-white bg-white/95 p-6 shadow-xl shadow-blue-100/35 sm:flex-row sm:items-center sm:p-8">
            <div class="relative z-10 max-w-2xl space-y-2">
                <div class="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50 px-3 py-1 text-xs font-extrabold text-blue-700">STUDIO KONTEN GURU · MATERI</div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $isEdit ? 'Edit' : 'Buat' }} <span class="text-blue-600">Penjelasan dengan Gambar</span></h1>
                <p class="max-w-xl text-sm leading-7 text-slate-500">Tuliskan materi dan unggah gambar pendukung untuk tiap bagian. Guru mengedit di kiri, melihat hasil siswa secara langsung di kanan.</p>
                @if($isEdit)
                    <a target="_blank" rel="noopener" href="{{ route('materi.kelas.show', $material) }}" class="inline-flex items-center gap-1 rounded-xl border border-blue-200 bg-blue-50 px-4 py-2 text-xs font-bold text-blue-700 hover:bg-blue-100">Lihat Tampilan Siswa <x-icon name="external-link" class="h-3.5 w-3.5" /></a>
                @endif
            </div>
            <img src="{{ asset('images/mascot_dashboard.png') }}" alt="Maskot CodePawth" class="relative z-10 h-32 w-36 object-contain sm:h-40 sm:w-44" onerror="this.style.display='none'">
        </header>

        @if($errors->any())
            <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-700">
                <p class="font-extrabold">Ada data yang belum sesuai:</p>
                <ul class="mt-2 list-inside list-disc space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @if(session('success'))
            <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-bold text-emerald-700">{{ session('success') }}</div>
        @endif

        <form id="gambarForm" method="POST" action="{{ $isEdit ? route('guru.materi.update', $material) : route('guru.materi.store') }}" enctype="multipart/form-data" class="grid items-start gap-6 lg:grid-cols-12">
            @csrf
            @if($isEdit) @method('PUT') @endif
            <input type="hidden" name="type" value="{{ $type }}">

            <div class="space-y-6 lg:col-span-7">
                <!-- Informasi materi -->
                <section class="rounded-3xl border border-white bg-white/95 p-6 shadow-lg shadow-blue-100/35 sm:p-8">
                    <div class="mb-5 flex items-center gap-3">
                        
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl border border-blue-100 bg-blue-50 overflow-hidden">
                            <img
                                src="{{ asset('images/mascot_card.png') }}"
                                alt="Maskot Materi CodePawth"
                                class="h-10 w-10 object-contain"
                            >
                        </div>
                        <div><h2 class="text-lg font-extrabold text-slate-900">Informasi Materi</h2><p class="text-xs text-slate-500">Nama materi dan tujuan pembelajaran.</p></div>
                    </div>
                    <div class="space-y-4">
                        <div>
                            <label for="pg-title" class="mb-1.5 block text-xs font-extrabold text-slate-700">Judul Materi</label>
                            <input id="pg-title" name="title" required maxlength="255" value="{{ old('title', $material?->title ?? '') }}" placeholder="Contoh: Memahami Simbol Flowchart" class="pg-input">
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="pg-level" class="mb-1.5 block text-xs font-extrabold text-slate-700">Jenjang</label>
                                <select id="pg-level" name="level" required class="pg-input">
                                    @foreach(['SD','SMP','SMA'] as $jenjang)
                                        <option value="{{ $jenjang }}" @selected(old('level', $material?->level ?? 'SD') === $jenjang)>{{ $jenjang }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="pg-class" class="mb-1.5 block text-xs font-extrabold text-slate-700">Target Publikasi</label>
                                <select id="pg-class" name="learning_class_id" class="pg-input">
                                    @if(!$material?->learning_class_id)
                                        <option value="public" @selected(old('public_target') === 'public' || old('learning_class_id', $material?->visibility === 'public' ? 'public' : '') === 'public')>Publik — Belajar Mandiri (tanpa kelas)</option>
                                    @endif
                                    <option value="">Belum memilih kelas</option>
                                    @foreach($classes as $class)
                                        <option value="{{ $class->id }}" data-jenjang="{{ $class->level }}" @selected($selectedClassId === (string) $class->id)>{{ $class->name }} ({{ $class->level }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="rounded-2xl border border-blue-100 bg-blue-50 p-3 text-xs leading-6 text-slate-600">Pilih kelas untuk materi khusus siswa kelas, atau Publik untuk pembelajaran mandiri.</div>
                    </div>
                </section>

                <!-- Bagian materi -->
                <section class="rounded-3xl border border-white bg-white/95 p-6 shadow-lg shadow-blue-100/35 sm:p-8">
                    <div class="mb-5 flex items-start justify-between gap-2">
                        <div class="flex items-center gap-3">
                            
                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl border border-blue-100 bg-blue-50 overflow-hidden">
                                <img
                                    src="{{ asset('images/mascot_loveya.png') }}"
                                    alt="Maskot Materi CodePawth"
                                    class="h-10 w-10 object-contain"
                                >
                            </div>
                            <div><h2 class="text-lg font-extrabold text-slate-900">Isi Penjelasan dengan Gambar</h2><p class="text-xs text-slate-500">Satu bagian berisi judul, gambar, dan penjelasan. Maksimal 20 bagian.</p></div>
                        </div>
                        <span id="pg-count" class="shrink-0 rounded-full bg-blue-50 px-3 py-1 text-xs font-extrabold text-blue-700">0 bagian</span>
                    </div>
                    <div id="pg-blocks" class="space-y-4"></div>
                    <button type="button" id="pg-add" class="mt-4 flex w-full items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-blue-200 bg-blue-50/70 px-4 py-4 text-sm font-extrabold text-blue-700 transition hover:border-blue-400 hover:bg-blue-100">＋ Tambah Bagian Materi</button>
                    <p class="mt-3 text-xs leading-6 text-slate-500">Format gambar: JPG, PNG, atau WebP, maksimal 4 MB per gambar. {{ $isPhoto ? 'Setiap bagian wajib memiliki gambar.' : 'Gambar boleh dikosongkan pada bagian tertentu.' }}</p>
                </section>

                <!-- Mode konten -->
                <section class="rounded-3xl border border-white bg-white/95 p-6 shadow-lg shadow-blue-100/35 sm:p-8">
                    <div class="mb-4 flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl border border-blue-100 bg-blue-50 overflow-hidden">
                        <img
                            src="{{ asset('images/mascot_think.png') }}"
                            alt="Maskot Materi CodePawth"
                            class="h-10 w-10 object-contain"
                        >
                    </div>
                    <div><h2 class="text-lg font-extrabold text-slate-900">Isi Level Pembelajaran</h2><p class="text-xs text-slate-500">Satu level berisi satu materi atau satu materi + satu evaluasi.</p></div></div>
                    <div class="grid gap-3">
                        <label class="pg-choice"><input type="radio" name="content_mode" value="material_only" @checked($selectedContentMode !== 'material_evaluation')><span><strong>Materi Saja</strong><small>Selesai membaca materi, siswa dapat lanjut level.</small></span></label>
                        <label class="pg-choice"><input type="radio" name="content_mode" value="material_evaluation" @checked($selectedContentMode === 'material_evaluation')><span><strong>Materi + Evaluasi</strong><small>Materi dibuka lebih dulu, baru evaluasi pada level yang sama.</small></span></label>
                    </div>
                    <div id="pg-eval-choices" class="mt-4 rounded-2xl border border-blue-100 bg-blue-50/60 p-4" hidden>
                        <p class="mb-3 text-xs font-extrabold text-slate-700">Pilih Template Evaluasi Pendamping</p>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach(['matching' => 'Mencocokkan Pasangan', 'code_choice' => 'Quiz Pemrograman', 'flowchart' => 'Flowchart + Preview Kode', 'coding_blocks' => 'Coding Blocks (belum tersedia)'] as $key => $label)
                                <label class="flex items-center gap-2 rounded-xl border border-blue-100 bg-white px-3 py-2 text-xs font-semibold text-slate-700">
                                    <input type="radio" name="evaluation_template" value="{{ $key }}" @checked($selectedEvalTemplate === $key) @disabled($key === 'coding_blocks')>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-3 text-[11px] leading-5 text-slate-500">Pilih kelas tujuan. Setelah Simpan Materi, kamu langsung masuk ke editor evaluasi pada level yang sama.</p>
                    </div>
                </section>

                <!-- Publikasi -->
                <section class="rounded-3xl border border-white bg-white/95 p-6 shadow-lg shadow-blue-100/35 sm:p-8">
                    <div class="mb-4 flex items-center gap-3">
                        
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl border border-blue-100 bg-blue-50 overflow-hidden">
                        <img
                            src="{{ asset('images/mascot_card.png') }}"
                            alt="Maskot Materi CodePawth"
                            class="h-10 w-10 object-contain"
                        >
                    </div>
                    <div><h2 class="text-lg font-extrabold text-slate-900">Pengaturan Publikasi</h2><p class="text-xs text-slate-500">Simpan sebagai Draft atau langsung terbitkan ke kelas.</p></div></div>
                    <label for="pg-status" class="mb-1.5 block text-xs font-extrabold text-slate-700">Status Materi</label>
                    <select id="pg-status" name="status" class="pg-input"><option value="draft" @selected(old('status', $material?->status ?? 'draft') === 'draft')>Simpan sebagai Draft</option><option value="published" @selected(old('status', $material?->status ?? 'draft') === 'published')>Terbitkan</option></select>
                    <div class="mt-6 flex flex-wrap justify-end gap-3"><a href="{{ route('guru.studio') }}" class="rounded-xl bg-slate-100 px-5 py-3 text-sm font-bold text-slate-600 hover:bg-slate-200">Kembali</a><button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-extrabold text-white shadow-lg shadow-blue-200/60 transition hover:bg-blue-700"><x-icon name="check" class="h-4 w-4" /> Simpan Materi</button></div>
                </section>
            </div>

            <!-- Preview kanan -->
            <aside class="lg:col-span-5 lg:sticky lg:top-5">
                <section class="overflow-hidden rounded-3xl border border-white bg-white/95 shadow-lg shadow-blue-100/35">
                    <div class="flex items-center gap-3 bg-gradient-to-r from-blue-50 via-sky-50 to-indigo-100 px-6 py-5">
                        <img src="{{ asset('images/mascot_think.png') }}" alt="Maskot pembelajaran" class="h-14 w-14 object-contain" onerror="this.style.display='none'">
                        <div><h2 class="text-base font-extrabold text-slate-900">Pratinjau Materi Siswa</h2><p class="text-xs text-slate-500">Langsung berubah mengikuti isian Guru.</p></div>
                    </div>
                    <div class="space-y-3 px-5 py-5">
                        <h3 id="pg-preview-title" class="text-lg font-extrabold text-slate-900">Judul Materi</h3>
                        <p id="pg-preview-meta" class="text-xs text-blue-600">SD · Materi</p>
                        <div id="pg-preview-items" class="max-h-[65vh] space-y-4 overflow-y-auto pr-1"></div>
                        <div class="flex items-start gap-2 rounded-xl border border-blue-100 bg-blue-50 p-3 text-xs text-slate-600"><img src="{{ asset('images/mascot_card.png') }}" alt="" class="h-9 w-9 object-contain"><p>Setelah siswa membaca semua bagian, lanjut ke evaluasi jika ada; jika tidak, level selesai.</p></div>
                    </div>
                </section>
            </aside>
        </form>
    </div>
</div>

<!-- Template aman: file/gambar lama ditaruh dalam input, bukan HTML yang disisipkan dari user -->
<template id="pg-block-template">
    <article class="pg-part rounded-2xl border border-blue-100 bg-[#f8fbff] p-4 sm:p-5">
        <div class="mb-4 flex items-center justify-between gap-2"><div class="flex items-center gap-2"><span class="pg-part-number rounded-full bg-blue-600 px-3 py-1 text-xs font-extrabold text-white">Bagian 1</span><span class="text-xs font-semibold text-slate-500">Judul + Gambar + Penjelasan</span></div><button type="button" class="pg-delete rounded-full border border-rose-100 bg-rose-50 px-3 py-1.5 text-xs font-extrabold text-rose-600 hover:bg-rose-100">Hapus</button></div>
        <div class="space-y-3">
            <div><label class="mb-1 block text-xs font-extrabold text-slate-700">Subjudul Bagian</label><input data-field="heading" required maxlength="255" class="pg-input" placeholder="Contoh: Mengenal simbol Decision"></div>
            <div><label class="mb-1 block text-xs font-extrabold text-slate-700">Penjelasan Materi</label><textarea data-field="body" required maxlength="10000" rows="5" class="pg-input resize-y" placeholder="Jelaskan konsep dengan bahasa yang mudah dipahami, boleh sertakan contoh..."></textarea></div>
            <div>
                <label class="mb-1 block text-xs font-extrabold text-slate-700">Unggah Gambar (JPG / PNG / WebP · maks. 4 MB)</label>
                <input data-field="image" type="file" accept="image/png,image/jpeg,image/webp" class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:font-extrabold file:text-blue-700">
                <input data-field="existing_image" type="hidden">
                <img data-upload-preview hidden alt="Gambar bagian" class="mt-2 max-h-44 w-full rounded-xl border border-blue-100 bg-white object-contain">
                <p data-upload-note class="mt-1 text-[11px] text-slate-500">Pilih gambar untuk menampilkan preview.</p>
            </div>
            <div><label class="mb-1 block text-xs font-extrabold text-slate-700">Keterangan Gambar (opsional)</label><input data-field="caption" maxlength="255" class="pg-input" placeholder="Contoh: Simbol belah ketupat pada flowchart"></div>
        </div>
    </article>
</template>
@endsection

@push('styles')
<style>
    .pg-input { display:block; width:100%; border:1px solid #e2e8f0; background:#f8fafc; border-radius:15px; padding:12px 14px; font-size:13px; font-weight:600; color:#334155; outline:none; transition:all .15s ease; }
    .pg-input:focus { border-color:#60a5fa; background:white; box-shadow:0 0 0 4px rgba(59,130,246,.09); }
    .pg-input::placeholder { color:#94a3b8; font-weight:400; }
    .pg-choice { display:flex; align-items:flex-start; gap:12px; padding:14px 16px; border:1px solid #e2e8f0; background:#f8fafc; border-radius:16px; cursor:pointer; }
    .pg-choice:has(input:checked) { border-color:#60a5fa; background:#eff6ff; }
    .pg-choice input { margin-top:4px; accent-color:#2563eb; }
    .pg-choice span { display:grid; gap:5px; }
    .pg-choice strong { color:#1e293b; font-size:13px; }
    .pg-choice small { color:#64748b; font-size:12px; line-height:1.6; }
    .pg-preview-item { border-radius:16px; border:1px solid #dbeafe; background:white; overflow:hidden; }
    .pg-preview-item h4 { font-weight:800; font-size:13px; color:#1e293b; margin-bottom:8px; }
    .pg-preview-item p { color:#64748b; white-space:pre-wrap; line-height:1.65; font-size:12px; overflow-wrap:anywhere; }
    .pg-preview-item img { width:100%; max-height:220px; object-fit:contain; border-radius:12px; background:#f8fafc; margin:9px 0; }
    [hidden] { display:none !important; }
</style>
@endpush

@push('scripts')
<script>
(() => {
    if (window.__cpGambarEditorReady) return;
    window.__cpGambarEditorReady = true;

    const data = @json($initialBlocks);
    const storageBase = @json(asset('storage'));
    const form = document.getElementById('gambarForm');
    const container = document.getElementById('pg-blocks');
    const template = document.getElementById('pg-block-template');
    const previewList = document.getElementById('pg-preview-items');
    const maxBlocks = 20;
    const requiresImage = @json($isPhoto);
    if (!form || !container || !template || !previewList) return;

    function field(part, name) { return part.querySelector(`[data-field="${name}"]`); }
    function plain(el, tag, value, cls = '') {
        const node = document.createElement(tag);
        node.textContent = value;
        if (cls) node.className = cls;
        el.appendChild(node);
        return node;
    }
    function renumber() {
        [...container.querySelectorAll('.pg-part')].forEach((part, index) => {
            part.querySelector('.pg-part-number').textContent = `Bagian ${index + 1}`;
            ['heading','body','image','existing_image','caption'].forEach(name => {
                field(part, name).name = `blocks[${index}][${name}]`;
            });
        });
        document.getElementById('pg-count').textContent = `${container.children.length} bagian`;
        document.getElementById('pg-add').disabled = container.children.length >= maxBlocks;
        document.getElementById('pg-add').classList.toggle('opacity-50', container.children.length >= maxBlocks);
    }
    function imgUrl(part) {
        const input = field(part,'image');
        if (input.files?.[0]) return part.dataset.objectUrl || '';
        const path = field(part,'existing_image').value;
        return path ? `${storageBase}/${path.replace(/^\/+/, '')}` : '';
    }
    function preview() {
        const title = document.getElementById('pg-title').value.trim();
        const jenjang = document.getElementById('pg-level').value;
        const selected = document.getElementById('pg-class').selectedOptions[0];
        document.getElementById('pg-preview-title').textContent = title || 'Judul Materi';
        document.getElementById('pg-preview-meta').textContent = `${jenjang} · ${selected?.value ? selected.textContent.trim() : 'Materi Draft'}`;
        previewList.replaceChildren();
        const parts = [...container.querySelectorAll('.pg-part')];
        if (!parts.length) { plain(previewList, 'p', 'Belum ada bagian materi.', 'text-sm text-slate-400'); return; }
        parts.forEach((part, i) => {
            const card = document.createElement('article');
            card.className = 'pg-preview-item p-4';
            plain(card, 'span', `BAGIAN ${i + 1}`, 'mb-2 inline-block rounded-full bg-blue-50 px-3 py-1 text-[10px] font-extrabold text-blue-700');
            plain(card, 'h4', field(part,'heading').value.trim() || 'Subjudul bagian');
            const url = imgUrl(part);
            if (url) { const img = document.createElement('img'); img.src = url; img.alt = field(part,'caption').value || 'Gambar materi'; card.appendChild(img); }
            plain(card, 'p', field(part,'body').value.trim() || 'Penjelasan akan tampil di sini.');
            if (field(part,'caption').value.trim()) plain(card, 'p', field(part,'caption').value.trim(), 'mt-2 text-center text-[11px] text-slate-400');
            previewList.appendChild(card);
        });
    }
    function addBlock(item = {}) {
        if (container.children.length >= maxBlocks) return;
        const part = template.content.firstElementChild.cloneNode(true);
        ['heading','body','caption','existing_image'].forEach(key => { field(part,key).value = item[key] || ''; });
        const img = part.querySelector('[data-upload-preview]');
        if (item.image || item.existing_image) {
            const path = item.existing_image || item.image;
            field(part,'existing_image').value = path;
            img.src = `${storageBase}/${String(path).replace(/^\/+/, '')}`;
            img.hidden = false;
            part.querySelector('[data-upload-note]').textContent = 'Gambar sebelumnya dipertahankan jika tidak memilih file baru.';
        }
        field(part,'image').addEventListener('change', (event) => {
            const file = event.target.files?.[0];
            if (part.dataset.objectUrl) URL.revokeObjectURL(part.dataset.objectUrl);
            delete part.dataset.objectUrl;
            if (file) {
                if (!['image/jpeg','image/png','image/webp'].includes(file.type) || file.size > 4 * 1024 * 1024) {
                    alert('Gunakan JPG, PNG, atau WebP maksimal 4 MB.');
                    event.target.value = '';
                } else {
                    part.dataset.objectUrl = URL.createObjectURL(file);
                    img.src = part.dataset.objectUrl;
                    img.hidden = false;
                    part.querySelector('[data-upload-note]').textContent = file.name;
                }
            } else {
                const old = field(part,'existing_image').value;
                img.hidden = !old;
                if (old) img.src = `${storageBase}/${old.replace(/^\/+/, '')}`;
            }
            preview();
        });
        part.querySelector('.pg-delete').addEventListener('click', () => {
            if (container.children.length <= 1) { alert('Minimal harus ada satu bagian materi.'); return; }
            if (part.dataset.objectUrl) URL.revokeObjectURL(part.dataset.objectUrl);
            part.remove(); renumber(); preview();
        });
        container.appendChild(part);
        renumber(); preview();
    }

    (Array.isArray(data) && data.length ? data : [{heading:'',body:'',caption:''}]).forEach(addBlock);
    document.getElementById('pg-add').addEventListener('click', () => addBlock());
    form.addEventListener('input', preview);
    form.addEventListener('change', preview);

    const classSelect = document.getElementById('pg-class');
    const levelSelect = document.getElementById('pg-existing-level');
    const levelMode = document.getElementById('pg-levelmode');
    const contentRadios = [...form.querySelectorAll('input[name="content_mode"]')];
    function syncMode() {
        const both = contentRadios.find(r=>r.checked)?.value === 'material_evaluation';
        document.getElementById('pg-eval-choices').hidden = !both;
        const chosen = form.querySelector('input[name="evaluation_template"]:checked');
        if (both && (!chosen || chosen.disabled)) { const first = form.querySelector('input[name="evaluation_template"]:not(:disabled)'); if(first) first.checked=true; }
        if (levelMode && levelSelect) {
        document.getElementById('pg-newlevel').hidden = levelMode.value !== 'new';
        document.getElementById('pg-existing').hidden = levelMode.value !== 'existing';
        let available = 0;
        [...levelSelect.options].forEach(opt => {
            if (!opt.value) return;
            const matching = !!classSelect.value && opt.dataset.classId === classSelect.value;
            opt.hidden = !matching;
            opt.disabled = !matching;
            if (matching) available++;
        });
        if (levelSelect.selectedOptions[0]?.disabled) levelSelect.value = '';
        document.getElementById('pg-empty-levels').hidden = available > 0;
        }
        classSelect.required = both || document.getElementById('pg-status').value === 'published';
        [...classSelect.options].forEach(opt => {
            if (!opt.value) return;
            const same = opt.value === 'public' || opt.dataset.jenjang === 'Umum' || opt.dataset.jenjang === document.getElementById('pg-level').value;
            opt.hidden = !same; opt.disabled = !same;
        });
        if (classSelect.selectedOptions[0]?.disabled) { classSelect.value = ''; syncMode(); }
    }
    contentRadios.forEach(r => r.addEventListener('change', syncMode));
    levelMode?.addEventListener('change', syncMode);
    document.getElementById('pg-status').addEventListener('change', syncMode);
    classSelect.addEventListener('change', syncMode);
    document.getElementById('pg-level').addEventListener('change', syncMode);
    syncMode(); preview();

    form.addEventListener('submit', event => {
        if (!container.children.length) { event.preventDefault(); alert('Tambahkan minimal satu bagian materi.'); return; }
        if (requiresImage) {
            const missing = [...container.querySelectorAll('.pg-part')].some(part => !field(part,'existing_image').value && !field(part,'image').files?.length);
            if (missing) { event.preventDefault(); alert('Setiap bagian Foto harus mempunyai gambar.'); return; }
        }
        if (classSelect.value !== 'public' && document.getElementById('pg-status').value === 'published' && (!classSelect.value || levelMode?.value === 'unassigned')) {
            event.preventDefault(); alert('Pilih kelas dan penempatan level sebelum menerbitkan materi.'); return;
        }
        if (classSelect.value !== 'public' && levelMode?.value === 'existing' && !levelSelect?.value) { event.preventDefault(); alert('Pilih level yang sudah ada.'); }
    });
})();
</script>
@endpush

@include('guru.studio-konten.shared.arsip-publikasi-script')
