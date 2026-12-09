@extends('layouts.materi')

@if(isset($teacherMaterial) && isset($teacherCoding))
@php
    $coding = $teacherCoding ?? [];
    $graph = $coding['flowchart'] ?? null;
    $hasGraph = is_array($graph) && !empty($graph['nodes']) && is_array($graph['edges'] ?? null);
    // Controller strips example_code for students when the teacher has not enabled it.
    $example = (string) ($coding['example_code'] ?? '');
    $hasExample = trim($example) !== '';
    $initialCode = $hasExample ? $example : (string) ($coding['starter_code'] ?? '');
@endphp

@section('title', 'Praktik Coding Python — CodePawth')
@section('materi_step', 'coding')
@section('materi_speech', 'Pelajari flowchart, pahami kode Python, lalu uji programnya!')

@section('materi_stats')
    <div
        class="bg-white/95 rounded-2xl border border-white shadow-soft-card px-5 py-3 flex flex-wrap items-center justify-between gap-3 shrink-0">
        <div class="flex items-center gap-3">
            <span
                class="w-9 h-9 rounded-xl bg-blue-50 flex items-center justify-center text-blue-600 font-extrabold">&lt;/&gt;</span>
            <div>
                <div class="text-sm font-extrabold text-slate-900">{{ $teacherMaterial->title }}</div>
                <div class="text-xs text-slate-500">Praktik Coding Python · Materi Guru</div>
            </div>
        </div>
        <div class="flex items-center gap-3 text-xs font-bold text-blue-700">
            <span>{{ $hasGraph ? count($graph['nodes']) : 0 }} simbol</span><span>·</span>
            <span id="cg-practice-state">Belum diuji</span>
        </div>
    </div>
@endsection

@section('materi_tab_right')
    <span
        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-blue-100 text-blue-600 text-xs font-extrabold"><span
            class="w-2 h-2 rounded-full bg-emerald-500"></span>Python 3</span>
@endsection

