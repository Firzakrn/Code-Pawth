@extends('layouts.materi')

@php
    $questionCount = count($quizQuestions);
    $passingScore = (int) ($teacherEvaluation->passing_score ?? 80);
    // Waktu latihan: 90 detik per soal, maksimal 75 menit.
    $durationSeconds = max(90, $questionCount * 90);
@endphp

@section('title', 'Evaluasi: ' . $teacherEvaluation->title . ' — CodePawth')
@section('materi_step', 'evaluasi')
@section('materi_speech', 'Ayo kerjakan quiz-nya!')

@section('materi_stats')
    <div
        class="bg-white/95 backdrop-blur-xs rounded-2xl border border-white shadow-soft-card px-5 py-2 sm:px-6 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3 shrink-0">
        <div class="flex items-center gap-5 sm:gap-7">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-amber-50 flex items-center justify-center text-amber-400">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd"
                            d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.007 5.404.433c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.433 2.082-5.006z"
                            clip-rule="evenodd" />
                    </svg>
                </div>
                <div>
                    <div class="text-sm font-extrabold text-slate-900 leading-tight">
                        <span id="quiz-score">0</span> / 100
                    </div>
                    <div class="text-[11px] text-slate-500 font-medium">Skor Evaluasi</div>
                </div>
            </div>

            <div class="w-px h-6 bg-slate-200"></div>

            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-amber-50 flex items-center justify-center text-amber-500">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd"
                            d="M5.166 2.621v.858c-1.035.148-2.059.33-3.071.543a.75.75 0 00-.584.859 6.753 6.753 0 006.138 5.6 6.73 6.73 0 002.743 1.346A6.707 6.707 0 019.279 15H8.54c-1.036 0-1.875.84-1.875 1.875V19.5h-.75a2.25 2.25 0 00-2.25 2.25c0 .414.336.75.75.75h15a.75.75 0 00.75-.75 2.25 2.25 0 00-2.25-2.25h-.75v-2.625c0-1.036-.84-1.875-1.875-1.875h-.739a6.706 6.706 0 01-1.112-3.173 6.73 6.73 0 002.743-1.347 6.753 6.753 0 006.139-5.6.75.75 0 00-.585-.858 47.077 47.077 0 00-3.07-.543V2.62a.75.75 0 00-.658-.744 49.22 49.22 0 00-6.093-.377c-2.063 0-4.096.128-6.093.377a.75.75 0 00-.657.744z"
                            clip-rule="evenodd" />
                    </svg>
                </div>
                <div>
                    <div class="text-sm font-extrabold text-slate-900 leading-tight">Syarat Lulus: {{ $passingScore }}</div>
                    <div class="text-[11px] text-slate-500 font-medium">Jawab semua soal quiz</div>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3 flex-1 md:max-w-md">
            <div class="flex-1 h-2.5 bg-slate-100 rounded-full overflow-hidden p-0.5 border border-slate-200/60">
                <div id="quiz-progress"
                    class="h-full bg-gradient-to-r from-blue-500 to-blue-600 rounded-full transition-all duration-300"
                    style="width: 0%;"></div>
            </div>
            <span id="quiz-counter" class="text-xs font-extrabold text-slate-700 w-12 text-right">0 /
                {{ $questionCount }}</span>
        </div>
    </div>
@endsection

@section('materi_tab_right')
    <div id="quiz-timer-pill"
        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/90 border border-blue-100 text-blue-600 text-xs font-extrabold transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
        </svg>
        <span id="quiz-timer">{{ sprintf('%02d:%02d', intdiv($durationSeconds, 60), $durationSeconds % 60) }}</span>
    </div>
@endsection

