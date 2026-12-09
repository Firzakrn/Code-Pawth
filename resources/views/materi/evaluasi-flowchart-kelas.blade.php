@extends('layouts.materi')

@php
    $questionCount = 1;
    $passingScore = (int) ($teacherEvaluation->passing_score ?? 75);
    // Timer menampilkan waktu berlalu; tidak ada batas waktu dari editor Guru.
    $durationSeconds = 0;
@endphp

@section('title', 'Evaluasi: ' . $teacherEvaluation->title . ' — CodePawth')
@section('materi_step', 'evaluasi')
@section('materi_speech', 'Ayo susun flowchart-mu!')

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
                        <span id="flow-score">0</span> / 100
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
                    <div class="text-[11px] text-slate-500 font-medium">Susun diagram dan periksa jawaban</div>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3 flex-1 md:max-w-md">
            <div class="flex-1 h-2.5 bg-slate-100 rounded-full overflow-hidden p-0.5 border border-slate-200/60">
                <div id="flow-progress"
                    class="h-full bg-gradient-to-r from-blue-500 to-blue-600 rounded-full transition-all duration-300"
                    style="width: 0%;"></div>
            </div>
            <span id="flow-counter" class="text-xs font-extrabold text-slate-700 w-12 text-right">0 /
                {{ $questionCount }}</span>
        </div>
    </div>
@endsection

@section('materi_tab_right')
    <div id="flow-timer-pill" title="Waktu pengerjaan yang telah berlalu"
        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/90 border border-blue-100 text-blue-600 text-xs font-extrabold transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
        </svg>
        <span id="flow-timer">{{ sprintf('%02d:%02d', intdiv($durationSeconds, 60), $durationSeconds % 60) }}</span>
    </div>
