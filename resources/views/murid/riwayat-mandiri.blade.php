@extends('layouts.app')
@section('title', 'Knowledge Card — Riwayat Belajar Mandiri')
@section('content')
    <div class="min-h-screen bg-gradient-to-br from-[#EDF5FF] to-[#E5F0FF] px-5 sm:px-8 py-6">
        <div class="max-w-7xl mx-auto space-y-5">
            <nav class="text-xs font-bold text-slate-500"><a href="{{ route('knowledge-card') }}"
                    class="text-blue-600">Knowledge Card</a> › Riwayat Belajar Mandiri</nav>
            <section class="rounded-3xl bg-white p-6 sm:p-8 flex items-center gap-4 justify-between">
                <div>
                    <h1 class="text-3xl font-extrabold text-slate-900">Capaian <span class="text-blue-600">Belajarmu</span>
                    </h1>
                    <p class="text-sm text-slate-500 mt-2">Nilai ini hanya dapat dilihat oleh akunmu, bukan oleh guru
                        penerbit materi.</p><a href="{{ route('murid.mandiri') }}"
                        class="inline-block mt-4 text-sm font-bold text-blue-600">← Cari materi lainnya</a>
                </div><img class="w-24 h-24 object-contain" src="{{ asset('images/mascot_cheers.png') }}" alt="Maskot">
            </section>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @foreach (['Materi Selesai' => $completions->count(), 'Evaluasi Dikerjakan' => $best->count(), 'Rata-rata Nilai Terbaik' => $best->isNotEmpty() ? number_format($best->avg(), 1) : '—'] as $label => $value)
                    <div class="bg-white rounded-2xl p-5">
                        <div class="text-sm text-slate-500">{{ $label }}</div><strong
                            class="text-2xl text-blue-700">{{ $value }}</strong>
                    </div>
                @endforeach
            </div>
            <section class="rounded-3xl bg-white p-5 sm:p-7 space-y-4">
                <h2 class="text-xl font-extrabold text-blue-950">Riwayat Evaluasi Mandiri</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-blue-50 text-slate-600">
                            <tr>
                                <th class="p-3">Evaluasi</th>
                                <th class="p-3">Jenjang</th>
                                <th class="p-3">Nilai</th>
                                <th class="p-3">Bintang</th>
                                <th class="p-3">Status</th>
                                <th class="p-3">Dikerjakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($attempts as $a)
                                <tr class="border-b border-slate-100">
                                    <td class="p-3 font-bold">{{ $a->title }}</td>
                                    <td class="p-3">{{ $a->level }}</td>
                                    <td class="p-3 font-extrabold text-blue-700">{{ $a->score }}</td>
                                    <td class="p-3 text-amber-500">
                                        {{ str_repeat('★', \App\Services\PublicLearning::stars($a->score, $a->passing_score)) }}<span
                                            class="text-slate-300">{{ str_repeat('★', 3 - \App\Services\PublicLearning::stars($a->score, $a->passing_score)) }}</span>
                                    </td>
                                    <td class="p-3 {{ $a->passed ? 'text-emerald-700' : 'text-amber-700' }}">
                                        {{ $a->passed ? 'Tuntas' : 'Coba lagi' }}</td>
                                    <td class="p-3 text-slate-500">
                                        {{ \Illuminate\Support\Carbon::parse($a->created_at)->format('d/m/Y H:i') }}</td>
                            </tr>@empty<tr>
                                    <td colspan="6" class="p-6 text-center text-slate-500">Belum ada hasil evaluasi
                                        mandiri.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="rounded-3xl bg-white p-5 sm:p-7 space-y-3">
                <h2 class="text-xl font-extrabold text-blue-950">Materi yang Sudah Dipelajari</h2>
                @forelse($completions as $m)
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-3">
                        <div><strong>{{ $m->title }}</strong>
                            <p class="text-xs text-slate-500">{{ $m->level }} · {{ $m->type }}</p>
                        </div><span class="text-xs font-bold text-emerald-700">Selesai</span>
                </div>@empty<p class="text-sm text-slate-500">Belum ada materi yang selesai.</p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