@push('styles')
<style>
    #cp-quiz-layout { display:grid; grid-template-columns:minmax(0,1fr); gap:20px; align-items:start; width:100%; min-width:0; }
    #cp-quiz-layout > * { min-width:0; max-width:100%; }
    @media(min-width:1080px) { #cp-quiz-layout { grid-template-columns:minmax(0,1fr) 320px; } }
    #cp-quiz-layout .quiz-options { display:grid; grid-template-columns:minmax(0,1fr); gap:12px; }
    @media(min-width:640px) { #cp-quiz-layout .quiz-options { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    #cp-quiz-layout .quiz-choice { display:flex; align-items:center; gap:12px; width:100%; min-height:66px; padding:14px; border:2px solid #dbeafe; border-radius:16px; background:#f5f9ff; text-align:left; color:#334155; cursor:pointer; overflow-wrap:anywhere; }
    #cp-quiz-layout .quiz-choice:hover:not(:disabled), #cp-quiz-layout .quiz-choice:focus-visible { border-color:#60a5fa; }
    #cp-quiz-layout .quiz-choice[aria-pressed="true"] { border-color:#2563eb; background:#dbeafe; }
    #cp-quiz-layout .quiz-choice.is-correct { border-color:#10b981; background:#ecfdf5; }
    #cp-quiz-layout .quiz-choice.is-wrong { border-color:#fb7185; background:#fff1f2; }
    #cp-quiz-layout .quiz-choice:disabled { cursor:default; }
    #cp-quiz-layout .quiz-letter { width:32px; height:32px; border-radius:10px; display:grid; place-items:center; flex:none; background:#e0edff; color:#2563eb; font-weight:800; }
    #cp-quiz-layout .quiz-choice[aria-pressed="true"] .quiz-letter { color:white; background:#2563eb; }
    #quiz-number-grid { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:8px; }
    #quiz-number-grid button { aspect-ratio:1; border-radius:10px; border:1px solid #dbeafe; font-weight:800; color:#64748b; background:white; cursor:pointer; }
    #quiz-number-grid button.answered { background:#dbeafe; color:#1d4ed8; }
    #quiz-number-grid button.current { outline:2px solid #2563eb; outline-offset:1px; }
</style>
@endpush

@section('materi_content')
<div id="cp-quiz-layout" class="pb-4">
    <section class="bg-white/95 backdrop-blur-xs rounded-3xl rounded-tl-xl border-2 border-white shadow-soft-card p-4 sm:p-5 flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-blue-50 text-blue-600 inline-flex items-center justify-center shrink-0">◎</span>
                Quiz Pemrograman
            </h2>
            <span id="quiz-type" class="rounded-full bg-blue-50 px-3 py-1.5 text-xs text-blue-600 font-extrabold"></span>
        </div>
        <div class="rounded-2xl border border-blue-100 bg-[#f5f9ff] p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2 text-xs font-extrabold text-blue-600">
                <span id="quiz-position">SOAL 1 / {{ $questionCount }}</span><span id="quiz-points"></span>
            </div>
            <h3 id="quiz-prompt" class="mt-3 text-lg sm:text-xl font-extrabold text-slate-900 leading-relaxed whitespace-pre-wrap break-words"></h3>
        </div>
        <p id="quiz-hint" class="text-xs font-bold text-slate-500"></p>
        <div id="quiz-options" class="quiz-options" aria-label="Pilihan jawaban"></div>
        <p id="quiz-review" class="hidden rounded-2xl border border-blue-100 bg-blue-50 p-4 text-sm text-slate-700 whitespace-pre-wrap break-words" role="status"></p>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
            <button id="quiz-prev" type="button" class="rounded-full border border-slate-200 px-4 py-2 text-sm font-bold text-slate-600 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed">← Sebelumnya</button>
            <div class="flex flex-wrap items-center gap-2 ml-auto">
                <button id="quiz-clear" type="button" class="rounded-full border border-slate-200 px-4 py-2 text-sm font-bold text-slate-600 hover:bg-slate-50 disabled:opacity-40">Reset Jawaban</button>
                <button id="quiz-next" type="button" class="rounded-full bg-blue-600 hover:bg-blue-700 px-5 py-2 text-sm font-extrabold text-white disabled:bg-blue-300">Selanjutnya →</button>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
            <p id="quiz-submit-hint" class="text-xs text-slate-500">Jawab semua soal objektif. Uraian boleh kosong.</p>
            <button id="quiz-submit" type="button" disabled class="inline-flex items-center gap-2 rounded-full bg-blue-600 hover:bg-blue-700 disabled:bg-blue-300 text-white px-6 py-2.5 text-sm font-extrabold disabled:cursor-not-allowed"><x-icon name="check" class="h-4 w-4" /> Periksa Jawaban</button>
        </div>
    </section>
    <aside class="rounded-3xl border-2 border-white bg-white/95 p-5 sm:p-6 shadow-soft-card flex flex-col items-center text-center gap-4">
        <span class="self-start inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50 px-3 py-1.5 text-xs font-extrabold text-blue-600"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Quiz Pemrograman</span>
        <div class="flex h-40 w-40 items-center justify-center rounded-full border border-blue-100 bg-blue-50/70">
            <img id="quiz-mascot" src="{{ asset('images/mascot_think.png') }}" alt="Maskot CodePawth" class="h-32 w-32 object-contain">
        </div>
        <div class="space-y-2"><h3 class="text-xl font-extrabold leading-snug text-slate-900">Ayo jawab pertanyaannya!</h3><p class="text-sm leading-relaxed text-slate-500">Baca setiap soal dengan teliti, lalu pilih atau tulis jawabanmu.</p></div>
        <div class="w-full rounded-2xl border border-blue-100 bg-blue-50/60 p-4 text-left space-y-3">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-600"><span>Soal terjawab</span><span id="quiz-side-counter" class="font-extrabold text-blue-600">0 / {{ $questionCount }}</span></div>
            <div class="h-2.5 overflow-hidden rounded-full bg-blue-100"><div id="quiz-side-progress" class="h-full rounded-full bg-blue-600 transition-all" style="width:0%"></div></div>
            <p class="text-xs text-slate-500">Nilai minimal lulus: <strong>{{ $passingScore }}</strong></p>
        </div>
        <div class="w-full text-left space-y-3"><h4 class="text-sm font-extrabold text-slate-800">Navigasi Soal</h4><div id="quiz-number-grid"></div><p class="text-xs text-slate-500">Biru muda: sudah dijawab. Garis biru: soal aktif.</p></div>
        <div class="w-full rounded-2xl bg-slate-50 p-3 text-left text-xs leading-relaxed text-slate-600"><strong class="block mb-1 text-slate-800">Petunjuk</strong>Untuk soal pilihan banyak, pilih semua jawaban yang benar. Uraian bersifat opsional: terisi mendapat 50% bobot sebagai poin partisipasi, kosong 0 poin.</div>
    </aside>
</div>

<div id="quiz-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4" role="dialog" aria-modal="true" aria-labelledby="quiz-result-title">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl text-center space-y-4 max-h-[90vh] overflow-y-auto">
        <img id="quiz-result-mascot" src="{{ asset('images/mascot_happy.png') }}" alt="" class="w-24 h-24 mx-auto object-contain">
        <x-rating-stars id="quiz-stars" :value="0" :total="3" class="justify-center" />
        <h3 id="quiz-result-title" class="text-xl font-extrabold text-slate-900"></h3>
        <div id="quiz-result-score" class="text-4xl font-extrabold text-blue-600"></div>
        <p id="quiz-result-desc" class="text-sm text-slate-600 whitespace-pre-line"></p>
        <p id="quiz-save-note" class="text-xs text-slate-500"></p>
        @include('materi.navigasi-hasil-belajar', ['backUrl'=>$evaluationReturnUrl,'backLabel'=>$teacherEvaluation->visibility === 'public' ? 'Kembali ke Belajar Mandiri' : 'Kembali ke Peta Level','retryLabel'=>'Ulangi Quiz'])
        <button id="quiz-review-btn" type="button" class="w-full rounded-full border border-blue-100 bg-white py-2 px-3 text-sm font-bold text-blue-600">Lihat Jawaban</button>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const init = () => {
        const $ = id => document.getElementById(id);
        if (!$('cp-quiz-layout') || $('cp-quiz-layout').dataset.ready) return;
        $('cp-quiz-layout').dataset.ready = '1';
        const source = {{ Illuminate\Support\Js::from($quizQuestions) }};
        const pass = {{ (int) $passingScore }};
        const duration = {{ (int) $durationSeconds }};
        const assetBase = {{ Illuminate\Support\Js::from(asset('images')) }};
        const mascots = ['mascot_think.png','mascot_card.png','mascot_happy.png','mascot_run.png','mascot_what.png'];
        const labels = {single_choice:'Pilihan Ganda',multiple_choice:'Pilihan Banyak',true_false:'Benar / Salah',essay:'Uraian'};
        const questions = source.map(q => {
            const type = Object.hasOwn(labels,q.type) ? q.type : 'single_choice';
            return {type, prompt:String(q.prompt ?? ''), options:type === 'true_false' ? ['Benar','Salah'] : type === 'essay' ? [] : (q.options ?? []).map(String),
                keys:[...new Set((q.correct_answers ?? []).map(String))], points:Math.max(1,Math.min(100,Number(q.points)||10)), mascot:mascots.includes(q.mascot)?q.mascot:'mascot_think.png', explanation:String(q.explanation ?? '')};
        });
        let answers, index, finished, deadline, timer;
        const answered = i => questions[i].type === 'essay' ? answers[i].trim().length > 0 : answers[i].length > 0;
        const same = (q,a) => q.keys.length > 0 && q.keys.length === a.length && q.keys.every(k=>a.includes(k));
        const countAnswered = () => questions.filter((_,i)=>answered(i)).length;
        const missingRequired = () => questions.filter((q,i)=>q.type!=='essay' && !answered(i)).length;
        function progress() {
            const n = countAnswered(), total = questions.length;
            $('quiz-counter').textContent = $('quiz-side-counter').textContent = `${n} / ${total}`;
            $('quiz-progress').style.width = $('quiz-side-progress').style.width = `${n/total*100}%`;
            const missing = missingRequired();
            $('quiz-submit').disabled = finished || missing !== 0;
            $('quiz-submit-hint').textContent = finished ? 'Hasil latihan sudah diperiksa.' : missing===0 ? 'Siap diperiksa! Uraian boleh kosong.' : `Masih ada ${missing} soal objektif belum dijawab.`;
            $('quiz-clear').disabled = finished || !answered(index);
            const grid = $('quiz-number-grid'); grid.replaceChildren();
            questions.forEach((_,i)=>{
                const b=document.createElement('button'); b.type='button'; b.textContent=i+1;
                b.className=`${answered(i)?'answered ':''}${index===i?'current':''}`;
                b.setAttribute('aria-label',`Soal ${i+1}${answered(i)?', sudah dijawab':''}`);
                if(index===i) b.setAttribute('aria-current','step');
                b.onclick=()=>{index=i;render();}; grid.append(b);
            });
        }
        function render() {
            const q=questions[index], a=answers[index];
            $('quiz-type').textContent=labels[q.type]; $('quiz-position').textContent=`SOAL ${index+1} / ${questions.length}`;
            $('quiz-points').textContent=`${q.points} poin`; $('quiz-prompt').textContent=q.prompt;
            $('quiz-mascot').src=`${assetBase}/${q.mascot}`;
            $('quiz-hint').textContent={single_choice:'Pilih satu jawaban yang benar.',multiple_choice:'Pilih lebih dari satu jawaban yang benar.',true_false:'Pilih Benar atau Salah.',essay:'Opsional. Isi jawaban untuk mendapat 50% bobot soal.'}[q.type];
            const box=$('quiz-options'); box.replaceChildren(); box.className=q.type==='essay'?'':'quiz-options';
            if(q.type==='essay') {
                const t=document.createElement('textarea'); t.rows=5; t.maxLength=10000; t.value=a; t.disabled=finished;
                t.placeholder='Tulis jawabanmu di sini…'; t.className='w-full rounded-2xl border-2 border-blue-100 bg-slate-50 p-4 text-sm text-slate-800 outline-none focus:border-blue-500';
                t.setAttribute('aria-label','Jawaban uraian'); t.oninput=()=>{answers[index]=t.value;progress();}; box.append(t);
            } else q.options.forEach((v,i)=>{
                const key=String(i), b=document.createElement('button'); b.type='button'; b.className='quiz-choice'; b.disabled=finished;
                b.setAttribute('aria-pressed',String(a.includes(key)));
                if(finished && q.keys.includes(key)) b.classList.add('is-correct');
                if(finished && a.includes(key) && !q.keys.includes(key)) b.classList.add('is-wrong');
                const letter=document.createElement('span'); letter.className='quiz-letter';
                if(q.type==='true_false') letter.appendChild(window.createSvgIcon(i===0?'check':'x','h-3 w-3'));
                else letter.textContent='ABCD'[i];
                const value=document.createElement('span'); value.className='font-bold text-sm whitespace-pre-wrap'; value.textContent=v;
                b.append(letter,value); b.onclick=()=>{answers[index]=q.type==='multiple_choice'?(a.includes(key)?a.filter(x=>x!==key):[...a,key]):[key];render();}; box.append(b);
            });
            $('quiz-prev').disabled=index===0; $('quiz-next').disabled=index===questions.length-1;
            const review=$('quiz-review'); review.classList.toggle('hidden',!finished);
            if(finished) {
                if(q.type==='essay') {
                    review.textContent=answered(index)?'Uraian terisi: 50% bobot (poin partisipasi).':'Uraian kosong: 0 poin.';
                } else if(same(q,a)) {
                    window.setIconText(review,'check','Jawaban benar!');
                    if(q.explanation) review.append(document.createTextNode('\n'+q.explanation));
                } else {
                    review.textContent='Jawaban belum tepat.'+(q.explanation?'\n'+q.explanation:'');
                }
            }
            progress();
        }
        function tick() {
            const left=Math.max(0,Math.ceil((deadline-Date.now())/1000));
            $('quiz-timer').textContent=`${String(Math.floor(left/60)).padStart(2,'0')}:${String(left%60).padStart(2,'0')}`;
            $('quiz-timer-pill').classList.toggle('text-rose-600',left<=15);
            if(left===0 && !finished) finish(true);
        }
        async function finish(timeout=false) {
            if(finished)return;
            finished=true; clearInterval(timer);
            let earned=0,total=0,pending=0,correct=0,objective=0;
            questions.forEach((q,i)=>{total+=q.points;if(q.type==='essay'){if(answered(i))earned+=q.points/2;}else{objective++;if(same(q,answers[i])){earned+=q.points;correct++;}}});
            let score=Math.round(earned/total*100), savedClass=null;
            if(window.CLASS_LEARNING?.evaluationUrl){
                $('quiz-submit').disabled=true;
                try {savedClass=await window.CLASS_LEARNING.post(window.CLASS_LEARNING.evaluationUrl,{answers});score=savedClass.score;pending=savedClass.pending?1:0; (savedClass.review||[]).forEach((q,i)=>{if(questions[i]){questions[i].keys=(q.keys||[]).map(String);questions[i].explanation=String(q.explanation||'');}}); }
                catch(error){finished=false;deadline=Date.now()+Math.max(30,duration)*1000;timer=setInterval(tick,250);render();alert(error.message);return;}
            }
            $('quiz-score').textContent=score;
            const passed=savedClass?savedClass.passed:score>=pass, stars=!passed?(score>=50?1:0):savedClass?savedClass.stars:(score===100?3:2);
            window.renderRatingStars($('quiz-stars'), pending ? null : stars);
            $('quiz-result-title').textContent=pending?'Menunggu Koreksi Uraian':passed?'Selamat, Kamu Lulus!':timeout?'Waktu Habis!':'Upss, Kamu Belum Lulus!';
            $('quiz-result-score').textContent=score===null?'Menunggu nilai':`${score} / 100${pending?'*':''}`;
            $('quiz-result-desc').textContent=`Jawaban objektif benar: ${correct} / ${objective}.`+(pending?`\n*Skor sementara; ${pending} uraian belum dinilai.`:`\nSyarat lulus: ${pass}.`);
            $('quiz-result-mascot').src=`${assetBase}/${pending?'mascot_think.png':passed?'mascot_happy.png':'mascot_what.png'}`;
            const speech=$('materi-mascot-speech'); if(speech)speech.textContent=pending?'Uraian perlu diperiksa guru.':passed?'Hebat! Kamu lulus latihan ini!':'Tetap semangat belajar!';
            if(savedClass){$('quiz-result-desc').textContent=savedClass.pending?'Jawaban tersimpan. Guru akan memberi nilai akhir.':`Nilai tersimpan: ${score}/100.`+(passed && savedClass.completed && !window.MATERI_CTX.publicLearning?` Level tuntas — ${savedClass.stars} bintang!`:'');}
            if(!passed && !pending) $('quiz-result-desc').textContent+=`\nNilai minimal lulus: ${pass}. Yuk, coba lagi!`;
            const focus=window.configureLearningResult($('quiz-modal'),savedClass ?? {passed,pending:Boolean(pending)},start);
            $('quiz-save-note').textContent=savedClass?'Nilai disimpan oleh server. Uraian dinilai sebagai poin partisipasi.':'Pratinjau: hasil tidak disimpan ke database.';
            render(); $('quiz-modal').classList.remove('hidden'); $('quiz-modal').classList.add('flex'); focus.focus();
        }
        function closeModal(){ $('quiz-modal').classList.add('hidden'); $('quiz-modal').classList.remove('flex'); }
        function start(){clearInterval(timer);answers=questions.map(q=>q.type==='essay'?'':[]);index=0;finished=false;deadline=Date.now()+duration*1000;$('quiz-score').textContent='0';closeModal();render();tick();timer=setInterval(tick,250);}
        $('quiz-prev').onclick=()=>{if(index>0){index--;render();}};
        $('quiz-next').onclick=()=>{if(index<questions.length-1){index++;render();}};
        $('quiz-clear').onclick=()=>{if(!finished){answers[index]=questions[index].type==='essay'?'':[];render();}};
        $('quiz-submit').onclick=()=>{if(missingRequired()===0)finish();};
        $('quiz-review-btn').onclick=()=>{closeModal();index=0;render();$('quiz-prev').parentElement.scrollIntoView({block:'nearest'});};
        start();
    };
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
</script>
@endpush
