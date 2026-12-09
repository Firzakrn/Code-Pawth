@extends('layouts.app')
@section('title', 'Rekap '.$r['class']->name.' — Level '.$r['level']->position.' — CodePawth')
@section('content')
<div class="min-h-full bg-gradient-to-br from-[#e9f2ff] via-[#f3f8ff] to-[#e4eeff] px-4 sm:px-8 py-7 space-y-6">
    <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-sm font-bold text-slate-500">
        <a class="text-blue-600 hover:underline" href="{{ route('guru.dashboard') }}">Dashboard Guru</a><span aria-hidden="true">›</span>
        <a class="text-blue-600 hover:underline" href="{{ route('guru.rekap-nilai') }}">Rekap Nilai</a><span aria-hidden="true">›</span>
        <span aria-current="page" class="text-slate-800">Rekap {{ $r['class']->name }} · Level {{ $r['level']->position }}</span>
    </nav>
    <section class="bg-white rounded-3xl p-6 sm:p-9 shadow-soft-card flex justify-between items-center gap-4">
        <div class="space-y-3 min-w-0">
            <span class="inline-block rounded-full bg-blue-50 text-blue-600 px-4 py-2 text-xs font-extrabold">{{ $r['class']->level }} · LEVEL {{ $r['level']->position }}</span>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900">Rekap {{ $r['class']->name }} <span class="text-blue-600">Level {{ $r['level']->position }}</span></h1>
            <p class="font-bold text-slate-700">{{ $r['level']->title }}</p>
            <p class="text-sm text-slate-500">Lihat nilai, ketuntasan, dan riwayat evaluasi siswa di level ini.</p>
            <a href="{{ route('guru.rekap-nilai',['class_id'=>$r['class']->id]) }}" class="inline-block rounded-full bg-blue-50 text-blue-700 px-5 py-3 text-sm font-bold">← Kembali ke Rekap Nilai</a>
        </div>
        <img src="{{ asset('images/guru_grade.png') }}" alt="" class="hidden sm:block w-40 h-40 object-contain">
    </section>
    @if(session('success'))<div role="status" class="rounded-2xl bg-emerald-50 text-emerald-800 p-4">{{ session('success') }}</div>@endif
    @if($errors->any())<div role="alert" class="rounded-2xl bg-rose-50 text-rose-800 p-4">{{ $errors->first() }}</div>@endif
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach(['Siswa Terdaftar'=>$r['students']->count(),'Rata-rata Nilai'=>$r['average']??'—','Siswa Tuntas'=>$r['completed'],'Menunggu Koreksi'=>$r['pending']] as $label=>$value)
        <div class="bg-white rounded-3xl p-5 shadow-soft-card"><p class="text-xs font-bold text-slate-500">{{ $label }}</p><p class="text-2xl text-blue-700 font-extrabold mt-2">{{ $value }}</p></div>
        @endforeach
    </div>
    <section class="bg-white rounded-3xl p-5 sm:p-8 shadow-soft-card space-y-5">
        <div class="flex flex-wrap justify-between gap-3 items-center"><div><h2 class="text-xl font-extrabold text-blue-900">Daftar Capaian &amp; Nilai Siswa</h2><p class="text-sm text-slate-500 mt-1">Hanya siswa kelas ini pada Level {{ $r['level']->position }}. Nilai ringkasan menggunakan percobaan terbaik.</p></div><input id="student-search" type="search" class="rounded-full border border-slate-200 px-4 py-2 text-sm" placeholder="Cari nama siswa…" aria-label="Cari nama siswa"></div>
        <div class="overflow-x-auto rounded-2xl border border-slate-100"><table class="w-full text-sm text-left"><thead class="bg-blue-50 text-slate-600"><tr>@foreach(['Siswa','Evaluasi','Progres','Skor','Bintang','Status','Aksi'] as $heading)<th class="p-4 whitespace-nowrap">{{ $heading }}</th>@endforeach</tr></thead><tbody>
        @forelse($r['students'] as $s)
            @php
                $state=$s['state'];
                $status=$state['completed']?'Tuntas':($state['pending']?'Menunggu koreksi':($state['score']!==null?'Belum tuntas':($state['progress']>0?'Sedang belajar':'Belum mulai')));
            @endphp
            <tr class="border-t border-slate-100 odd:bg-white even:bg-slate-50/60" data-student-row data-name="{{ $s['name'] }}">
                <td class="p-4 font-extrabold text-slate-900">{{ $s['name'] }}</td>
                <td class="p-4 text-slate-700">{{ $r['evaluations']->pluck('title')->implode(', ') ?: 'Materi saja' }}</td>
                <td class="p-4 whitespace-nowrap">{{ $state['progress'] }}%<div class="mt-2 w-20 h-1.5 rounded-full bg-slate-200 overflow-hidden"><div class="h-full bg-blue-600" style="width:{{ max(0,min(100,$state['progress'])) }}%"></div></div></td>
                <td class="p-4 font-extrabold text-blue-700">{{ $state['score'] ?? '—' }}</td>
                <td class="p-4 whitespace-nowrap"><x-rating-stars :value="$state['stars']" :total="3" /></td>
                <td class="p-4"><span class="inline-block rounded-full px-3 py-1 text-xs font-bold {{ $state['completed']?'bg-emerald-50 text-emerald-700':'bg-slate-100 text-slate-600' }}">{{ $status }}</span></td>
                <td class="p-4"><button type="button" data-open-dialog="student-{{ $s['id'] }}" class="rounded-full bg-blue-50 text-blue-700 px-4 py-2 font-bold whitespace-nowrap">Detail ›</button></td>
            </tr>
        @empty<tr><td colspan="7" class="p-8 text-center text-slate-500">Belum ada siswa terdaftar di kelas ini.</td></tr>@endforelse
        <tr id="student-empty" hidden><td colspan="7" class="p-8 text-center text-slate-500">Siswa tidak ditemukan.</td></tr>
        </tbody></table></div>
    </section>
    @foreach($r['students'] as $s)
    <dialog id="student-{{ $s['id'] }}" aria-labelledby="student-title-{{ $s['id'] }}" class="cp-grade-dialog rounded-3xl border-0 bg-white shadow-2xl text-slate-900 p-0">
        <header class="bg-gradient-to-r from-blue-50 to-indigo-100 p-5 sm:p-7 flex gap-4 items-center">
            <img src="{{ asset('images/mascot_cheers.png') }}" alt="" class="w-16 h-16 object-contain">
            <div class="flex-1 min-w-0"><p class="text-xs font-extrabold text-blue-600">RINCIAN CAPAIAN SISWA</p><h2 id="student-title-{{ $s['id'] }}" class="text-xl font-extrabold break-words">{{ $s['name'] }}</h2><p class="text-sm text-slate-500">{{ $r['class']->name }} · Level {{ $r['level']->position }}</p></div>
            <button type="button" data-close-dialog class="rounded-full bg-white p-2 text-slate-600" aria-label="Tutup rincian"><x-icon name="x" class="h-4 w-4" /></button>
        </header>
        <div class="p-5 sm:p-7 space-y-4">
            <div class="rounded-2xl bg-blue-50 p-4 flex justify-between items-center gap-3"><div><p class="text-xs font-bold text-blue-600">{{ $r['level']->title }}</p><p class="text-sm text-slate-600">Progres: {{ $s['state']['progress'] }}%</p></div><div class="flex items-center gap-3"><x-rating-stars :value="$s['state']['stars']" :total="3" /> <span class="text-sm text-slate-600">{{ $s['state']['completed'] ? 'Tuntas' : 'Belum tuntas' }}</span><div class="text-right"><p class="text-xs text-slate-500">NILAI LEVEL</p><p class="text-2xl font-extrabold text-blue-700">{{ $s['state']['score']??'—' }}</p></div></div></div>
            <h3 class="text-xs font-extrabold text-slate-500 uppercase">Rincian aktivitas materi</h3>
            @forelse($r['materials'] as $material)<div class="rounded-xl bg-slate-50 p-3 flex gap-3 justify-between text-sm"><span>{{ $material->title }}</span><span class="font-bold text-blue-700">{{ $s['state']['done_materials']->contains($material->id)?'Selesai':'Belum selesai' }}</span></div>@empty<p class="text-sm text-slate-500">Tidak ada materi pendamping.</p>@endforelse
            <h3 class="text-xs font-extrabold text-slate-500 uppercase">Riwayat evaluasi</h3>
            @if($s['attempts']->isEmpty())<p class="text-sm text-slate-500">Belum ada pengerjaan evaluasi.</p>@endif
        @foreach($s['attempts'] as $a)<details class="mt-3 border-t border-slate-200 pt-2"><summary class="cursor-pointer text-sm text-slate-700">{{ $r['evaluations']->firstWhere('id',$a->learning_evaluation_id)?->title ?? 'Evaluasi' }} · {{ $a->created_at }} · {{ $a->status==='pending' ? 'Menunggu koreksi' : $a->score.'/100 ('.($a->passed?'Lulus':'Belum lulus').')' }}</summary>
        @php
            $ev = $r['evaluations']->firstWhere('id',$a->learning_evaluation_id);
            $answers = json_decode($a->answers,true) ?? [];
            $questions = $ev?->content['questions'] ?? [];
        @endphp
        <div class="bg-white p-3 rounded-lg mt-2 text-sm space-y-2">
            @if($ev?->template === 'code_choice')
                @foreach(array_values(array_filter($questions,fn($q)=>trim((string)($q['prompt']??''))!=='')) as $i=>$q)
                    <div class="border-b border-slate-100 pb-2"><p class="font-bold">{{ $i+1 }}. {{ $q['prompt'] }}</p>
                        @if(($q['type']??'')==='essay')<p class="whitespace-pre-wrap">Jawaban siswa: {{ $answers[$i]??'—' }}</p><p class="text-slate-500 whitespace-pre-wrap">Pedoman guru: {{ $q['model_answer']??'—' }}</p>
                        @else<p>Jawaban siswa: {{ collect($answers[$i]??[])->map(fn($v)=>($q['options'][(int)$v]??$v))->implode(', ') ?: '—' }}</p><p class="text-slate-500">Kunci: {{ collect($q['correct_answers']??[])->map(fn($v)=>($q['options'][(int)$v]??$v))->implode(', ') }}</p>@endif
                    </div>
                @endforeach
            @elseif($ev?->template === 'flowchart')
                <p class="font-bold">{{ $questions[0]['prompt']??'Flowchart' }}</p><p>Diagram siswa (simbol dan panah):</p><pre class="text-xs whitespace-pre-wrap break-all">{{ json_encode($answers['graph']??[], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre><p class="font-bold">Kode acuan guru:</p><pre class="text-xs whitespace-pre-wrap">{{ $questions[0]['example_code']??'—' }}</pre>
            @else
                <p>Pasangan pilihan siswa (nomor sesuai urutan soal):</p><pre class="text-xs whitespace-pre-wrap">{{ json_encode($answers, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>
            @endif
        </div>
        @if($a->status==='pending')<form action="{{ route('guru.rekap-nilai.grade',$a->id) }}" method="POST" class="flex flex-wrap items-center gap-2 mt-2">@csrf<label class="text-sm">Nilai akhir (0–100) <input type="number" name="score" min="0" max="100" required class="w-24 bg-white border rounded-lg p-2"></label><button class="rounded-xl bg-blue-600 text-white font-bold px-4 py-2 text-xs">Simpan Nilai</button></form>@endif</details>@endforeach
            <div class="flex justify-end pt-3"><button type="button" data-close-dialog class="rounded-full bg-blue-600 text-white font-bold px-5 py-3 text-sm">Tutup Rincian</button></div>
        </div>
    </dialog>
    @endforeach
</div>
<style>
.cp-grade-dialog{position:fixed;inset:0;margin:auto;width:min(640px,calc(100vw - 32px));max-height:85vh;overflow:auto}.cp-grade-dialog::backdrop{background:rgb(15 23 42 / .55);backdrop-filter:blur(3px)}
</style>
<script>
(function(){
    document.querySelectorAll('[data-open-dialog]').forEach(button=>button.addEventListener('click',()=>document.getElementById(button.dataset.openDialog)?.showModal()));
    document.querySelectorAll('[data-close-dialog]').forEach(button=>button.addEventListener('click',()=>button.closest('dialog')?.close()));
    const search=document.getElementById('student-search');
    search?.addEventListener('input',()=>{const term=search.value.trim().toLowerCase();let visible=0;document.querySelectorAll('[data-student-row]').forEach(row=>{row.hidden=!row.dataset.name.toLowerCase().includes(term);if(!row.hidden)visible++;});document.getElementById('student-empty').hidden=visible>0||!term;});
})();
</script>
@endsection