@section('materi_content')
    <div
        class="flex-1 min-h-0 bg-white/95 rounded-3xl rounded-tl-xl border-2 border-white shadow-soft-card p-4 sm:p-5 overflow-y-auto space-y-4">
        <section class="rounded-2xl border border-blue-100 bg-[#F4F8FF] p-4 flex items-center gap-4">
            <div class="flex-1 min-w-0">
                <h2 class="font-extrabold text-slate-900">Instruksi Materi</h2>
                <p class="text-sm text-slate-600 mt-1 whitespace-pre-wrap break-words">
                    {{ $coding['instruction'] ?? 'Pelajari alur flowchart berikut dan coba jalankan program.' }}</p>
            </div>
            <img src="{{ asset('images/mascot_think.png') }}" alt="" class="w-16 h-16 object-contain shrink-0">
        </section>
        @unless ($hasGraph)
            <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4 text-sm text-amber-800">Diagram materi ini belum
                tersimpan. Guru perlu membuka kembali editor materi dan menyimpan flowchart. Contoh bawaan tidak ditampilkan
                agar tidak membingungkan siswa.</div>
        @endunless
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
            <section class="min-w-0 space-y-3">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <span
                        class="inline-flex items-center gap-1 rounded-full px-3 py-2 bg-blue-50 border border-blue-100 text-blue-700 font-extrabold text-xs"><x-icon name="flowchart" class="h-4 w-4" />
                        Alur Flowchart Guru</span>
                    <span class="text-xs text-slate-500">Diagram referensi</span>
                </div>
                <div class="rounded-2xl border border-blue-200 bg-[#F3F8FF] p-3">
                    <svg id="cg-svg" class="block w-full h-auto bg-white rounded-xl border border-dashed border-blue-200"
                        viewBox="0 0 680 555" role="img" aria-label="Diagram flowchart yang dibuat guru">
                        <defs>
                            <marker id="cg-arrow" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7"
                                markerHeight="7" orient="auto-start-reverse">
                                <path d="M0 0 L10 5 L0 10 Z" fill="#60a5fa" />
                            </marker>
                        </defs>
                        <g id="cg-edges"></g>
                        <g id="cg-nodes"></g>
                    </svg>
                    <p id="cg-node-info" class="text-xs text-slate-500 mt-3 break-words" aria-live="polite">Klik simbol
                        untuk membaca teks lengkapnya. Diagram ini tidak mengubah materi guru.</p>
                </div>
            </section>
            <section class="min-w-0 space-y-3">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <strong class="text-blue-700 text-xs">
                        {{ $hasExample ? 'Preview Python Otomatis' : 'Editor Python Siswa' }}</strong>
                    <span
                        class="rounded-full bg-blue-50 border border-blue-100 px-3 py-2 text-blue-700 text-xs font-bold">Python
                        3 · Dari Flowchart</span>
                </div>
                <div class="rounded-2xl overflow-hidden bg-[#0f172a] border border-slate-800">
                    <div
                        class="bg-[#1e293b] px-4 py-3 flex flex-wrap justify-between items-center gap-2 text-slate-200 font-mono text-xs font-bold">
                        <span class="inline-flex items-center gap-2"><x-icon name="terminal-lights" class="h-3 w-11" /> main.py</span><span
                            class="text-emerald-300">{{ $hasExample ? 'Kode dari materi guru' : 'Tulis kodemu' }}</span>
                    </div>
                    <textarea id="cg-code" @readonly($hasExample) spellcheck="false" maxlength="30000" aria-label="Kode Python"
                        class="block w-full min-h-[290px] resize-y bg-[#0f172a] text-emerald-200 p-4 font-mono text-sm leading-7 outline-none"
                        placeholder="# Tulis kode Python sesuai flowchart">{{ $initialCode }}</textarea>
                </div>
                @unless ($hasExample)
                    <p class="text-xs text-slate-500">Guru tidak menampilkan contoh kode atau contoh belum tersimpan. Tulis
                        program sesuai diagram dan petunjuk.</p>
                @endunless
                <section class="rounded-2xl bg-[#0f172a] border border-slate-800 p-4 text-white space-y-3">
                    <div class="flex justify-between flex-wrap gap-2 text-xs"><strong class="text-slate-300">›_ OUTPUT
                            KONSOL</strong><span id="cg-run-status" class="text-slate-400">Siap diuji</span></div>
                    <div class="flex flex-wrap gap-2 items-end"><label
                            class="flex-1 min-w-[140px] text-xs text-slate-300">Input Pengujian (satu nilai per baris)
                            <textarea id="cg-input" rows="2"
                                class="block w-full mt-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-amber-300 font-mono resize-y">{{ $coding['test_input'] ?? '' }}</textarea>
                        </label>
                        <button type="button" id="cg-run"
                            class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 rounded-xl px-4 py-3 text-white text-xs font-extrabold"><x-icon name="play" class="h-3 w-3" />
                            Jalankan Program</button>
                    </div>
                    <pre id="cg-output"
                        class="bg-slate-950 rounded-xl border border-slate-800 p-3 min-h-[75px] text-xs font-mono text-slate-300 whitespace-pre-wrap break-words"
                        aria-live="polite">Klik Jalankan Program untuk melihat hasil.</pre>
                    <p class="text-[11px] text-slate-400">Simulasi lokal Python dasar; bukan eksekusi Python bebas. Hasil
                        uji bukan nilai evaluasi.</p>
                </section>
            </section>
        </div>
        <div class="border-t border-blue-100 pt-4 flex flex-wrap justify-end gap-2 items-center">
            <button type="button" id="cg-reset"
                class="rounded-full px-5 py-3 bg-slate-100 text-slate-700 text-xs font-bold">Reset Uji</button>
            <a id="cg-next" href="{{ $lessonReturnUrl ?? url('/') }}"
                class="rounded-full px-5 py-3 bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold">Kembali</a>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            function init() {
                const $ = id => document.getElementById(id);
                if (!$('cg-svg') || $('cg-svg').dataset.ready) return;
                $('cg-svg').dataset.ready = '1';
                const saved = {{ \Illuminate\Support\Js::from($hasGraph ? $graph : ['nodes' => [], 'edges' => []]) }};
                const initialCode = $('cg-code').value;
                const initialInput = $('cg-input').value;
                const nodes = (Array.isArray(saved.nodes) ? saved.nodes : []).filter(n => n && Number.isFinite(Number(n
                    .x)) && Number.isFinite(Number(n.y))).map(n => ({
                    id: String(n.id),
                    type: String(n.type),
                    label: String(n.label ?? ''),
                    x: Number(n.x),
                    y: Number(n.y)
                }));
                const edges = Array.isArray(saved.edges) ? saved.edges : [];
                const graph = {
                    nodes,
                    edges
                };
                const getNode = id => nodes.find(n => n.id === String(id));
                const escapeXml = value => String(value).replace(/[&<>"']/g, ch => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                } [ch]));
                const shapeSize = type => ({
                    w: type === 'decision' ? 196 : type === 'connector' ? 62 : 164,
                    h: type === 'decision' ? 84 : type === 'connector' ? 62 : 66
                });
                let selected = null;

                function shapeSvg(type, isSelected = false) {
                    const {
                        w,
                        h
                    } = shapeSize(type), x = -w / 2, y = -h / 2;
                    const attrs =
                        `fill="white" stroke="${isSelected ? '#2563eb' : '#93c5fd'}" stroke-width="${isSelected ? 4 : 2.5}"`;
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
                    const lines = words.slice(0, 3).map(s => s.trim());
                    const startY = -((lines.length - 1) * 9);
                    return `<text text-anchor="middle" fill="#1e293b" font-size="15" font-weight="700" y="${startY}">` +
                        lines.map((line, i) => `<tspan x="0" dy="${i ? 18 : 0}">${escapeXml(line)}</tspan>`).join('') +
                        '</text>';
                }

                function renderGraph() {
                    $('cg-edges').innerHTML = edges.map(edge => {
                        const source = getNode(edge.source),
                            target = getNode(edge.target);
                        if (!source || !target) return '';
                        const dx = target.x - source.x,
                            dy = target.y - source.y,
                            len = Math.hypot(dx, dy) || 1;
                        const sx = source.x + dx / len * 38,
                            sy = source.y + dy / len * 38;
                        const tx = target.x - dx / len * 48,
                            ty = target.y - dy / len * 39;
                        return `<path d="M${sx} ${sy}L${tx} ${ty}" fill="none" stroke="#60a5fa" stroke-width="3" marker-end="url(#cg-arrow)"/>` +
                            `<text x="${(sx+tx)/2}" y="${(sy+ty)/2-8}" font-size="15" text-anchor="middle" fill="#2563eb" font-weight="700">${escapeXml(edge.label || '')}</text>`;
                    }).join('');
                    $('cg-nodes').innerHTML = nodes.map(node =>
                        `<g data-node="${escapeXml(node.id)}" transform="translate(${node.x},${node.y})" tabindex="0" role="button" aria-label="${escapeXml(node.label)}" style="cursor:pointer">` +
                        shapeSvg(node.type, selected === node.id) + labelSvg(node.label) + '</g>').join('');
                }

                function selectNode(event) {
                    const target = event.target.closest('[data-node]');
                    if (!target) return;
                    const node = getNode(target.dataset.node);
                    if (!node) return;
                    selected = node.id;
                    $('cg-node-info').textContent = node.label || '(Simbol tanpa teks)';
                    renderGraph();
                    if (event.type === 'keydown')[...$('cg-nodes').querySelectorAll('[data-node]')].find(el => el
                        .dataset.node === selected)?.focus();
                }
                $('cg-svg').addEventListener('click', selectNode);
                $('cg-svg').addEventListener('keydown', e => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        selectNode(e);
                    }
                });
                renderGraph();

                function simulatePythonSubset(source, rawInput) {
                    if (source.length > 30000) throw new Error('Kode terlalu panjang untuk simulasi.');
                    const supplied = String(rawInput).replace(/\r/g, '').split('\n');
                    const variables = Object.create(null);
                    const messages = [];
                    let inputAt = 0;
                    let instructions = 0;
                    const maxInstructions = 250;
                    const pyString = value => value === true ? 'True' : value === false ? 'False' : value === null ?
                        'None' : String(value);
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
                            if (/\s/.test(src[pos])) {
                                pos++;
                                continue;
                            }
                            const rest = src.slice(pos);
                            const number = /^(?:\d+(?:\.\d*)?|\.\d+)/.exec(rest);
                            if (number) {
                                tokens.push({
                                    t: 'number',
                                    v: Number(number[0])
                                });
                                pos += number[0].length;
                                continue;
                            }
                            const ident = /^[A-Za-z_]\w*/.exec(rest);
                            if (ident) {
                                tokens.push({
                                    t: 'id',
                                    v: ident[0]
                                });
                                pos += ident[0].length;
                                continue;
                            }
                            if (rest[0] === '"' || rest[0] === "'") {
                                const quote = rest[0];
                                let at = 1,
                                    out = '',
                                    closed = false;
                                while (at < rest.length) {
                                    const ch = rest[at++];
                                    if (ch === quote) {
                                        closed = true;
                                        break;
                                    }
                                    if (ch === '\\') {
                                        if (at >= rest.length) throw new Error('Teks memiliki escape tidak lengkap.');
                                        const escaped = rest[at++];
                                        out += ({
                                            n: '\n',
                                            t: '\t',
                                            r: '\r',
                                            '\\': '\\',
                                            '"': '"',
                                            "'": "'"
                                        })[escaped] ?? escaped;
                                    } else out += ch;
                                }
                                if (!closed) throw new Error('Tanda kutip pada ekspresi belum ditutup.');
                                tokens.push({
                                    t: 'string',
                                    v: out
                                });
                                pos += at;
                                continue;
                            }
                            const op = ['**', '//', '>=', '<=', '==', '!=', '+', '-', '*', '/', '%', '(', ')', ',', '>',
                                '<'
                            ].find(x => rest.startsWith(x));
                            if (!op) throw new Error('Operator atau karakter belum didukung: ' + rest.slice(0, 12));
                            tokens.push({
                                t: 'op',
                                v: op
                            });
                            pos += op.length;
                        }
                        let at = 0;
                        const see = () => tokens[at]?.v;
                        const take = value => see() === value ? (at++, true) : false;
                        const required = value => {
                            if (!take(value)) throw new Error('Diharapkan tanda ' + value + ' dalam ekspresi.');
                        };

                        function primary() {
                            const token = tokens[at++];
                            if (!token) throw new Error('Ekspresi Python tidak lengkap.');
                            if (token.t === 'number' || token.t === 'string') return token.v;
                            if (token.v === '(') {
                                const inner = orExpr();
                                required(')');
                                return inner;
                            }
                            if (token.t !== 'id') throw new Error('Ekspresi belum didukung pada ' + token.v);
                            if (token.v === 'True') return true;
                            if (token.v === 'False') return false;
                            if (token.v === 'None') return null;
                            if (take('(')) {
                                const args = [];
                                if (!take(')')) {
                                    do {
                                        args.push(orExpr());
                                    } while (take(','));
                                    required(')');
                                }
                                if (token.v === 'input') {
                                    if (args.length > 1) throw new Error('input() hanya menerima satu prompt.');
                                    return getInput();
                                }
                                if (token.v === 'int') {
                                    if (args.length !== 1 || !/^[+-]?\d+$/.test(pyString(args[0]).trim()))
                                    throw new Error('int() membutuhkan bilangan bulat yang valid.');
                                    return Number(args[0]);
                                }
                                if (token.v === 'float') {
                                    if (args.length !== 1 || !String(args[0]).trim() || !Number.isFinite(Number(args[
                                            0]))) throw new Error('float() membutuhkan angka yang valid.');
                                    return Number(args[0]);
                                }
                                if (token.v === 'str') {
                                    if (args.length !== 1) throw new Error('str() membutuhkan satu nilai.');
                                    return pyString(args[0]);
                                }
                                if (token.v === 'abs' && args.length === 1 && typeof args[0] === 'number') return Math
                                    .abs(args[0]);
                                if (token.v === 'round' && args.length === 1 && typeof args[0] === 'number') return Math
                                    .round(args[0]);
                                throw new Error('Fungsi ' + token.v + '() belum didukung simulasi.');
                            }
                            if (!Object.hasOwn(variables, token.v)) throw new Error('Variabel ' + token.v +
                                ' belum diberi nilai.');
                            return variables[token.v];
                        }

                        function unary() {
                            if (take('+')) return Number(unary());
                            if (take('-')) return -Number(unary());
                            return primary();
                        }

                        function power() {
                            let left = unary();
                            if (take('**')) left = Number(left) ** Number(power());
                            return left;
                        }

                        function term() {
                            let left = power();
                            while (['*', '/', '//', '%'].includes(see())) {
                                const op = tokens[at++].v,
                                    right = power();
                                if (typeof left !== 'number' || typeof right !== 'number') throw new Error(
                                    'Operasi aritmetika membutuhkan angka.');
                                if (['/', '//', '%'].includes(op) && right === 0) throw new Error(
                                    'Tidak bisa dibagi nol.');
                                left = op === '*' ? left * right : op === '/' ? left / right : op === '//' ? Math.floor(
                                    left / right) : ((left % right) + right) % right;
                            }
                            return left;
                        }

                        function addition() {
                            let left = term();
                            while (['+', '-'].includes(see())) {
                                const op = tokens[at++].v,
                                    right = term();
                                if (op === '+' && typeof left === 'string' && typeof right === 'string') left += right;
                                else if (typeof left === 'number' && typeof right === 'number') left = op === '+' ?
                                    left + right : left - right;
                                else throw new Error('Operator + atau - memerlukan dua angka atau dua teks.');
                            }
                            return left;
                        }

                        function comparison() {
                            let left = addition();
                            while (['==', '!=', '>', '<', '>=', '<='].includes(see())) {
                                const op = tokens[at++].v,
                                    right = addition();
                                if (op === '==') left = left === right;
                                if (op === '!=') left = left !== right;
                                if (op === '>') left = left > right;
                                if (op === '<') left = left < right;
                                if (op === '>=') left = left >= right;
                                if (op === '<=') left = left <= right;
                            }
                            return left;
                        }

                        function notExpr() {
                            return take('not') ? !notExpr() : comparison();
                        }

                        function andExpr() {
                            let v = notExpr();
                            while (take('and')) {
                                const rhs = notExpr();
                                v = Boolean(v) && Boolean(rhs);
                            }
                            return v;
                        }

                        function orExpr() {
                            let v = andExpr();
                            while (take('or')) {
                                const rhs = andExpr();
                                v = Boolean(v) || Boolean(rhs);
                            }
                            return v;
                        }
                        const result = orExpr();
                        if (at !== tokens.length) throw new Error('Ekspresi belum didukung dekat: ' + tokens[at].v);
                        if (typeof result === 'number' && !Number.isFinite(result)) throw new Error(
                            'Hasil perhitungan bukan angka terhingga.');
                        return result;
                    }
                    const program = source.split(/\r?\n/).map((raw, index) => ({
                        indent: /^ */.exec(raw)[0].length,
                        text: raw.trim(),
                        line: index + 1
                    })).filter(line => line.text && !line.text.startsWith('#'));
                    if (program.some(row => /^(?:for|while|def|class|try|with|async)\b/.test(row.text))) {
                        throw new Error('Perulangan, fungsi buatan, dan blok lanjutan belum didukung simulasi lokal.');
                    }
                    if (program.some(row => row.indent % 4 !== 0)) throw new Error(
                        'Indentasi Python harus kelipatan empat spasi.');
                    let index = 0;

                    function parseBlock(indent) {
                        const block = [];
                        while (index < program.length) {
                            const line = program[index];
                            if (line.indent < indent) break;
                            if (line.indent !== indent) throw new Error('Indentasi tidak sesuai pada baris ' + line
                                .line + '.');
                            if (line.text.startsWith('else:')) break;
                            if (/^if\s+.+:$/.test(line.text)) {
                                const condition = line.text.slice(3, -1);
                                index++;
                                const yes = parseBlock(indent + 4);
                                let no = [];
                                if (program[index]?.indent === indent && program[index]?.text === 'else:') {
                                    index++;
                                    no = parseBlock(indent + 4);
                                }
                                if (!yes.length) throw new Error('Blok if belum memiliki isi pada baris ' + line.line +
                                    '.');
                                block.push({
                                    kind: 'if',
                                    condition,
                                    yes,
                                    no
                                });
                            } else {
                                block.push({
                                    kind: 'stmt',
                                    text: line.text,
                                    line: line.line
                                });
                                index++;
                            }
                        }
                        return block;
                    }
                    const ast = parseBlock(0);
                    if (index < program.length) throw new Error('Struktur else/indentasi tidak valid dekat baris ' +
                        program[index].line + '.');

                    function execute(block) {
                        for (const item of block) {
                            if (++instructions > maxInstructions) throw new Error('Batas langkah simulasi tercapai.');
                            if (item.kind === 'if') {
                                execute(evaluate(item.condition) ? item.yes : item.no);
                                continue;
                            }
                            const line = item.text;
                            if (line === 'pass') continue;
                            const print = /^print\s*\((.*)\)$/.exec(line);
                            if (print) {
                                messages.push(print[1].trim() ? pyString(evaluate(print[1])) : '');
                                if (messages.join('\n').length > 12000) throw new Error('Output terlalu panjang.');
                                continue;
                            }
                            const assign = /^([A-Za-z_]\w*)\s*(\+=|-=|\*=|\/=|\/\/=|%=|=(?!=))\s*(.+)$/.exec(line);
                            if (assign) {
                                const [, name, operator, rhs] = assign;
                                const value = evaluate(rhs);
                                if (operator === '=') {
                                    variables[name] = value;
                                    continue;
                                }
                                if (!Object.hasOwn(variables, name)) throw new Error('Variabel ' + name +
                                    ' belum diberi nilai.');
                                const left = variables[name];
                                if (typeof left !== 'number' || typeof value !== 'number') throw new Error('Operator ' +
                                    operator + ' membutuhkan nilai angka.');
                                if (['/=', '//=', '%='].includes(operator) && value === 0) throw new Error(
                                    'Tidak bisa dibagi nol.');
                                variables[name] = operator === '+=' ? left + value : operator === '-=' ? left - value :
                                    operator === '*=' ? left * value : operator === '/=' ? left / value : operator ===
                                    '//=' ? Math.floor(left / value) : ((left % value) + value) % value;
                                continue;
                            }
                            throw new Error('Perintah pada baris ' + item.line + ' belum didukung oleh simulasi: ' +
                                line.slice(0, 55));
                        }
                    }
                    execute(ast);
                    return {
                        output: messages.join('\n'),
                        usedInputs: inputAt
                    };
                }

                function resetOutput() {
                    $('cg-run-status').textContent = 'Siap diuji';
                    $('cg-output').textContent = 'Klik Jalankan Program untuk melihat hasil.';
                    $('cg-practice-state').textContent = 'Belum diuji';
                }
                $('cg-run').addEventListener('click', () => {
                    try {
                        if (!$('cg-code').value.trim()) throw new Error('Isi kode Python terlebih dahulu.');
                        const outcome = simulatePythonSubset($('cg-code').value, $('cg-input').value);
                        $('cg-output').textContent = outcome.output || '(Program selesai tanpa output)';
                        window.setIconText($('cg-run-status'), 'check', 'Simulasi selesai', 'h-3 w-3 shrink-0');
                        $('cg-practice-state').textContent = 'Sudah diuji';
                    } catch (error) {
                        $('cg-output').textContent = error.message || 'Simulasi gagal.';
                        window.setIconText($('cg-run-status'), 'warning', 'Periksa kode atau input', 'h-3 w-3 shrink-0');
                        $('cg-practice-state').textContent = 'Uji belum berhasil';
                    }
                });
                $('cg-reset').addEventListener('click', () => {
                    $('cg-code').value = initialCode;
                    $('cg-input').value = initialInput;
                    selected = null;
                    renderGraph();
                    resetOutput();
                    $('cg-node-info').textContent = 'Klik simbol untuk membaca teks lengkapnya.';
                });
                $('cg-code').addEventListener('input', resetOutput);
                $('cg-input').addEventListener('input', resetOutput);
                const ctx = window.MATERI_CTX || {};
                const next = $('cg-next');
                window.CLASS_LEARNING?.bindCompletion('cg-next', () => {
                    if ($('cg-practice-state').textContent === 'Sudah diuji') return true;
                    alert('Jalankan program sampai berhasil terlebih dahulu.');
                    return false;
                });
                if (ctx.teacherHasEvaluation && ctx.teacherEvaluationReady) {
                    next.href = ctx.evaluasiUrl;
                    next.textContent = 'Lanjut ke Evaluasi →';
                } else if (ctx.teacherHasEvaluation) {
                    next.href = ctx.levelViewUrl || next.href;
                    next.textContent = ctx.publicLearning ? 'Selesaikan Materi' : 'Kembali ke Peta Level';
                } else if (ctx.teacherNextLevelPlayable && ctx.teacherNextLevelUrl) {
                    next.href = ctx.teacherNextLevelUrl;
                    next.textContent = 'Lanjut ke Level Berikutnya →';
                } else {
                    next.href = ctx.levelViewUrl || next.href;
                    next.textContent = ctx.publicLearning ? 'Selesaikan Materi' : 'Kembali ke Peta Level';
                }
            }
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {
                once: true
            });
            else init();
        })();
    </script>
