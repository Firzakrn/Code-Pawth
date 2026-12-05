@extends('layouts.app')
@section('title','Evaluasi Publik Saya — CodePawth')
@section('content')
<div class="min-h-screen bg-gradient-to-br from-[#EDF5FF] to-[#E5F0FF] px-5 sm:px-8 py-6"><div class="max-w-7xl mx-auto space-y-5">
    <a href="{{ route('guru.materi.index') }}" class="text-blue-600 font-bold text-sm">← Materi Saya</a>
    <section class="rounded-3xl bg-white p-7"><h1 class="text-3xl font-extrabold text-slate-900">Evaluasi <span class="text-blue-600">Publik Saya</span></h1><p class="mt-2 text-sm text-slate-500">Kelola evaluasi publik. Nilai pembelajar tidak masuk ke Rekap Nilai Guru.</p><a href="{{ route('guru.studio') }}" class="inline-flex mt-4 rounded-full bg-blue-600 text-white px-5 py-3 text-xs font-bold">+ Buat Evaluasi Baru</a></section>
    @forelse($evaluations as $e)<article class="rounded-3xl bg-white p-5 flex items-center justify-between flex-wrap gap-4"><div><p class="text-xs text-blue-700 font-bold">{{ $e->level }} · {{ $e->template }} · {{ $e->status==='published'?'Diterbitkan':'Draft' }}</p><h2 class="font-extrabold text-lg mt-2">{{ $e->title }}</h2></div><div class="flex gap-2"><a class="rounded-full bg-blue-600 text-white px-4 py-2 text-sm font-bold" href="{{ route('guru.evaluasi.edit',$e) }}">Edit Evaluasi</a><a class="rounded-full bg-blue-50 text-blue-700 px-4 py-2 text-sm font-bold" href="{{ route('evaluasi.kelas.show',$e) }}">Pratinjau</a></div></article>@empty<div class="rounded-3xl bg-white p-8 text-center text-slate-500">Belum ada evaluasi publik.</div>@endforelse
</div></div>
@endsection
