@extends('layouts.app')
@section('title','Belajar Mandiri — CodePawth')
@section('content')
<div class="min-h-screen bg-gradient-to-br from-[#EDF5FF] via-[#F7FAFF] to-[#E5F0FF] px-5 sm:px-8 py-6">
    <div class="max-w-7xl mx-auto space-y-6">
        <nav class="text-xs font-bold text-slate-500"><a class="text-blue-600" href="{{ route('murid.dashboard') }}">← Dashboard Siswa</a> <span class="mx-2">›</span> Belajar Mandiri</nav>
        <section class="relative overflow-hidden rounded-3xl bg-white/95 border border-white shadow-soft-card p-6 sm:p-9 flex flex-col sm:flex-row items-center justify-between gap-5">
            <svg class="absolute pointer-events-none bottom-0 right-0 w-80 h-28 text-blue-50" viewBox="0 0 350 120" fill="currentColor"><circle cx="75" cy="100" r="50"/><circle cx="150" cy="85" r="70"/><circle cx="235" cy="105" r="55"/><rect x="0" y="100" width="350" height="40"/></svg>
            <div class="relative space-y-4 max-w-2xl">
                <span class="inline-flex rounded-full bg-blue-50 text-blue-700 border border-blue-100 px-4 py-2 text-xs font-extrabold">PERPUSTAKAAN CODEPAWTH</span>
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900">Mau Belajar Apa <span class="text-blue-600">Hari Ini?</span></h1>
                <p class="text-sm leading-relaxed text-slate-600">Selamat datang di CodePawth! Cari materi pemrograman yang kamu suka, belajar bebas tanpa kode kelas, dan simpan pencapaianmu di Knowledge Card.</p>
                <a href="{{ route('murid.mandiri.history') }}" class="inline-flex rounded-full bg-blue-600 text-white px-5 py-3 text-xs font-extrabold">Knowledge Card &amp; Riwayat Belajar →</a>
            </div>
            <img src="{{ asset('images/mascot_dashboard.png') }}" class="relative w-36 h-36 sm:w-44 sm:h-44 object-contain" alt="Maskot CodePawth">
        </section>
        <form method="GET" action="{{ route('murid.mandiri') }}" class="rounded-3xl bg-white border border-white p-4 sm:p-5 flex flex-wrap gap-3 items-center">
            <input name="q" value="{{ $q }}" maxlength="150" placeholder="Cari Python, algoritma, atau nama guru..." aria-label="Cari materi" class="flex-1 min-w-[200px] rounded-full border border-slate-200 bg-slate-50 px-5 py-3 text-sm">
            <select name="grade" aria-label="Jenjang" class="rounded-full border border-slate-200 bg-slate-50 px-4 py-3 text-sm"><option value="">Semua Jenjang</option>@foreach(['SD','SMP','SMA'] as $g)<option value="{{ $g }}" @selected($grade===$g)>{{ $g }}</option>@endforeach</select>
            <select name="type" aria-label="Jenis materi" class="rounded-full border border-slate-200 bg-slate-50 px-4 py-3 text-sm"><option value="">Semua Jenis</option>@foreach(['flashcard'=>'Flashcard','artikel'=>'Artikel','foto'=>'Foto','coding'=>'Coding Python','matching'=>'Mencocokkan','code_choice'=>'Quiz Pemrograman','flowchart'=>'Flowchart'] as $key=>$label)<option value="{{ $key }}" @selected($type===$key)>{{ $label }}</option>@endforeach</select>
            <button class="rounded-full bg-blue-600 text-white font-bold px-5 py-3 text-sm" type="submit">Cari Materi</button>
            @if($q || $grade || $type)<a href="{{ route('murid.mandiri') }}" class="text-blue-700 text-xs font-bold">Reset</a>@endif
        </form>
        <div class="flex justify-between items-center"><h2 class="text-xl font-extrabold text-blue-950">Jelajahi Materi</h2><span class="text-xs font-bold text-blue-700">{{ $items->count() }} konten tersedia</span></div>
        @forelse($items as $item)
            @php
                $isMaterial=$item instanceof \App\Models\LearningMaterial;
                $kind=$isMaterial?$item->type:$item->template;
                $labels=['flashcard'=>'Flashcard','artikel'=>'Artikel','foto'=>'Foto','coding'=>'Coding Python','matching'=>'Mencocokkan','code_choice'=>'Quiz Pemrograman','flowchart'=>'Flowchart'];
            @endphp
            <article class="rounded-3xl bg-white/95 border border-white shadow-soft-card p-5 sm:p-7 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="min-w-0 space-y-3">
                    <div class="flex flex-wrap gap-2 text-xs font-bold"><span class="rounded-full bg-blue-50 text-blue-700 px-3 py-1">{{ $labels[$kind]??$kind }}</span><span class="rounded-full bg-indigo-50 text-indigo-700 px-3 py-1">{{ $item->level }}</span><span class="rounded-full bg-emerald-50 text-emerald-700 px-3 py-1">Publik</span></div>
                    <h3 class="text-lg sm:text-xl font-extrabold text-slate-900 break-words">{{ $item->title }}</h3>
                    <p class="text-sm text-slate-600">Dipublikasikan oleh: <strong>{{ $item->teacher?->name ?? 'Kontributor CodePawth' }}</strong></p>
                    <p class="text-xs text-slate-500">{{ !$isMaterial?'Evaluasi Saja':(data_get($item->content,'level_setup.content_mode')==='material_evaluation'?'Materi + Evaluasi':'Materi Saja') }}</p>
                </div>
                <a class="shrink-0 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-center px-6 py-3 font-extrabold text-sm" href="{{ route($isMaterial?'materi.kelas.show':'evaluasi.kelas.show',$item) }}">Mulai Belajar →</a>
            </article>
        @empty
            <div class="rounded-3xl bg-white p-10 text-center"><img class="w-24 h-24 object-contain mx-auto" src="{{ asset('images/mascot_what.png') }}" alt="Maskot"><h3 class="font-extrabold text-slate-900 mt-3">Belum ada materi publik yang cocok</h3><p class="text-sm text-slate-500 mt-2">Coba kata kunci lain atau tunggu guru menerbitkan materi.</p></div>
        @endforelse
        <p class="text-xs text-slate-500 text-center">Materi bawaan versi sebelumnya tetap tersedia di <a class="font-bold text-blue-600" href="{{ route('level-view') }}">Peta Level CodePawth lama</a>.</p>
    </div>
</div>
@endsection