@endpush

@else
@section('title', 'Praktik Coding Python — Code Pawth')
@section('materi_step', 'coding')
@section('materi_speech', 'Ayo ubah alur flowchart tadi menjadi kode Python!')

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
                        <span id="code-score-display">0</span> / 100
                    </div>
                    <div class="text-[11px] text-slate-500 font-medium">Skor Praktik Kode</div>
                </div>
            </div>

            <div class="w-px h-6 bg-slate-200"></div>

            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-blue-50 flex items-center justify-center text-blue-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 18l6-6-6-6M8 6l-6 6 6 6" />
                    </svg>
                </div>
                <div>
                    <div id="code-active-step-label" class="text-sm font-extrabold text-slate-900 leading-tight">Langkah 1:
                        Blok Input</div>
                    <div class="text-[11px] text-slate-500 font-medium">Ikuti urutan flowchart dari atas ke bawah</div>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3 flex-1 md:max-w-md">
            <div class="flex-1 h-2.5 bg-slate-100 rounded-full overflow-hidden p-0.5 border border-slate-200/60">
                <div id="code-progress-bar"
                    class="h-full bg-gradient-to-r from-blue-500 to-blue-600 rounded-full transition-all duration-300"
                    style="width: 25%;"></div>
            </div>
            <span id="code-step-counter" class="text-xs font-extrabold text-slate-700 w-12 text-right">1 / 4</span>
        </div>
    </div>