@endsection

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

    #cp-flow-workspace {display:grid;grid-template-columns:minmax(0,1fr);gap:20px;align-items:stretch;min-width:0}
    #cp-flow-workspace > section {min-width:0;display:flex;flex-direction:column;gap:12px}
    @media(min-width:1100px){#cp-flow-workspace{grid-template-columns:repeat(2,minmax(0,1fr));}}
    #cp-flow-workspace .cb-code {min-height:220px;}
    #cp-flow-workspace .cb-canvas {background-color:white;background-image:radial-gradient(#dbeafe 1px,transparent 1px);background-size:16px 16px;}
    #cp-flow-workspace .cb-btn:focus-visible,#cp-flow-workspace .cb-palette button:focus-visible{outline:2px solid #2563eb;outline-offset:2px}
    #cp-flow-workspace .cb-btn:disabled{opacity:.45;cursor:not-allowed}
</style>
@endpush

@section('materi_content')
<div id="cp-flow-page" class="space-y-4 pb-5 min-w-0">
    <section class="bg-white/95 border-2 border-white shadow-soft-card rounded-3xl rounded-tl-xl p-4 sm:p-5 flex items-center gap-4 sm:gap-6">
        <div class="flex-1 min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2"><span class="rounded-full bg-blue-50 border border-blue-100 text-blue-600 text-xs font-extrabold px-3 py-1.5">◎ Evaluasi Flowchart</span><span class="text-xs font-bold text-slate-500">Soal 1 / 1 · {{ $flowQuestion['points'] }} poin</span></div>
            <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 whitespace-pre-wrap break-words">{{ $flowQuestion['prompt'] }}</h2>
            <p class="text-xs sm:text-sm text-slate-500">Pilih bentuk, isi teks, geser ke posisi yang sesuai, dan hubungkan menggunakan panah. Kode Python akan muncul otomatis.</p>
        </div>
        <img src="{{ asset('images/mascot_think.png') }}" class="w-16 h-16 sm:w-24 sm:h-24 object-contain shrink-0" alt="Maskot CodePawth">
    </section>
    <div id="cp-flow-workspace">
        <section class="bg-white/95 border-2 border-white rounded-3xl shadow-soft-card p-4 sm:p-5">
            <div class="border-b border-slate-100 pb-3 flex items-center justify-between gap-2 flex-wrap"><div><h3 class="text-base font-extrabold text-slate-900">◎ Susun Flowchart</h3><p class="text-xs text-slate-500 mt-1">Buat diagram jawabanmu sendiri.</p></div><button id="cb-reset" type="button" class="cb-btn">↻ Reset Diagram</button></div>
            <div id="cb-builder-panel" class="cb-surface">
                <strong class="text-xs font-extrabold text-blue-700">Tambah Bentuk Flowchart</strong>
                <div id="cb-palette" class="cb-palette mt-3" aria-label="Pilihan bentuk flowchart"></div>
                <svg id="cb-svg" class="cb-canvas" viewBox="0 0 680 555" role="group" aria-label="Kanvas flowchart jawaban siswa">
                    <defs><marker id="cb-arrow" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto"><path d="M0 0 L10 5 L0 10 Z" fill="#60a5fa"/></marker></defs>
                    <g id="cb-edges"></g><g id="cb-nodes"></g>
                </svg>
                <div class="cb-row"><label for="cb-label" class="text-xs font-bold text-slate-700">Teks bentuk:</label><input id="cb-label" maxlength="500" type="text" class="cb-input" placeholder="Pilih bentuk untuk mengedit"><button id="cb-delete" type="button" class="cb-btn">Hapus Bentuk</button></div>
                <div class="cb-row"><select id="cb-edge-label" class="cb-select" aria-label="Label panah"><option value="">Panah biasa</option><option value="Ya">Ya</option><option value="Tidak">Tidak</option><option value="True">True</option><option value="False">False</option></select><button id="cb-link" class="cb-btn cb-primary inline-flex items-center gap-1" type="button"><x-icon name="flowchart" class="h-4 w-4" /> Hubungkan</button><button id="cb-remove-edge" class="cb-btn" type="button">Hapus Panah Keluar</button></div>
                <p id="cb-node-hint" class="cb-help"></p><p id="cb-notice" class="cb-help" aria-live="polite">Klik bentuk asal, tekan Hubungkan, lalu pilih bentuk tujuan.</p>
            </div>
        </section>
        <section class="bg-white/95 border-2 border-white rounded-3xl shadow-soft-card p-4 sm:p-5">
            <div class="border-b border-slate-100 pb-3"><h3 class="text-base font-extrabold text-slate-900">&lt;/&gt; Preview Python</h3><p class="text-xs text-slate-500 mt-1">Kode dibuat dari diagram yang kamu susun, bukan kunci guru.</p></div>
            <div id="cb-code-panel">
                <div class="cb-darkbar flex flex-wrap items-center justify-between gap-2"><span class="inline-flex items-center gap-2"><x-icon name="terminal-lights" class="h-3 w-11" /> main.py</span><span id="cb-code-status" class="text-[11px] text-emerald-300"></span></div>
                <textarea id="cb-example-code" class="cb-code" readonly spellcheck="false" aria-label="Kode Python dari jawaban siswa"></textarea>
                <p id="cb-code-issues" class="cb-help" role="status"></p>
            </div>
            <section id="cb-run-panel" class="bg-[#0F172A] text-white border border-slate-800 rounded-2xl px-4 py-4" aria-label="Uji program">
                <div class="flex justify-between gap-2 items-center flex-wrap mb-3"><strong class="text-[11px] text-slate-300 tracking-wide">›_ OUTPUT KONSOL</strong><span id="cb-run-status" class="text-[11px] text-slate-400">Siap diuji</span></div>
                <div class="flex gap-3 items-end flex-wrap mb-3"><label for="cb-run-input" class="flex-1 min-w-[130px] text-[11px] font-semibold text-slate-300">Input Pengujian<textarea id="cb-run-input" rows="2" maxlength="2000" spellcheck="false" class="block w-full mt-1.5 rounded-xl border border-slate-700 bg-slate-950 text-amber-300 px-3 py-2 font-mono text-sm resize-y focus:outline-none focus:border-blue-400" placeholder="Satu nilai per baris">{{ $flowQuestion['sample_input'] }}</textarea></label><button type="button" id="cb-run-button" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-4 py-3 text-white text-xs font-extrabold"><x-icon name="play" class="h-3 w-3" /> Jalankan Program</button></div>
                <pre id="cb-run-output" class="bg-[#020617] rounded-xl border border-slate-800 p-3 min-h-[75px] text-xs text-slate-300 font-mono whitespace-pre-wrap break-words overflow-x-auto">Klik Jalankan Program untuk melihat hasil.</pre>
                <p class="text-slate-400 mt-2 text-[11px]">Simulasi Python dasar, bukan interpreter Python lengkap.</p>
            </section>
            @if(trim($flowQuestion['starter_code']) !== '')
            <details class="cb-surface"><summary class="text-xs font-bold text-blue-700 cursor-pointer">Petunjuk dari Guru</summary><pre class="mt-3 text-xs text-slate-700 font-mono whitespace-pre-wrap break-words">{{ $flowQuestion['starter_code'] }}</pre></details>
            @endif
            <div class="rounded-2xl bg-[#f3f8ff] border border-blue-100 p-3 flex gap-3 items-center mt-auto"><img src="{{ asset('images/mascot_card.png') }}" alt="" class="w-14 h-14 object-contain shrink-0"><div><p class="text-sm font-extrabold text-slate-800">Semangat menyusun algoritma!</p><p class="text-xs text-slate-500 mt-1">Uji program sebelum memeriksa jawaban.</p></div></div>
        </section>
    </div>
    <section class="rounded-3xl bg-white/95 border-2 border-white shadow-soft-card p-4 sm:p-5 space-y-3">
        <div id="flow-result" hidden class="rounded-2xl border border-blue-100 bg-blue-50 p-4 text-sm font-bold whitespace-pre-wrap" role="status"></div>
        <div class="flex flex-wrap items-center justify-between gap-3"><p class="text-xs text-slate-500 flex-1">Diagram siswa diperiksa menggunakan acuan Guru. Solusi alternatif menunggu koreksi Guru.</p><a href="{{ $evaluationReturnUrl }}" class="rounded-full border border-slate-200 px-5 py-3 text-sm font-bold text-slate-600 hover:bg-slate-50">Kembali</a><button id="flow-check" type="button" class="inline-flex items-center gap-2 rounded-full bg-blue-600 hover:bg-blue-700 px-6 py-3 text-white text-sm font-extrabold disabled:opacity-50"><x-icon name="check" class="h-4 w-4" /> Periksa Jawaban</button></div>
    </section>
</div>
<div id="flow-result-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4" role="dialog" aria-modal="true" aria-labelledby="flow-result-title">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl text-center space-y-4 max-h-[90vh] overflow-y-auto">
        <img id="flow-result-mascot" src="{{ asset('images/mascot_happy.png') }}" alt="" class="w-24 h-24 mx-auto object-contain">
        <x-rating-stars id="flow-result-stars" :value="0" :total="3" class="justify-center" />
        <h3 id="flow-result-title" class="text-xl font-extrabold text-slate-900"></h3>
        <div id="flow-result-score" class="text-4xl font-extrabold text-blue-600"></div>
        <p id="flow-result-description" class="text-sm text-slate-600"></p>
        @include('materi.navigasi-hasil-belajar', ['backUrl'=>$evaluationReturnUrl,'backLabel'=>$teacherEvaluation->visibility === 'public'?'Kembali ke Belajar Mandiri':'Kembali ke Peta Level'])
    </div>
</div>
@endsection

@push('scripts')
<script>
(function(){
    if(window.__cpStudentFlowchartEvaluationV1)return;
    window.__cpStudentFlowchartEvaluationV1=true;
    function initBuilder(){
        const byId=id=>document.getElementById(id);
        if(!byId('cp-flow-page'))return;
        const defaultGraph = () => ({
            nodes: [
                {id:'start', type:'start', label:'Mulai', x:340, y:110},
                {id:'end', type:'end', label:'Selesai', x:340, y:445}
            ],
            edges: []
        });
        let graph=defaultGraph();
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
        const saveGraph = () => {};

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
        const ends = nodes.filter(node => node.type === 'end');
        if (ends.length !== 1) addProblem('Flowchart memerlukan tepat satu bentuk Selesai.');
        if (ends[0] && (!visited.has(ends[0].id) || exits(ends[0].id).length)) addProblem('Selesai harus terhubung dan tidak memiliki panah keluar.');
        if (starts[0] && edges.some(edge => edge.target === starts[0].id)) addProblem('Mulai tidak boleh memiliki panah masuk.');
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
                result.problems.unshift('Flowchart membutuhkan setidaknya satu bentuk Input, Proses, Output, atau Kondisi.');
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
                valid ? 'Alur siap diuji' : `${currentProblems.length} hal perlu diperiksa`,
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
            nodeLayer.innerHTML = graph.nodes.map(node => `<g tabindex="0" role="button" aria-label="${escapeXml(node.label)}" data-node="${escapeXml(node.id)}" transform="translate(${node.x},${node.y})">` +
                shapeSvg(node.type, selected===node.id) + labelSvg(node.label) + '</g>').join('');
            const current=getNode(selected);
            if (labelInput.value !== (current?.label || '')) labelInput.value=current?.label || '';
            labelInput.disabled = !current;
            saveGraph();
            regenerateCode();
            const signature = JSON.stringify([graph.nodes.map(({id,type,label})=>({id,type,label})),graph.edges]);
            if (lastSignature !== signature) { lastSignature = signature; revision++; clearGrade(); }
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
        svg.addEventListener('keydown', event => { const group=event.target.closest('[data-node]'); if(group && ['Enter',' '].includes(event.key)){event.preventDefault(); chooseNode(group.dataset.node); Array.from(nodeLayer.querySelectorAll('[data-node]')).find(el=>el.dataset.node===selected)?.focus();} });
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
            const {w,h}=shapeSize(node.type);
            node.x=Math.max(w/2+4,Math.min(676-w/2,Math.round(p.x-dragging.dx)));
            node.y=Math.max(h/2+4,Math.min(551-h/2,Math.round(p.y-dragging.dy)));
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

        function clearGrade(){
            byId('flow-result').hidden=true;
            byId('flow-score').textContent='0';
            byId('flow-progress').style.width='0%';
            byId('flow-counter').textContent='0 / 1';
        }
        let lastSignature=null, revision=0;
        const answerDigest = @json($flowAnswerDigest);
        const passingScore = @json($passingScore);
        const resultBox = byId('flow-result');
        const checkButton = byId('flow-check');
        function showResult(message, mode){
            resultBox.hidden=false;
            resultBox.className='rounded-2xl border p-4 text-sm font-bold whitespace-pre-wrap '+(mode==='success'?'bg-emerald-50 text-emerald-800 border-emerald-200':mode==='error'?'bg-rose-50 text-rose-800 border-rose-200':'bg-blue-50 text-blue-800 border-blue-200');
            resultBox.textContent=message;
        }
        function openFlowResult(result, preview = false){
            const modal=byId('flow-result-modal'), stars=result.passed?Number(result.stars || 0):(result.score>=50?1:0);
            byId('flow-result-mascot').src=result.passed ? @json(asset('images/mascot_happy.png')) : @json(asset('images/mascot_what.png'));
            window.renderRatingStars(byId('flow-result-stars'), result.pending ? null : stars);
            byId('flow-result-title').textContent=result.pending?'Menunggu Koreksi Guru':result.passed?'Selamat, Kamu Lulus!':'Upss, Kamu Belum Lulus!';
            byId('flow-result-score').textContent=result.pending?'—':`${result.score} / 100`;
            byId('flow-result-description').textContent=preview?'Pratinjau guru — nilai tidak disimpan.':result.pending?'Diagram tersimpan. Guru akan memeriksa jawabanmu.':`Nilai ${result.score}/100 tersimpan.`+(result.passed && result.completed && !window.MATERI_CTX.publicLearning?` Level tuntas — ${stars} bintang!`:'');
            const focus=window.configureLearningResult(modal,preview?{passed:result.passed,pending:false}:result,()=>location.reload());
            modal.classList.remove('hidden');modal.classList.add('flex');focus.focus();
        }
        checkButton.addEventListener('click', async () => {
            if(currentProblems.length){showResult('Perbaiki diagram dahulu:\n'+currentProblems.join('\n'),'error');return;}
            if(window.CLASS_LEARNING?.evaluationUrl){
                checkButton.disabled=true;
                try{const result=await window.CLASS_LEARNING.post(window.CLASS_LEARNING.evaluationUrl,{answers:{graph}});byId('flow-score').textContent=result.score ?? '—';byId('flow-progress').style.width='100%';byId('flow-counter').textContent='1 / 1';showResult(result.pending?'Diagram tersimpan, menunggu koreksi Guru.':`Nilai ${result.score}/100 tersimpan.`+(result.passed && result.completed && !window.MATERI_CTX.publicLearning?` Level tuntas — ${result.stars} bintang!`:''),result.passed?'success':'info');openFlowResult(result);}
                catch(error){showResult(error.message,'error');}finally{checkButton.disabled=false;}return;
            }
            if(!answerDigest){showResult('Guru belum menyimpan kode acuan. Diagram dapat diuji, tetapi belum bisa dinilai.','info');return;}
            if(!window.crypto?.subtle){showResult('Pemeriksaan latihan memerlukan HTTPS atau localhost.','info');return;}
            const checkedRevision=revision;
            checkButton.disabled=true;
            try {
                const normalized=codeField.value.replace(/\r\n?/g,'\n').trim();
                const buffer=await crypto.subtle.digest('SHA-256',new TextEncoder().encode(normalized));
                if(checkedRevision!==revision)return;
                const digest=Array.from(new Uint8Array(buffer),b=>b.toString(16).padStart(2,'0')).join('');
                const same=digest===answerDigest;
                byId('flow-score').textContent=same?'100':'0';
                byId('flow-progress').style.width='100%';
                byId('flow-counter').textContent='1 / 1';
                showResult(same ? 'Hebat! Kode jawaban sesuai acuan Guru. Skor 100/100 — '+(100>=passingScore?'Lulus':'Belum lulus')+'.' : 'Kode belum sama dengan acuan Guru. Skor pencocokan 0/100. Jika programmu menghasilkan solusi lain yang benar, mintalah Guru memeriksanya.',same?'success':'info');
                openFlowResult({score:same?100:0,passed:same && 100>=passingScore,stars:same && 100>=passingScore?3:0},true);
            } catch(error){showResult('Pemeriksaan jawaban gagal. Coba lagi.','error');}
            finally{checkButton.disabled=false;}
        });
        const started=Date.now();
        function tick(){const elapsed=Math.max(0,Math.floor((Date.now()-started)/1000));byId('flow-timer').textContent=String(Math.floor(elapsed/60)).padStart(2,'0')+':'+String(elapsed%60).padStart(2,'0');}
        tick(); setInterval(tick,1000);
        byId('cb-reset').addEventListener('click',()=>{
            if(!confirm('Reset semua bentuk dan panah ke kondisi awal?'))return;
            graph=defaultGraph();selected=graph.nodes[0].id;linking=null;dragging=null;nextId=1;
            notice.textContent='Diagram telah direset.';renderGraph();clearGrade();
            runOutput.textContent='Klik Jalankan Program untuk melihat hasil.';runStatus.textContent='Siap diuji';runStatus.style.color='';
        });
        renderGraph();
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initBuilder,{once:true});else initBuilder();
})();
</script>
@endpush
