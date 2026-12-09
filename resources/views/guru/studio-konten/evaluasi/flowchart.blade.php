@extends('layouts.app')

@section('title', 'Evaluasi Flowchart — CodePawth')

@php
    $evaluation = $evaluation ?? null;
    $isEdit = $evaluation !== null;
    $activeTemplate = $isEdit ? $evaluation->template : ($template ?? 'flowchart');
    abort_unless($activeTemplate === 'flowchart', 404);
    $savedSetup = $evaluation?->content['level_setup'] ?? [];
    $currentMode = old('content_mode', $savedSetup['content_mode'] ?? 'evaluation_only');
    $materialTemplate = old('material_template', $savedSetup['material_template'] ?? 'flashcard');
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
    $question = old('questions.0', ($evaluation?->content['questions'][0] ?? []));
    $prompt = $question['prompt'] ?? 'Susun flowchart yang menerima sebuah bilangan, memeriksa apakah genap, lalu menampilkan Genap atau Ganjil.';
@endphp

@section('content')
<div class="min-h-screen bg-gradient-to-br from-[#EDF5FF] via-[#F7FAFF] to-[#E5F0FF] py-6 sm:py-8 px-4 sm:px-7">
  <div class="mx-auto max-w-[1380px] space-y-5">
    <div class="flex flex-wrap justify-between items-center gap-3">
      <a href="{{ route('guru.studio') }}" class="text-sm font-extrabold text-blue-700 hover:underline">← Studio Konten</a>
      <div class="flex gap-2 flex-wrap">
        <span class="bg-white border border-blue-100 px-4 py-2 rounded-full text-xs text-blue-700 font-extrabold">Mode Guru · Evaluasi Flowchart</span>
      </div>
    </div>

    <header class="bg-white/95 border border-white rounded-3xl shadow-sm p-5 sm:p-8 flex gap-5 items-center">
      <img src="{{ asset('images/mascot_angry.png') }}" alt="Maskot CodePawth" class="w-20 h-20 sm:w-28 sm:h-28 object-contain shrink-0">
      <div class="space-y-2">
        <p class="text-blue-600 text-xs font-extrabold uppercase tracking-widest">Studio Konten Guru · Template Evaluasi</p>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $isEdit ? 'Edit' : 'Buat' }} Evaluasi Flowchart</h1>
        <p class="text-slate-600 text-sm">Tulis tantangan untuk siswa, kemudian susun <strong>kunci diagram</strong> di sebelah kiri. Kode Python otomatis muncul di sebelah kanan.</p>
      </div>
    </header>

    @if($errors->any())
      <div role="alert" class="bg-rose-50 border border-rose-200 rounded-2xl p-4 text-sm text-rose-700">
        <strong>Evaluasi belum tersimpan:</strong>
        <ul class="list-disc pl-5 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
      </div>
    @endif
    @if(session('success'))
      <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 text-sm text-emerald-700 font-bold">{{ session('success') }}</div>
    @endif

    <form id="tc-form" method="POST" action="{{ $isEdit ? route('guru.evaluasi.update', $evaluation) : route('guru.evaluasi.store') }}" class="space-y-5">
      @csrf
            @if($sourceMaterial)
                <input type="hidden" name="source_material_id" value="{{ $sourceMaterial->id }}">
                <div class="rounded-2xl border border-blue-200 bg-blue-50 px-5 py-4 text-sm text-blue-800">
                    <strong>Materi tersambung: {{ $sourceMaterial->title }}</strong>
                    <p class="mt-1">Kelas, jenjang, jenis materi, dan level mengikuti materi ini. Simpan sebagai Draft untuk melanjutkan nanti, atau pilih Terbitkan untuk menerbitkan materi dan evaluasi bersama.</p>
                </div>
            @endif
      @if($isEdit) @method('PUT') @endif
      <input type="hidden" name="template" value="flowchart">
      <input type="hidden" id="ev-level-mode" name="level_mode" value="{{ $placement }}">
      @if($sourceMaterial)
        <input type="hidden" name="learning_level_id" value="{{ $sourceMaterial->learning_level_id }}">
      @else
        <input type="hidden" id="ev-retained-level" name="learning_level_id" value="{{ $evaluation?->learning_level_id }}" disabled>
      @endif
      <input type="hidden" name="questions[0][type]" value="flowchart">
      <input type="hidden" name="questions[0][flowchart_json]" id="cb-graph-storage" value="">

      {{-- 1. INFORMASI EVALUASI --}}
      <section class="bg-white/95 border border-white rounded-3xl shadow-sm p-5 sm:p-7 space-y-4">
        <div class="flex items-center gap-3">
          <span class="rounded-2xl bg-blue-50 p-3 text-blue-600"><x-icon name="document" class="h-6 w-6" /></span>
          <div><h2 class="text-xl font-extrabold text-slate-900">Informasi Evaluasi</h2><p class="text-sm text-slate-500">Judul, jenjang, kelas tujuan, dan nilai lulus.</p></div>
        </div>
        <div>
          <label for="ev-title" class="block text-sm font-bold text-slate-700 mb-2">Judul Evaluasi</label>
          <input id="ev-title" name="title" required maxlength="255" value="{{ old('title', $evaluation?->title ?? '') }}" placeholder="Contoh: Flowchart Bilangan Genap Ganjil" class="ev-input">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div><label class="ev-label" for="ev-level">Jenjang</label><select id="ev-level" name="level" required class="ev-input">
              @foreach(['SMP','SMA'] as $jenjang)<option value="{{ $jenjang }}" @selected($selectedJenjang === $jenjang)>{{ $jenjang }}</option>@endforeach
          </select></div>
          <div><label class="ev-label" for="ev-class">Target Publikasi</label><select id="ev-class" name="learning_class_id" class="ev-input">@if(!$sourceMaterial?->learning_class_id && !$evaluation?->learning_class_id)<option value="public" @selected((string)$classId === 'public')>Publik — Belajar Mandiri (tanpa kelas)</option>@endif
            <option value="">Belum memilih kelas (Draft)</option>
            @foreach($classes as $kelas)@continue(!in_array($kelas->level, ['SMP','SMA','Umum'], true))<option data-jenjang="{{ $kelas->level }}" value="{{ $kelas->id }}" @selected((string)$classId === (string)$kelas->id)>{{ $kelas->name }} ({{ $kelas->level }})</option>@endforeach
          </select></div>
          <div><label class="ev-label" for="ev-pass">Nilai Minimum Lulus</label><input type="number" min="0" max="100" required id="ev-pass" name="passing_score" class="ev-input" value="{{ old('passing_score', $evaluation?->passing_score ?? 75) }}"></div>
        </div>
      </section>

      {{-- 2. SOAL TAMPIL DI ATAS FLOWCHART --}}
      <section class="bg-white/95 border border-white rounded-3xl shadow-sm p-5 sm:p-7 space-y-4" id="ev-soal-panel">
        <div class="flex items-center gap-3">
          <span class="rounded-2xl bg-blue-50 p-3 text-blue-600"><x-icon name="pencil" class="h-6 w-6" /></span>
          <div><h2 class="text-xl font-extrabold text-slate-900">Soal / Tantangan untuk Siswa</h2><p class="text-sm text-slate-500">Pertanyaan ini akan muncul di atas kanvas flowchart siswa.</p></div>
        </div>
        <div class="flex flex-col sm:flex-row gap-4 items-center bg-blue-50/70 rounded-2xl p-4 border border-blue-100">
          <div class="flex-1 w-full">
            <label class="ev-label" for="ev-question">Isi Pertanyaan</label>
            <textarea id="ev-question" name="questions[0][prompt]" required maxlength="3000" rows="5" class="ev-input resize-y" placeholder="Contoh: Buat flowchart untuk menerima nilai, memeriksa nilai >= 75, lalu tampilkan Lulus atau Tidak Lulus.">{{ $prompt }}</textarea>
            <div class="flex flex-wrap gap-4 mt-3">
              <label class="flex-1 min-w-[150px] text-xs font-bold text-slate-700">Poin Soal<input type="number" name="questions[0][points]" min="1" max="100" required value="{{ old('questions.0.points', $question['points'] ?? 100) }}" class="ev-input mt-1"></label>
              <label class="flex-1 min-w-[150px] text-xs font-bold text-slate-700">Input Contoh untuk Uji<input type="text" name="questions[0][sample_input]" value="{{ old('questions.0.sample_input', $question['sample_input'] ?? '8') }}" maxlength="250" placeholder="8" class="ev-input mt-1" id="ev-sample-input"></label>
            </div>
          </div>
          <img src="{{ asset('images/mascot_think.png') }}" alt="Maskot berpikir" class="w-20 h-20 sm:w-28 sm:h-28 object-contain shrink-0">
        </div>
        <div class="rounded-2xl bg-white border border-blue-200 px-4 py-3">
          <p class="text-[11px] text-slate-500 uppercase font-extrabold tracking-wider">Preview Soal Siswa</p>
          <p id="ev-question-preview" class="text-sm font-bold text-blue-800 whitespace-pre-wrap mt-1"></p>
        </div>
      </section>

      {{-- 3. PAKAI BUILDER DAN PREVIEW PYTHON DARI CODING EDITOR --}}
      <section class="bg-white/95 border-2 border-white shadow-sm rounded-3xl p-4 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
          <div><h2 class="text-xl font-extrabold text-slate-900">Kunci Flowchart Guru</h2><p class="text-slate-500 text-xs mt-1">Buat contoh diagram yang benar sebagai acuan evaluasi siswa.</p></div>
          <span class="rounded-full bg-blue-50 text-blue-700 border border-blue-100 px-3 py-1.5 text-xs font-bold">Kunci Guru · Jangan kirim ke tampilan siswa</span>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
          <section class="lg:col-span-5 min-w-0 space-y-3">
            <div class="flex items-center justify-between gap-2"><strong class="inline-flex items-center gap-1 text-blue-700 text-xs"><x-icon name="flowchart" class="h-4 w-4" /> Alur Flowchart</strong><span class="text-slate-400 text-[11px]">Geser bentuk dan hubungkan panah</span></div>
            <div id="cb-original-flowchart" style="display:none" aria-hidden="true"></div>
            <div id="cb-flow-controls" class="hidden" aria-hidden="true"><button id="cb-flow-preview" type="button"></button><button id="cb-flow-builder" type="button"></button></div>
            <div id="cb-builder-panel" class="cb-surface">
              <strong class="text-xs font-extrabold text-blue-700">Tambah Bentuk Flowchart</strong>
              <div id="cb-palette" class="cb-palette mt-3" aria-label="Pilihan bentuk flowchart"></div>
              <svg id="cb-svg" class="cb-canvas" viewBox="0 0 680 555" role="img" aria-label="Kanvas flowchart kunci jawaban Guru">
                <defs><marker id="cb-arrow" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0 0 L10 5 L0 10 Z" fill="#60a5fa"></path></marker></defs>
                <g id="cb-edges"></g><g id="cb-nodes"></g>
              </svg>
              <div class="cb-row"><label for="cb-label" class="text-xs font-bold text-slate-700">Teks bentuk:</label><input type="text" id="cb-label" maxlength="500" class="cb-input" placeholder="Klik bentuk untuk mengedit teks"><button id="cb-delete" class="cb-btn" type="button">Hapus Bentuk</button></div>
              <div class="cb-row"><select id="cb-edge-label" class="cb-select" aria-label="Label panah"><option value="">Panah biasa</option><option value="Ya">Ya</option><option value="Tidak">Tidak</option><option value="True">True</option><option value="False">False</option></select><button id="cb-link" class="cb-btn cb-primary inline-flex items-center gap-1" type="button"><x-icon name="flowchart" class="h-4 w-4" /> Hubungkan</button><button id="cb-remove-edge" class="cb-btn" type="button">Hapus Panah Keluar</button></div>
              <p id="cb-node-hint" class="cb-help">Klik bentuk untuk membaca contoh isinya.</p>
              <p id="cb-notice" class="cb-help" aria-live="polite">Klik bentuk untuk memilih, geser untuk memindahkan. Pilih bentuk asal, tekan Hubungkan, lalu klik bentuk tujuan.</p>
            </div>
          </section>
          <section class="lg:col-span-7 min-w-0 flex flex-col gap-3">
            <div class="flex items-center justify-between gap-3"><strong class="inline-flex items-center gap-1 text-blue-700 text-xs"><x-icon name="laptop" class="h-4 w-4" /> Preview Python Otomatis</strong><span class="text-xs font-bold text-blue-700 rounded-full bg-blue-50 border border-blue-100 px-3 py-1">Python 3 · Dari Flowchart</span></div>
            <div id="cb-original-code" style="display:none" aria-hidden="true"></div>
            <div id="cb-code-controls" class="hidden" aria-hidden="true"><button type="button" id="cb-guided"></button><button type="button" id="cb-example"></button></div>
            <div id="cb-code-panel">
              <div class="cb-darkbar" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px"><span class="inline-flex items-center gap-2"><x-icon name="terminal-lights" class="h-3 w-11" /> main.py — Kode dari Kunci Flowchart</span><span id="cb-code-status" style="font-size:11px;color:#86efac">Memeriksa...</span></div>
              <textarea id="cb-example-code" class="cb-code" name="questions[0][example_code]" maxlength="30000" readonly spellcheck="false" aria-label="Kode Python otomatis dari kunci flowchart"></textarea>
              <p id="cb-code-issues" class="cb-help" role="status" aria-live="polite">Kode mengikuti bentuk dan panah pada flowchart.</p>
              <section id="cb-run-panel" class="bg-[#0F172A] text-white border border-slate-800 rounded-2xl px-4 py-4 mt-3" aria-label="Uji kunci flowchart">
                <div class="flex justify-between gap-2 items-center flex-wrap mb-3"><strong class="text-[11px] text-slate-300 tracking-wide">›_ OUTPUT KONSOL</strong><span id="cb-run-status" class="text-[11px] text-slate-400">Siap diuji</span></div>
                <div class="flex gap-3 items-end flex-wrap mb-3"><label for="cb-run-input" class="flex-1 min-w-[175px] text-[11px] font-semibold text-slate-300">Input Pengujian<textarea id="cb-run-input" rows="2" spellcheck="false" class="block w-full mt-1.5 rounded-xl border border-slate-700 bg-slate-950 text-amber-300 px-3 py-2 font-mono text-sm resize-y focus:outline-none focus:border-blue-400" placeholder="Contoh: 8">{{ old('questions.0.sample_input', $question['sample_input'] ?? '8') }}</textarea></label><button type="button" id="cb-run-button" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-4 py-3 text-white text-xs font-extrabold"><x-icon name="play" class="h-3 w-3" /> Jalankan Program</button></div>
                <pre id="cb-run-output" class="bg-[#020617] rounded-xl border border-slate-800 p-3 min-h-[75px] text-xs text-slate-300 font-mono whitespace-pre-wrap break-words overflow-x-auto">Klik Jalankan Program untuk melihat hasil.</pre>
                <p class="text-slate-400 mt-2 text-[11px]">Simulasi subset Python dasar, tidak menjalankan kode Python bebas atau perintah di server.</p>
              </section>
              <details class="cb-surface mt-3"><summary class="text-xs font-bold text-blue-700 cursor-pointer">Petunjuk Awal Siswa (opsional)</summary><textarea id="cb-starter-code" class="cb-code mt-3" style="min-height:110px" name="questions[0][starter_code]" maxlength="30000" spellcheck="false" placeholder="Petunjuk yang boleh dilihat siswa (bukan kunci jawaban)"></textarea></details>
              <input type="checkbox" class="hidden" id="cb-show-example" value="0" disabled>
            </div>
          </section>
        </div>
      </section>

      {{-- 4. EVALUASI SAJA / EVALUASI + MATERI --}}
      <section class="bg-white/95 border border-white rounded-3xl p-5 sm:p-7 space-y-4 shadow-sm">
        <div><h2 class="text-xl font-extrabold text-slate-900">Isi Level Pembelajaran</h2><p class="text-sm text-slate-500 mt-1">Pilihan Evaluasi Saja atau Evaluasi + Materi. Urutan siswa tetap Materi dahulu.</p></div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <label class="flex gap-3 cursor-pointer rounded-2xl p-4 border border-blue-200 bg-blue-50/30 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50"><input type="radio" name="content_mode" value="evaluation_only" @checked($currentMode === 'evaluation_only') class="mt-1 accent-blue-600"><span><strong class="block text-sm text-slate-900">Evaluasi Saja</strong><small class="text-xs text-slate-500">Siswa langsung menyusun diagram lalu menyelesaikan level.</small></span></label>
          <label class="flex gap-3 cursor-pointer rounded-2xl p-4 border border-blue-200 bg-blue-50/30 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50"><input type="radio" name="content_mode" value="evaluation_material" @checked($currentMode === 'evaluation_material') class="mt-1 accent-blue-600"><span><strong class="block text-sm text-slate-900">Evaluasi + Materi</strong><small class="text-xs text-slate-500">Siswa belajar materi dulu, kemudian mengerjakan diagram.</small></span></label>
        </div>
        <div id="ev-material-panel" hidden class="rounded-2xl bg-blue-50 p-4 border border-blue-100 space-y-2">
          <label for="ev-material-template" class="ev-label">Pilih Template Materi Pendamping</label>
          <select id="ev-material-template" name="material_template" class="ev-input">
            <option value="flashcard" @selected($materialTemplate==='flashcard')>Flashcard Interaktif</option>
            <option value="foto" @selected($materialTemplate==='foto')>Penjelasan dengan Gambar</option><option value="artikel" @selected($materialTemplate === 'artikel')>Artikel / Tulisan + Gambar</option>
            <option value="coding" @selected($materialTemplate==='coding')>Praktik Coding Python</option>
          </select>
          @if($sourceMaterial)
            <p class="text-xs font-bold text-blue-700">Level mengikuti materi {{ $sourceMaterial->title }} secara otomatis.</p>
          @else
            <div id="ev-existing-level" hidden>
              <label class="ev-label" for="ev-level-select">Materi pada level yang sudah ada (opsional untuk Draft)</label>
              <select name="learning_level_id" id="ev-level-select" class="ev-input">
                <option value="">Belum ada materi pendamping</option>
                @foreach(($teacherLevelOptions ?? []) as $levelOption)
                  <option value="{{ $levelOption->id }}" data-class-id="{{ $levelOption->learning_class_id }}" @selected((string)$levelId === (string)$levelOption->id)>Level {{ $levelOption->position }} — {{ $levelOption->title }}</option>
                @endforeach
              </select>
              <p class="text-xs text-slate-500 mt-2">Untuk terbit, pilih level yang memiliki materi pendamping terbit. Jika membuat evaluasi dahulu, simpan Draft lalu tambahkan materi.</p>
            </div>
          @endif
        </div>
        <div class="p-4 rounded-2xl border border-blue-100 bg-slate-50"><span class="text-[11px] font-bold text-slate-500">URUTAN SISWA</span><p id="ev-order" class="font-extrabold text-blue-700 text-sm mt-1">Evaluasi → Selesai!</p></div>
      </section>

      {{-- 6. PUBLIKASI --}}
      <section class="bg-white/95 border border-white rounded-3xl p-5 sm:p-7 space-y-4 shadow-sm">
        <h2 class="text-xl font-extrabold text-slate-900">Pengaturan Publikasi</h2>
        <div><label for="tc-status" class="ev-label">Status Evaluasi</label><select name="status" id="tc-status" class="ev-input"><option value="draft" @selected(old('status', $evaluation?->status ?? 'published') === 'draft')>Simpan sebagai Draft</option><option value="published" @selected(old('status', $evaluation?->status ?? 'published') === 'published')>Terbitkan</option></select></div>
        <p class="text-xs text-slate-500">Evaluasi Saja otomatis membuat level baru (atau mempertahankan level saat diedit). Evaluasi dari materi mengikuti level materi. Draft tersimpan tetapi belum tampil di Peta Level.</p>
        @if($errors->any())<div role="alert" class="rounded-xl bg-rose-50 p-3 text-sm text-rose-700"><strong>Evaluasi belum tersimpan:</strong><ul class="list-disc pl-5 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @if(session('success'))<div class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('success') }} @if($evaluation?->status === 'published' && $evaluation?->learning_class_id)<a class="underline font-bold" href="{{ route('guru.peta-level', ['class_id' => $evaluation->learning_class_id]) }}">Buka Peta Level kelas ini</a>@endif</div>@endif
        <div class="flex justify-end gap-2 flex-wrap"><a href="{{ route('guru.studio') }}" class="rounded-xl px-5 py-3 bg-slate-100 text-slate-700 text-sm font-bold">Kembali</a><button type="submit" class="inline-flex items-center gap-2 rounded-xl px-5 py-3 bg-blue-600 hover:bg-blue-700 text-white text-sm font-extrabold"><x-icon name="save" class="h-4 w-4" /> Simpan Evaluasi</button></div>
      </section>
    </form>
  </div>