@endsection

@section('materi_tab_right')
    <span
        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/90 border border-blue-100 text-blue-600 text-xs font-extrabold">
        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
        <span>Python 3</span>
    </span>
@endsection

@section('materi_content')
    <div
        class="flex-1 min-h-0 bg-white/95 backdrop-blur-xs rounded-3xl rounded-tl-xl border-2 border-white shadow-soft-card p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-4 overflow-y-auto">

        <!-- =====================================================================
                     PANEL KIRI (5/12): MINI-FLOWCHART REFERENSI & PANDUAN BARIS AKTIF
                ====================================================================== -->
        <div class="lg:col-span-5 flex flex-col justify-between gap-3 lg:min-h-0 lg:overflow-y-auto lg:pr-1">
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-600 border border-blue-100 text-xs font-extrabold">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.3"
                            viewBox="0 0 24 24">
                            <rect x="7" y="3" width="10" height="5" rx="1.5" />
                            <polygon points="12,11 17,15 12,19 7,15" />
                            <path stroke-linecap="round" d="M12 8v3" />
                        </svg>
                        <span>Alur Flowchart Kamu</span>
                    </span>
                    <span class="text-[11px] font-semibold text-slate-400">Klik blok untuk fokus</span>
                </div>

                <!-- MINI-FLOWCHART INTERAKTIF (Sinkron dengan Editor Python) -->
                <div class="rounded-2xl bg-[#F4F8FF] border border-blue-100 p-3.5 flex flex-col items-center">

                    <!-- Mulai -->
                    <div
                        class="px-6 py-1 rounded-full bg-white border border-blue-300 text-slate-700 font-extrabold text-[11px]">
                        Mulai
                    </div>
                    <div class="w-0.5 h-2.5 bg-blue-400"></div>

                    <!-- Node 1: INPUT -->
                    <button type="button" id="mini-node-step1" onclick="focusCodeStep('step1')"
                        class="w-full max-w-[240px] px-3.5 py-2 rounded-xl border-2 border-blue-600 bg-white ring-3 ring-blue-500/20 flex items-center justify-between gap-2 text-left transition-all cursor-pointer">
                        <div class="flex items-center gap-2 min-w-0">
                            <span
                                class="w-5 h-5 rounded-md bg-blue-600 text-white text-[10px] font-extrabold flex items-center justify-center shrink-0">1</span>
                            <div class="min-w-0">
                                <div class="text-[11px] font-extrabold text-slate-900">Input Data</div>
                                <div id="mini-desc-step1" class="text-[10px] font-semibold text-blue-600 truncate">bilangan
                                    = int(input())</div>
                            </div>
                        </div>
                        <span id="mini-status-step1" class="w-2 h-2 rounded-full bg-blue-600 shrink-0"></span>
                    </button>

                    <div class="w-0.5 h-2.5 bg-blue-400"></div>

                    <!-- Node 2: KONDISI (IF) -->
                    <button type="button" id="mini-node-decision" onclick="focusCodeStep('decision')"
                        class="w-full max-w-[240px] px-3.5 py-2 rounded-xl border-2 border-blue-200 bg-white/90 hover:border-blue-400 flex items-center justify-between gap-2 text-left transition-all cursor-pointer">
                        <div class="flex items-center gap-2 min-w-0">
                            <span
                                class="w-5 h-5 rounded-md bg-blue-100 text-blue-700 text-[10px] font-extrabold flex items-center justify-center shrink-0">2</span>
                            <div class="min-w-0">
                                <div class="text-[11px] font-extrabold text-slate-900">Kondisi (if)</div>
                                <div id="mini-desc-decision" class="text-[10px] font-semibold text-slate-500 truncate">
                                    bilangan % 2 == 0</div>
                            </div>
                        </div>
                        <span id="mini-status-decision" class="w-2 h-2 rounded-full bg-slate-300 shrink-0"></span>
                    </button>

                    <!-- Cabang Ya & Tidak -->
                    <div class="w-full max-w-[260px] grid grid-cols-2 gap-2 pt-2">
                        <!-- Node 3: CABANG YA -->
                        <div class="flex flex-col items-center">
                            <span
                                class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-extrabold mb-1">
                                Ya
                            </span>
                            <button type="button" id="mini-node-branchYes" onclick="focusCodeStep('branchYes')"
                                class="w-full px-2.5 py-2 rounded-xl border-2 border-blue-200 bg-white/90 hover:border-blue-400 text-left transition-all cursor-pointer">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-[10px] font-extrabold text-slate-800">3. Output Ya</span>
                                    <span id="mini-status-branchYes" class="w-2 h-2 rounded-full bg-slate-300"></span>
                                </div>
                                <div id="mini-desc-branchYes"
                                    class="text-[10px] font-semibold text-slate-500 truncate mt-0.5">print("Genap")</div>
                            </button>
                        </div>

                        <!-- Node 4: CABANG TIDAK (ELSE) -->
                        <div class="flex flex-col items-center">
                            <span
                                class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[10px] font-extrabold mb-1">
                                Tidak (else)
                            </span>
                            <button type="button" id="mini-node-branchNo" onclick="focusCodeStep('branchNo')"
                                class="w-full px-2.5 py-2 rounded-xl border-2 border-blue-200 bg-white/90 hover:border-blue-400 text-left transition-all cursor-pointer">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-[10px] font-extrabold text-slate-800">4. Output Tidak</span>
                                    <span id="mini-status-branchNo" class="w-2 h-2 rounded-full bg-slate-300"></span>
                                </div>
                                <div id="mini-desc-branchNo"
                                    class="text-[10px] font-semibold text-slate-500 truncate mt-0.5">print("Ganjil")</div>
                            </button>
                        </div>
                    </div>

                    <div class="w-0.5 h-2.5 bg-blue-400 mt-1.5"></div>
                    <div
                        class="px-6 py-1 rounded-full bg-white border border-blue-300 text-slate-700 font-extrabold text-[11px]">
                        Selesai
                    </div>
                </div>

                <!-- KARTU PETUNJUK SINTAKS AKTIF -->
                <div class="rounded-2xl bg-[#F0F6FF] border border-blue-100 p-3.5 space-y-2">
                    <div class="flex items-center justify-between">
                        <span id="hint-step-badge" class="text-xs font-extrabold text-blue-700">
                            Langkah 1 • Simbol Input
                        </span>
                        <button type="button" onclick="autoFillCurrentStep()"
                            class="text-[11px] font-extrabold text-blue-600 hover:underline cursor-pointer">
                            Isi Contoh Baris Ini
                        </button>
                    </div>
                    <p id="hint-step-desc" class="text-xs text-slate-600 leading-relaxed">
                        Ubah blok <strong>Input bilangan</strong> menjadi perintah <code>int(input())</code> agar program
                        membaca angka dari pengguna.
                    </p>
                </div>
            </div>

            <!-- Tombol Sisipkan Token Cepat (Anti-Typo untuk Siswa) -->
            <div class="space-y-1.5 pt-1">
                <div class="text-[11px] font-extrabold text-slate-500">Sisipkan Cepat ke Baris Aktif:</div>
                <div id="quick-token-bar" class="flex flex-wrap gap-1.5"></div>
            </div>
        </div>

        <!-- =====================================================================
                     PANEL KANAN (7/12): EDITOR PYTHON TERPANDU & TERMINAL OUTPUT
                ====================================================================== -->
        <div class="lg:col-span-7 flex flex-col justify-between gap-3 lg:min-h-0">

            <!-- Kotak Editor Kode Python -->
            <div
                class="flex-1 min-h-[250px] rounded-2xl bg-[#0F172A] border border-slate-800 shadow-inner flex flex-col overflow-hidden">

                <!-- Header Tab Editor -->
                <div
                    class="px-4 py-2.5 bg-[#1E293B] border-b border-slate-700/80 flex items-center justify-between gap-2 shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-400"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                        <span class="ml-2 text-xs font-bold text-slate-200 tracking-wide">main.py</span>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="text-[11px] font-semibold text-slate-400">Uji Input:</span>
                        <input type="number" id="sim-input-value" value="8"
                            class="w-16 px-2 py-0.5 rounded-lg bg-slate-900 border border-slate-700 text-xs font-extrabold text-amber-300 text-center focus:outline-none focus:border-blue-400">
                    </div>
                </div>

                <!-- Area Penulisan Kode Terstruktur (Sinkron 1-on-1 dengan Flowchart) -->
                <div class="flex-1 p-4 font-mono text-xs sm:text-sm text-slate-100 space-y-2.5 overflow-y-auto">

                    <!-- Baris 1: INPUT -->
                    <div id="code-row-step1" onclick="focusCodeStep('step1')"
                        class="rounded-xl p-2 bg-blue-500/15 border border-blue-400/50 transition-all">
                        <div class="text-[11px] text-slate-400 mb-1 flex items-center justify-between">
                            <span><span class="text-slate-500 mr-2">1</span># Blok 1: Input data dari flowchart</span>
                            <span id="badge-row-step1" class="text-[10px] font-sans font-bold text-blue-300">Aktif</span>
                        </div>
                        <div class="flex items-center gap-2 pl-4">
                            <span class="text-sky-300 font-bold shrink-0" id="var-prefix-step1">bilangan =</span>
                            <input type="text" id="input-code-step1" onfocus="focusCodeStep('step1')"
                                oninput="handleCodeInput()" placeholder="ketik: int(input())" autocomplete="off"
                                spellcheck="false"
                                class="flex-1 bg-slate-900/90 border border-slate-700 focus:border-blue-400 rounded-lg px-2.5 py-1 text-emerald-300 placeholder-slate-600 focus:outline-none">
                        </div>
                    </div>

                    <!-- Baris 2: KONDISI (IF) -->
                    <div id="code-row-decision" onclick="focusCodeStep('decision')"
                        class="rounded-xl p-2 bg-slate-800/40 border border-transparent hover:border-slate-700 transition-all">
                        <div class="text-[11px] text-slate-400 mb-1 flex items-center justify-between">
                            <span><span class="text-slate-500 mr-2">2</span># Blok 2: Kondisi belah ketupat</span>
                            <span id="badge-row-decision"
                                class="text-[10px] font-sans font-bold text-slate-500">Menunggu</span>
                        </div>
                        <div class="flex items-center gap-2 pl-4">
                            <span class="text-purple-400 font-bold shrink-0">if</span>
                            <input type="text" id="input-code-decision" onfocus="focusCodeStep('decision')"
                                oninput="handleCodeInput()" placeholder="ketik: bilangan % 2 == 0" autocomplete="off"
                                spellcheck="false"
                                class="flex-1 bg-slate-900/90 border border-slate-700 focus:border-blue-400 rounded-lg px-2.5 py-1 text-amber-300 placeholder-slate-600 focus:outline-none">
                            <span class="text-purple-400 font-bold">:</span>
                        </div>
                    </div>

                    <!-- Baris 3: CABANG YA -->
                    <div id="code-row-branchYes" onclick="focusCodeStep('branchYes')"
                        class="rounded-xl p-2 bg-slate-800/40 border border-transparent hover:border-slate-700 transition-all">
                        <div class="text-[11px] text-slate-400 mb-1 flex items-center justify-between">
                            <span><span class="text-slate-500 mr-2">3</span># Blok 3: Jalur Ya (menjorok 4 spasi)</span>
                            <span id="badge-row-branchYes"
                                class="text-[10px] font-sans font-bold text-slate-500">Menunggu</span>
                        </div>
                        <div class="flex items-center gap-2 pl-9">
                            <span class="text-slate-600 select-none text-xs">····</span>
                            <input type="text" id="input-code-branchYes" onfocus="focusCodeStep('branchYes')"
                                oninput="handleCodeInput()" placeholder='ketik: print("Genap")' autocomplete="off"
                                spellcheck="false"
                                class="flex-1 bg-slate-900/90 border border-slate-700 focus:border-blue-400 rounded-lg px-2.5 py-1 text-emerald-300 placeholder-slate-600 focus:outline-none">
                        </div>
                    </div>

                    <!-- Baris 4: ELSE + CABANG TIDAK -->
                    <div id="code-row-branchNo" onclick="focusCodeStep('branchNo')"
                        class="rounded-xl p-2 bg-slate-800/40 border border-transparent hover:border-slate-700 transition-all">
                        <div class="text-[11px] text-slate-400 mb-1 flex items-center justify-between">
                            <span><span class="text-slate-500 mr-2">4</span># Blok 4: Jalur Tidak (else)</span>
                            <span id="badge-row-branchNo"
                                class="text-[10px] font-sans font-bold text-slate-500">Menunggu</span>
                        </div>
                        <div class="pl-4 text-purple-400 font-bold mb-1">else:</div>
                        <div class="flex items-center gap-2 pl-9">
                            <span class="text-slate-600 select-none text-xs">····</span>
                            <input type="text" id="input-code-branchNo" onfocus="focusCodeStep('branchNo')"
                                oninput="handleCodeInput()" placeholder='ketik: print("Ganjil")' autocomplete="off"
                                spellcheck="false"
                                class="flex-1 bg-slate-900/90 border border-slate-700 focus:border-blue-400 rounded-lg px-2.5 py-1 text-emerald-300 placeholder-slate-600 focus:outline-none">
                        </div>
                    </div>

                </div>
            </div>

            <!-- KONSOL OUTPUT SIMULASI PYTHON -->
            <div class="rounded-2xl bg-slate-900 border border-slate-800 px-4 py-3 flex flex-col gap-1.5 shrink-0">
                <div class="flex items-center justify-between">
                    <span
                        class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" stroke="currentColor"
                            stroke-width="2.4" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 9l3 3-3 3m5 0h3" />
                        </svg>
                        <span>Output Konsol</span>
                    </span>
                    <span id="console-status-badge" class="text-[11px] font-bold text-slate-500">Siap dijalankan</span>
                </div>
                <pre id="python-console-output"
                    class="font-mono text-xs text-slate-300 whitespace-pre-wrap leading-relaxed min-h-[38px]">Klik "Jalankan Kode" untuk menguji program Python kamu...</pre>
            </div>

            <!-- Bar Tombol Bawah -->
            <div class="flex items-center justify-between gap-2 pt-0.5 shrink-0">
                <button type="button" onclick="resetCodingEditor()"
                    class="px-4 py-2 rounded-full bg-white hover:bg-slate-50 text-slate-600 border border-slate-200 text-xs font-bold transition-colors cursor-pointer">
                    Reset Kode
                </button>

                <div class="flex items-center gap-2">
                    <button type="button" onclick="runPythonSimulation(false)"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-extrabold shadow-2xs transition-all cursor-pointer">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M4.5 5.653c0-1.426 1.529-2.33 2.779-1.643l11.54 6.348c1.295.712 1.295 2.573 0 3.285L7.28 19.991c-1.25.687-2.779-.217-2.779-1.643V5.653z"
                                clip-rule="evenodd" />
                        </svg>
                        <span>Jalankan Kode</span>
                    </button>

                    <button type="button" id="btn-submit-code" onclick="runPythonSimulation(true)"
                        class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-extrabold shadow-soft-blue transition-all cursor-pointer">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z"
                                clip-rule="evenodd" />
                        </svg>
                        <span>Periksa & Lanjut</span>
                    </button>
                </div>
            </div>

        </div>
    </div>

    <!-- MODAL HASIL EVALUASI CODING -->
    <div id="code-result-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4">
        <div
            class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl border border-slate-100 text-center space-y-4">
            <img id="code-modal-mascot" src="{{ asset('images/mascot_happy.png') }}" alt="Maskot Hasil"
                class="w-24 h-24 mx-auto object-contain">

            <div id="code-modal-stars" class="flex items-center justify-center gap-1.5 text-amber-400"></div>

            <div>
                <h3 id="code-modal-title" class="text-xl font-extrabold text-slate-900">Kode Python Berhasil!</h3>
                <p id="code-modal-desc" class="text-xs sm:text-sm text-slate-600 mt-1.5 leading-relaxed">
                    Selesaikan seluruh blok coding untuk menuntaskan evaluasi level ini.
                </p>
            </div>

            <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200/80 flex items-center justify-around">
                <div>
                    <span class="block text-[11px] text-slate-400 font-semibold">Skor Kode</span>
                    <span id="code-modal-score" class="text-xl font-extrabold text-blue-600">100</span>
                </div>
                <div class="w-px h-8 bg-slate-200"></div>
                <div>
                    <span class="block text-[11px] text-slate-400 font-semibold">Blok Tepat</span>
                    <span id="code-modal-correct" class="text-xl font-extrabold text-emerald-600">4 / 4</span>
                </div>
            </div>

            <div class="pt-2 flex flex-col sm:flex-row gap-2.5">
                <button type="button" onclick="closeCodeModal()"
                    class="flex-1 py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs sm:text-sm transition-colors cursor-pointer">
                    Periksa Kode Lagi
                </button>
                <a id="code-continue-btn" href="{{ url('/level-view') }}"
                    class="flex-1 py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm shadow-soft-blue transition-all inline-flex items-center justify-center gap-1.5">
                    <span id="code-continue-text">Kembali ke Peta Level</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // =========================================================================
        // KATALOG CODING YANG TERHUBUNG LANGSUNG DENGAN DATA FLOWCHART SEBELUMNYA
        // =========================================================================
        const codingCatalog = {
            1: {
                varPrefix: 'bilangan =',
                defaultTestInput: 8,
                steps: {
                    step1: {
                        label: 'Langkah 1: Blok Input',
                        miniDesc: 'Input bilangan',
                        hintTitle: 'Langkah 1 • Terjemahkan Simbol Input',
                        hintHtml: 'Di flowchart kamu memasang blok <strong>Input bilangan</strong>. Di Python, gunakan <code>int(input())</code> untuk menerima bilangan bulat.',
                        sample: 'int(input())',
                        placeholder: 'ketik: int(input())',
                        tokens: ['int(input())', 'input()'],
                        validate: (val) => /^int\s*\(\s*input\s*\(\s*\)\s*\)$/.test(val.trim())
                    },
                    decision: {
                        label: 'Langkah 2: Blok Kondisi',
                        miniDesc: 'bilangan % 2 == 0?',
                        hintTitle: 'Langkah 2 • Terjemahkan Simbol Kondisi (if)',
                        hintHtml: 'Simbol belah ketupat mengecek sisa bagi 2. Tulis syarat <code>bilangan % 2 == 0</code> setelah kata kunci <code>if</code>.',
                        sample: 'bilangan % 2 == 0',
                        placeholder: 'ketik: bilangan % 2 == 0',
                        tokens: ['bilangan', '% 2', '== 0'],
                        validate: (val) => /^bilangan\s*%\s*2\s*==\s*0$/.test(val.trim())
                    },
                    branchYes: {
                        label: 'Langkah 3: Cabang Ya',
                        miniDesc: 'Output: Genap',
                        hintTitle: 'Langkah 3 • Terjemahkan Jalur Ya',
                        hintHtml: 'Jika kondisi benar (Ya), tampilkan teks <strong>Genap</strong> menggunakan perintah <code>print("Genap")</code>.',
                        sample: 'print("Genap")',
                        placeholder: 'ketik: print("Genap")',
                        tokens: ['print(', '"Genap"', ')'],
                        validate: (val) => /^print\s*\(\s*["']Genap["']\s*\)$/i.test(val.trim())
                    },
                    branchNo: {
                        label: 'Langkah 4: Cabang Tidak',
                        miniDesc: 'Output: Ganjil',
                        hintTitle: 'Langkah 4 • Terjemahkan Jalur Tidak (else)',
                        hintHtml: 'Jika kondisi salah (Tidak), tampilkan teks <strong>Ganjil</strong> menggunakan perintah <code>print("Ganjil")</code>.',
                        sample: 'print("Ganjil")',
                        placeholder: 'ketik: print("Ganjil")',
                        tokens: ['print(', '"Ganjil"', ')'],
                        validate: (val) => /^print\s*\(\s*["']Ganjil["']\s*\)$/i.test(val.trim())
                    }
                },
                evaluateOutput: (num) => (Number(num) % 2 === 0 ? 'Genap' : 'Ganjil')
            },
            2: {
                varPrefix: 'nilai =',
                defaultTestInput: 85,
                steps: {
                    step1: {
                        label: 'Langkah 1: Blok Input',
                        miniDesc: 'Input nilai siswa',
                        hintTitle: 'Langkah 1 • Terjemahkan Simbol Input',
                        hintHtml: 'Ubah blok <strong>Input nilai siswa</strong> menjadi <code>int(input())</code> agar nilai angka dapat dibandingkan.',
                        sample: 'int(input())',
                        placeholder: 'ketik: int(input())',
                        tokens: ['int(input())', 'input()'],
                        validate: (val) => /^int\s*\(\s*input\s*\(\s*\)\s*\)$/.test(val.trim())
                    },
                    decision: {
                        label: 'Langkah 2: Blok Kondisi',
                        miniDesc: 'nilai >= 75?',
                        hintTitle: 'Langkah 2 • Terjemahkan Simbol Kondisi (if)',
                        hintHtml: 'Tulis syarat kelulusan <code>nilai >= 75</code> setelah kata kunci <code>if</code>.',
                        sample: 'nilai >= 75',
                        placeholder: 'ketik: nilai >= 75',
                        tokens: ['nilai', '>=', '75'],
                        validate: (val) => /^nilai\s*>=\s*75$/.test(val.trim())
                    },
                    branchYes: {
                        label: 'Langkah 3: Cabang Ya',
                        miniDesc: 'Output: Lulus',
                        hintTitle: 'Langkah 3 • Terjemahkan Jalur Ya',
                        hintHtml: 'Jika nilai memenuhi syarat (Ya), cetak <code>print("Lulus")</code>.',
                        sample: 'print("Lulus")',
                        placeholder: 'ketik: print("Lulus")',
                        tokens: ['print(', '"Lulus"', ')'],
                        validate: (val) => /^print\s*\(\s*["']Lulus["']\s*\)$/i.test(val.trim())
                    },
                    branchNo: {
                        label: 'Langkah 4: Cabang Tidak',
                        miniDesc: 'Output: Mengulang',
                        hintTitle: 'Langkah 4 • Terjemahkan Jalur Tidak (else)',
                        hintHtml: 'Jika nilai di bawah 75 (Tidak), cetak <code>print("Mengulang")</code>.',
                        sample: 'print("Mengulang")',
                        placeholder: 'ketik: print("Mengulang")',
                        tokens: ['print(', '"Mengulang"', ')'],
                        validate: (val) => /^print\s*\(\s*["']Mengulang["']\s*\)$/i.test(val.trim())
                    }
                },
                evaluateOutput: (num) => (Number(num) >= 75 ? 'Lulus' : 'Mengulang')
            }
        };

        const {
            jenjang,
            levelId,
            levelViewUrl,
            canSaveProgress,
            isGuest,
            progressStoreUrl,
            csrfToken
        } = window.MATERI_CTX;
        const seededCoding = window.MATERI_CTX.codingMaterial;
        const activeCoding = seededCoding ? {
            varPrefix: seededCoding.varPrefix,
            defaultTestInput: seededCoding.defaultTestInput,
            steps: {
                step1: {
                    label: seededCoding.step1_label,
                    miniDesc: seededCoding.step1_miniDesc,
                    hintTitle: seededCoding.step1_hintTitle,
                    hintHtml: seededCoding.step1_hintHtml,
                    sample: seededCoding.step1_sample,
                    placeholder: seededCoding.step1_placeholder,
                    tokens: seededCoding.step1_tokens,
                    validate: value => new RegExp(seededCoding.step1_validate_regex, 'i').test(value.trim())
                },
                decision: {
                    label: seededCoding.decision_label,
                    miniDesc: seededCoding.decision_miniDesc,
                    hintTitle: seededCoding.decision_hintTitle,
                    hintHtml: seededCoding.decision_hintHtml,
                    sample: seededCoding.decision_sample,
                    placeholder: seededCoding.decision_placeholder,
                    tokens: seededCoding.decision_tokens,
                    validate: value => new RegExp(seededCoding.decision_validate_regex, 'i').test(value.trim())
                },
                branchYes: {
                    label: seededCoding.branchYes_label,
                    miniDesc: seededCoding.branchYes_miniDesc,
                    hintTitle: seededCoding.branchYes_hintTitle,
                    hintHtml: seededCoding.branchYes_hintHtml,
                    sample: seededCoding.branchYes_sample,
                    placeholder: seededCoding.branchYes_placeholder,
                    tokens: seededCoding.branchYes_tokens,
                    validate: value => new RegExp(seededCoding.branchYes_validate_regex, 'i').test(value.trim())
                },
                branchNo: {
                    label: seededCoding.branchNo_label,
                    miniDesc: seededCoding.branchNo_miniDesc,
                    hintTitle: seededCoding.branchNo_hintTitle,
                    hintHtml: seededCoding.branchNo_hintHtml,
                    sample: seededCoding.branchNo_sample,
                    placeholder: seededCoding.branchNo_placeholder,
                    tokens: seededCoding.branchNo_tokens,
                    validate: value => new RegExp(seededCoding.branchNo_validate_regex, 'i').test(value.trim())
                }
            },
            evaluateOutput: value => {
                const operand = seededCoding.outputRule.operand;
                const numericValue = Number(value);
                let conditionIsMet;

                switch (seededCoding.outputRule.operator) {
                    case 'modulo-zero':
                        conditionIsMet = numericValue % operand === 0;
                        break;
                    case '>=':
                        conditionIsMet = numericValue >= operand;
                        break;
                    case '<=':
                        conditionIsMet = numericValue <= operand;
                        break;
                    case '>':
                        conditionIsMet = numericValue > operand;
                        break;
                    case '<':
                        conditionIsMet = numericValue < operand;
                        break;
                    default:
                        throw new Error('Kondisi coding demo tidak dikenali.');
                }

                return conditionIsMet
                    ? seededCoding.expected_output_yes
                    : seededCoding.expected_output_no;
            }
        } : (codingCatalog[levelId] || codingCatalog[1]);
        const stepOrder = ['step1', 'decision', 'branchYes', 'branchNo'];
        let activeStepKey = 'step1';

        async function saveCodingProgress(score, stars) {
            if (canSaveProgress) {
                const response = await fetch(progressStoreUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        jenjang,
                        level_id: levelId,
                        score,
                        stars
                    })
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                return 'account';
            }

            if (!isGuest) return 'none';

            const storeKey = 'codepawth_guest_progress';
            const raw = localStorage.getItem(storeKey);
            const store = raw ? JSON.parse(raw) : {};
            if (!store || typeof store !== 'object' || Array.isArray(store)) {
                throw new Error('Format progres guest tidak valid.');
            }

            const jenjangKey = String(jenjang).toUpperCase();
            const levelKey = String(levelId);
            if (!store[jenjangKey] || typeof store[jenjangKey] !== 'object' || Array.isArray(store[jenjangKey])) {
                store[jenjangKey] = {};
            }

            const previous = store[jenjangKey][levelKey] || {};
            store[jenjangKey][levelKey] = {
                jenjang: jenjangKey,
                level_id: Number(levelId),
                score: Math.max(Number(previous.score) || 0, score),
                stars: Math.max(Number(previous.stars) || 0, stars),
                completed: true,
                updated_at: new Date().toISOString()
            };
            localStorage.setItem(storeKey, JSON.stringify(store));

            return 'guest';
        }

        function focusCodeStep(stepKey) {
            activeStepKey = stepKey;
            const stepMeta = activeCoding.steps[stepKey];
            const stepIdx = stepOrder.indexOf(stepKey) + 1;

            document.getElementById('code-active-step-label').textContent = stepMeta.label;
            document.getElementById('code-step-counter').textContent = `${stepIdx} / 4`;
            document.getElementById('code-progress-bar').style.width = `${stepIdx * 25}%`;

            document.getElementById('hint-step-badge').textContent = stepMeta.hintTitle;
            document.getElementById('hint-step-desc').innerHTML = stepMeta.hintHtml;

            // Render token cepat untuk langkah aktif
            const tokenBar = document.getElementById('quick-token-bar');
            tokenBar.innerHTML = stepMeta.tokens.map(tok => `
            <button
                type="button"
                onclick='insertQuickToken(${JSON.stringify(tok)})'
                class="px-2.5 py-1 rounded-lg bg-white hover:bg-blue-50 text-blue-700 border border-blue-200 font-mono text-xs font-bold shadow-2xs transition-colors cursor-pointer"
            >
                + ${tok}
            </button>
        `).join('');

            // Sorot Mini-Flowchart (kiri) & Baris Editor (kanan)
            stepOrder.forEach(key => {
                const miniNode = document.getElementById(`mini-node-${key}`);
                const codeRow = document.getElementById(`code-row-${key}`);
                const badgeRow = document.getElementById(`badge-row-${key}`);
                const isCurrent = key === stepKey;

                if (miniNode) {
                    miniNode.className = miniNode.className
                        .replace(/border-blue-600|border-blue-200|ring-3|ring-blue-500\/20/g, '')
                        .trim();
                    if (isCurrent) {
                        miniNode.classList.add('border-blue-600', 'ring-3', 'ring-blue-500/20');
                    } else {
                        miniNode.classList.add('border-blue-200');
                    }
                }

                if (codeRow) {
                    if (isCurrent) {
                        codeRow.className =
                            'rounded-xl p-2 bg-blue-500/15 border border-blue-400/50 transition-all';
                        if (badgeRow) {
                            badgeRow.textContent = 'Sedang diketik';
                            badgeRow.className = 'text-[10px] font-sans font-bold text-blue-300';
                        }
                    } else {
                        codeRow.className =
                            'rounded-xl p-2 bg-slate-800/40 border border-transparent hover:border-slate-700 transition-all';
                        if (badgeRow) {
                            const val = document.getElementById(`input-code-${key}`)?.value.trim();
                            badgeRow.textContent = val ? 'Terisi' : 'Menunggu';
                            badgeRow.className = val ?
                                'text-[10px] font-sans font-bold text-emerald-400' :
                                'text-[10px] font-sans font-bold text-slate-500';
                        }
                    }
                }
            });
        }

        function insertQuickToken(token) {
            const inputEl = document.getElementById(`input-code-${activeStepKey}`);
            if (!inputEl) return;

            const current = inputEl.value;
            const needsSpace = current.length > 0 && !current.endsWith(' ') && !current.endsWith('(') && !token.startsWith(
                ')');
            inputEl.value = current + (needsSpace ? ' ' : '') + token;
            inputEl.focus();
            handleCodeInput();
        }

        function autoFillCurrentStep() {
            const inputEl = document.getElementById(`input-code-${activeStepKey}`);
            if (!inputEl) return;
            inputEl.value = activeCoding.steps[activeStepKey].sample;
            inputEl.focus();
            handleCodeInput();
        }

        function handleCodeInput() {
            let validCount = 0;
            stepOrder.forEach(key => {
                const val = document.getElementById(`input-code-${key}`)?.value || '';
                const isValid = activeCoding.steps[key].validate(val);
                const dot = document.getElementById(`mini-status-${key}`);
                if (isValid) {
                    validCount++;
                    if (dot) dot.className = 'w-2 h-2 rounded-full bg-emerald-500 shrink-0';
                } else if (val.trim().length > 0) {
                    if (dot) dot.className = 'w-2 h-2 rounded-full bg-amber-400 shrink-0';
                } else {
                    if (dot) dot.className = 'w-2 h-2 rounded-full bg-slate-300 shrink-0';
                }
            });

            const score = Math.round((validCount / stepOrder.length) * 100);
            document.getElementById('code-score-display').textContent = score;
        }

        function renderStarIcons(stars) {
            const starSvg = (filled) => `
            <svg class="w-7 h-7 ${filled ? 'text-amber-400' : 'text-slate-200'}" viewBox="0 0 24 24" fill="currentColor">
                <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.007 5.404.433c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.433 2.082-5.006z" clip-rule="evenodd"/>
            </svg>
        `;
            return [1, 2, 3].map(i => starSvg(i <= stars)).join('');
        }

        async function runPythonSimulation(openResultModal = false) {
            const consoleOut = document.getElementById('python-console-output');
            const statusBadge = document.getElementById('console-status-badge');
            const testVal = document.getElementById('sim-input-value').value || activeCoding.defaultTestInput;

            let validCount = 0;
            const errors = [];

            stepOrder.forEach((key, idx) => {
                const val = document.getElementById(`input-code-${key}`)?.value || '';
                if (activeCoding.steps[key].validate(val)) {
                    validCount++;
                } else {
                    errors.push(
                        `Baris ${idx + 1} (${activeCoding.steps[key].label}): periksa sintaks -> contoh: ${activeCoding.steps[key].sample}`
                    );
                }
            });

            const score = Math.round((validCount / stepOrder.length) * 100);
            document.getElementById('code-score-display').textContent = score;

            if (errors.length === 0) {
                const outputText = activeCoding.evaluateOutput(testVal);
                statusBadge.textContent = 'Sukses (Exit Code 0)';
                statusBadge.className = 'text-[11px] font-bold text-emerald-400';
                consoleOut.className =
                    'font-mono text-xs text-emerald-300 whitespace-pre-wrap leading-relaxed min-h-[38px]';
                consoleOut.textContent = `>>> Input uji: ${testVal}\n>>> Output: ${outputText}`;
            } else {
                statusBadge.textContent = 'Syntax / Logic Check';
                statusBadge.className = 'text-[11px] font-bold text-rose-400';
                consoleOut.className = 'font-mono text-xs text-rose-300 whitespace-pre-wrap leading-relaxed min-h-[38px]';
                consoleOut.textContent = `Traceback (most recent call last):\n  ${errors[0]}`;
            }

            if (!openResultModal) return;

            const stars = score === 100 ? 3 : (score >= 75 ? 2 : (score >= 50 ? 1 : 0));
            const modalMascot = document.getElementById('code-modal-mascot');
            const continueBtn = document.getElementById('code-continue-btn');
            const continueText = document.getElementById('code-continue-text');

            document.getElementById('code-modal-stars').innerHTML = renderStarIcons(stars);
            document.getElementById('code-modal-score').textContent = score;
            document.getElementById('code-modal-correct').textContent = `${validCount} / 4`;

            if (score === 100) {
                let progressSavedAs;
                let progressError = null;
                try {
                    progressSavedAs = await saveCodingProgress(score, stars);
                } catch (error) {
                    progressError = error;
                }

                if (modalMascot) modalMascot.src = "{{ asset('images/mascot_happy.png') }}";
                if (progressError) {
                    document.getElementById('code-modal-title').textContent = 'Skor Didapat, Progres Gagal Disimpan';
                    document.getElementById('code-modal-desc').textContent =
                        `Skor coding 100, tetapi progres tidak berhasil disimpan (${progressError.message}). Jalankan lagi untuk mencoba menyimpan ulang.`;
                    continueBtn.href = '#';
                    continueText.textContent = 'Kembali ke Kode';
                    continueBtn.onclick = event => {
                        event.preventDefault();
                        closeCodeModal();
                    };
                } else {
                    const savedMessage = progressSavedAs === 'account'
                        ? 'Progres tersimpan di akunmu.'
                        : progressSavedAs === 'guest'
                            ? 'Progres tersimpan di browser ini.'
                            : 'Skor coding berhasil dihitung.';
                    document.getElementById('code-modal-title').textContent = 'Evaluasi Coding Selesai!';
                    document.getElementById('code-modal-desc').textContent =
                        `Semua blok coding benar. ${savedMessage}`;
                    continueBtn.href = levelViewUrl;
                    continueBtn.onclick = null;
                    continueText.textContent = 'Kembali ke Peta Level';
                }
            } else {
                if (modalMascot) modalMascot.src = "{{ asset('images/mascot_angry.png') }}";
                document.getElementById('code-modal-title').textContent = 'Kode Belum Lengkap!';
                document.getElementById('code-modal-desc').textContent =
                    'Periksa kembali pesan pada konsol output agar ke-4 blok flowchart sesuai dengan kode Python.';
                continueBtn.href = '#';
                continueText.textContent = 'Perbaiki Kode';
                continueBtn.onclick = (e) => {
                    e.preventDefault();
                    closeCodeModal();
                };
            }

            const modal = document.getElementById('code-result-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeCodeModal() {
            const modal = document.getElementById('code-result-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function resetCodingEditor() {
            stepOrder.forEach(key => {
                const el = document.getElementById(`input-code-${key}`);
                if (el) el.value = '';
            });
            document.getElementById('python-console-output').className =
                'font-mono text-xs text-slate-300 whitespace-pre-wrap leading-relaxed min-h-[38px]';
            document.getElementById('python-console-output').textContent =
                'Klik "Jalankan Kode" untuk menguji program Python kamu...';
            document.getElementById('console-status-badge').textContent = 'Siap dijalankan';
            document.getElementById('console-status-badge').className = 'text-[11px] font-bold text-slate-500';
            handleCodeInput();
            focusCodeStep('step1');
        }

        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('var-prefix-step1').textContent = activeCoding.varPrefix;
            document.getElementById('sim-input-value').value = activeCoding.defaultTestInput;
            document.getElementById('code-continue-btn').href = levelViewUrl;

            stepOrder.forEach(key => {
                const stepData = activeCoding.steps[key];
                const descEl = document.getElementById(`mini-desc-${key}`);
                const inputEl = document.getElementById(`input-code-${key}`);
                if (descEl) descEl.textContent = stepData.miniDesc;
                if (inputEl) inputEl.placeholder = stepData.placeholder;
            });

            focusCodeStep('step1');
        });
    </script>
@endpush

@endif
