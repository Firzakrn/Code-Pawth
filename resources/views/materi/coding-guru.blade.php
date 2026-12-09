@extends('layouts.materi')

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
