<div class="space-y-2 pt-2" data-result-navigation>
    <a data-result-next hidden class="w-full rounded-full bg-blue-600 hover:bg-blue-700 px-5 py-3 text-sm font-extrabold text-white text-center" style="display:none"></a>
    <button type="button" data-result-retry class="w-full rounded-full bg-blue-50 hover:bg-blue-100 px-5 py-3 text-sm font-bold text-blue-700">{{ $retryLabel ?? 'Ulangi Evaluasi' }}</button>
    <div class="flex flex-wrap justify-center gap-x-4 gap-y-2 pt-1 text-sm font-bold text-blue-600">
        <a href="{{ $backUrl }}" data-result-back>{{ $backLabel ?? 'Kembali ke Peta Level' }}</a>
        @auth
            <a data-result-dashboard href="{{ auth()->user()->role === 'guru' ? route('guru.dashboard') : route('murid.dashboard') }}">Kembali ke Dashboard</a>
        @endauth
    </div>
</div>