</div>
@endsection

@push('styles')
<style>
  .ev-input {display:block;width:100%;border:1px solid #cbdff5;background:#f9fcff;border-radius:14px;padding:12px 14px;outline:none;font-size:13px;color:#1e293b}
  .ev-input:focus {border-color:#60a5fa;box-shadow:0 0 0 3px #dbeafe}
  .ev-label {display:block;font-size:13px;font-weight:800;color:#475569;margin-bottom:7px}
  #ev-material-panel[hidden], #ev-existing-level[hidden], #ev-new-level[hidden] {display:none!important}
</style>
@endpush

@push('scripts')
<script>
(function(){
 if(window.__cpTeacherFlowEvaluationUiV1)return;
 window.__cpTeacherFlowEvaluationUiV1=true;
 function init(){
   const byId=id=>document.getElementById(id);
   const form=byId('tc-form'),cls=byId('ev-class'),status=byId('tc-status'),mode=byId('ev-level-mode');
   if(!form||!mode)return;
   const question=byId('ev-question'),preview=byId('ev-question-preview'),sample=byId('ev-sample-input'),runInput=byId('cb-run-input');
   function questionPreview(){preview.textContent=question.value.trim()||'Tulis tantangan flowchart untuk siswa...';}
   question.addEventListener('input',questionPreview);questionPreview();
   sample.addEventListener('input',()=>{runInput.value=sample.value;});
   const materialPanel=byId('ev-material-panel'), materialSelect=byId('ev-material-template');
   const selectLevel=byId('ev-level-select'), existing=byId('ev-existing-level'), retained=byId('ev-retained-level');
   const linked = @json((bool) $sourceMaterial);
   const originalClass = @json((string) ($evaluation?->learning_class_id ?? ''));
   const originalLevel = @json((string) ($evaluation?->learning_level_id ?? ''));
   function refresh(){
     const combined=form.querySelector('input[name="content_mode"]:checked')?.value==='evaluation_material';
     materialPanel.hidden=!combined;materialSelect.disabled=!combined;
     byId('ev-order').textContent=combined?'Materi → Evaluasi Flowchart → Selesai!':'Evaluasi Flowchart → Selesai!';
     cls.required=status.value==='published';
     if(cls.value==='public'){mode.value='unassigned';if(selectLevel){selectLevel.required=false;selectLevel.disabled=true;existing.hidden=true;}return;}
     if(linked){mode.value='existing';return;}
     const sameClass = !!cls.value && cls.value===originalClass && !!originalLevel;
     if(selectLevel){
       Array.from(selectLevel.options).forEach(opt=>{if(!opt.value)return;const match=!!cls.value&&opt.dataset.classId===cls.value;opt.hidden=!match;opt.disabled=!match;});
       if(selectLevel.selectedOptions[0]?.disabled)selectLevel.value='';
       existing.hidden=!combined; selectLevel.disabled=!combined;
       selectLevel.required=combined && status.value==='published';
     }
     if(retained)retained.disabled=combined || !sameClass;
     if(combined && sameClass && selectLevel && !selectLevel.value) selectLevel.value=originalLevel;
     mode.value=combined && selectLevel?.value ? 'existing' : !combined && sameClass ? 'existing' : cls.value ? 'new' : 'unassigned';
   }
   form.querySelectorAll('input[name="content_mode"]').forEach(r=>r.addEventListener('change',refresh));
   cls.addEventListener('change',()=>{const jenjang=cls.selectedOptions[0]?.dataset.jenjang;if(!linked&&['SMP','SMA'].includes(jenjang))byId('ev-level').value=jenjang;refresh();});
   selectLevel?.addEventListener('change',refresh);status.addEventListener('change',refresh);refresh();
   form.addEventListener('submit',refresh);
   @if($errors->any() || session('success'))
     status.closest('section')?.scrollIntoView({behavior:'auto',block:'start'});
   @endif

 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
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
    if (window.__cpTeacherEvaluationFlowBuilderV1) return;
    window.__cpTeacherEvaluationFlowBuilderV1 = true;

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

        const savedGraph = @json(old('questions.0.flowchart_json', $question['flowchart_json'] ?? null));
        const savedExample = @json(old('questions.0.example_code', $question['example_code'] ?? ''));
        const savedStarter = @json(old('questions.0.starter_code', $question['starter_code'] ?? ''));
        const savedVisibility = @json(false);

        const defaultGraph = {
            nodes: [
                {id:'start', type:'start', label:'Mulai', x:340, y:110},
                {id:'end', type:'end', label:'Selesai', x:340, y:445}
            ],
            edges: [
                {source:'start',target:'end',label:''}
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
            if (!graph.nodes.some(node => !['start','end','connector','document'].includes(node.type))) {
                result.problems.unshift('Kunci flowchart membutuhkan setidaknya satu bentuk Input, Proses, Output, atau Kondisi.');
            }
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
        visibility.checked = false;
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
                alert('Perbaiki kunci flowchart sebelum menerbitkan evaluasi. Simpan sebagai Draft jika belum selesai.');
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
