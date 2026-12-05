@push('scripts')
<script>
(() => {
    function initPublicTarget() {
        const target=document.querySelector('select[name="learning_class_id"]');
        if(!target || !Array.from(target.options).some(o=>o.value==='public')) return;
        const form=target.form;
        const note=document.createElement('p');
        note.className='mt-2 rounded-xl bg-blue-50 p-3 text-xs text-blue-700';
        note.textContent='Konten publik dapat dipelajari seluruh siswa. Nilai hanya masuk riwayat pribadi siswa, bukan Rekap Nilai Guru.';
        target.insertAdjacentElement('afterend',note);
        const mode=form.querySelector('select[name="level_mode"]');
        const fields=[...form.querySelectorAll('[data-teacher-level-picker], #pg-newlevel, #pg-existing, #ev-new-level-panel, #ev-existing-level-panel, #quiz-new-level, #quiz-existing-level, #ev-existing-level')];
        function sync(){
            const isPublic=target.value==='public'; note.hidden=!isPublic;
            fields.forEach(el=>{if(isPublic){el.dataset.publicHidden='1';el.style.setProperty('display','none','important');}else if(el.dataset.publicHidden){el.style.removeProperty('display');delete el.dataset.publicHidden;}});
            if(mode){const wrap=mode.closest('div'); if(wrap && !wrap.contains(target)) wrap.style.display=isPublic?'none':'';if(isPublic)mode.value='new';}
            if(isPublic)form.querySelectorAll('select[name="learning_level_id"]').forEach(el=>{el.required=false;el.disabled=true;});
            if(isPublic && form.querySelector('[name="template"][value="flowchart"]')) note.textContent='Flowchart publik dinilai otomatis berdasarkan bentuk, hubungan dan teks diagram acuan (solusi alternatif belum didukung). Nilai hanya untuk siswa.';
        }
        target.addEventListener('change',sync);form.addEventListener('change',()=>queueMicrotask(sync));sync();
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initPublicTarget,{once:true});else initPublicTarget();
})();
</script>
@endpush
