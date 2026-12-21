import './bootstrap';
import Swal from 'sweetalert2';

window.Swal = Swal;

// Konfigurasi default Toast SweetAlert2 — tema TERANG, mengikuti design system
// in-app saat ini (FSD §4.3). Sebelumnya pakai warna gelap (#1e293b) padahal
// seluruh app sudah tema terang, jadi toast kelihatan nyempil beda gaya.
window.Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 4000,
    timerProgressBar: true,
    background: '#ffffff', // bg-secondary
    color: '#1e293b', // slate-800
    iconColor: '#3b82f6', // primary
    customClass: {
        popup: 'border border-slate-200 shadow-xl rounded-xl',
    },
    didOpen: (toast) => {
        toast.onmouseenter = Swal.stopTimer;
        toast.onmouseleave = Swal.resumeTimer;
    }
});

// Pengganti `wire:confirm` bawaan Livewire (native browser confirm(), kelihatan
// usang -- "192.168.1.6:8002 menyatakan") -- dipakai via `@click="confirmHapus(
// 'pesan').then(ok => ok && $wire.call('method', arg))"`, gantikan
// `wire:click="method(arg)" wire:confirm="pesan"`.
//
// `buttonsStyling: false` + `customClass` dipakai supaya tombolnya PERSIS
// gaya `.btn-primary`/`.btn-ghost` di app.css (rounded-lg, shadow, font-sm
// semibold, active:scale-95), bukan tombol bulat polos bawaan SweetAlert2 --
// itu yg bikin dialognya kelihatan beda gaya/kurang rapi dibanding modal lain
// (feedback user 2026-08-09). Ikon jg diganti SVG heroicon (sama persis yg
// dipakai di banner error `session('error')`), bukan ikon bawaan SweetAlert2.
window.confirmHapus = (pesan = 'Yakin ingin menghapus data ini?') => Swal.fire({
    title: pesan,
    iconHtml: `<svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`,
    iconColor: '#f59e0b',
    showCancelButton: true,
    confirmButtonText: 'Ya, Hapus',
    cancelButtonText: 'Batal',
    reverseButtons: true,
    background: '#ffffff',
    color: '#1e293b',
    buttonsStyling: false,
    customClass: {
        popup: 'border border-slate-200 shadow-xl rounded-2xl',
        icon: 'border-amber-500/30 bg-amber-500/10',
        title: 'text-lg font-bold text-slate-800',
        actions: 'gap-3',
        confirmButton: 'px-4 py-2.5 rounded-lg bg-danger hover:bg-red-600 text-white font-semibold text-sm shadow-sm shadow-danger/30 transition-all duration-150 active:scale-95',
        cancelButton: 'px-4 py-2.5 rounded-lg hover:bg-slate-500/10 text-slate-600 hover:text-slate-900 font-medium text-sm transition-all duration-150',
    },
}).then((result) => result.isConfirmed);

// Konfirmasi umum (bukan hapus): mis. "buang barang yg belum disimpan?". Gaya sama confirmHapus,
// tombol utama netral-biru. `ya`/`batal` = teks tombol; `batal` = pilihan AMAN (default fokus).
window.konfirmasi = (pesan, ya = 'Ya', batal = 'Kembali') => Swal.fire({
    title: pesan,
    iconHtml: `<svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`,
    iconColor: '#f59e0b',
    showCancelButton: true,
    focusCancel: true,
    confirmButtonText: ya,
    cancelButtonText: batal,
    reverseButtons: true,
    background: '#ffffff',
    color: '#1e293b',
    buttonsStyling: false,
    customClass: {
        popup: 'border border-slate-200 shadow-xl rounded-2xl',
        icon: 'border-amber-500/30 bg-amber-500/10',
        title: 'text-lg font-bold text-slate-800',
        actions: 'gap-3',
        confirmButton: 'px-4 py-2.5 rounded-lg bg-danger hover:bg-red-600 text-white font-semibold text-sm shadow-sm shadow-danger/30 transition-all duration-150 active:scale-95',
        cancelButton: 'px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-hover text-white font-semibold text-sm transition-all duration-150 active:scale-95',
    },
}).then((result) => result.isConfirmed);

// Listener global utk toast notif (2026-08-09, fix bug: toast lama dipicu
// via <script> yg listen DOMContentLoaded di layouts/*.blade.php -- itu CUMA
// jalan sekali pas full page load, gak pernah lagi pas aksi AJAX Livewire
// (klik Simpan di modal manapun), jadi toast gak pernah muncul kalau gak
// diikuti reload halaman. Sekarang `session('success')`/dst dikonversi jadi
// event Livewire di server (`App\Livewire\Hooks\FlashToastHook`, didaftarkan
// global via `Livewire::componentHook()` -- OTOMATIS berlaku ke semua
// komponen, gak perlu ubah satu2), listener ini yg nangkep & munculin toast
// -- jalan bener baik pas full page load MAUPUN aksi AJAX.
// Spinner GLOBAL utk tombol `wire:click` (buka form Tambah/Edit/Detail, dst): tombol yg
// barusan diklik diberi kelas `.btn-memuat` (spinner CSS di app.css) sampai respons server
// datang. Tombol yg SUDAH punya spinner sendiri (<x-spinner>/wire:loading) dilewati agar
// tidak dobel. Klik terakhir hanya berlaku 400ms supaya tak nyangkut ke request lain (polling dll).
let tombolTerakhir = null;
let timerTombol = null;
document.addEventListener('click', (e) => {
    const el = e.target.closest('button[wire\\:click], a[wire\\:click]');
    if (!el || el.querySelector('[wire\\:loading]') || el.hasAttribute('wire:loading.attr')) return;
    tombolTerakhir = el;
    clearTimeout(timerTombol);
    timerTombol = setTimeout(() => { tombolTerakhir = null; }, 400);
}, true);

document.addEventListener('livewire:init', () => {
    // Indikator "Memuat data..." utk penyegaran TANPA klik tombol (filter/OPD/tahun, cari,
    // pagination): hanya commit yg berisi update properti / $set / method paging TANPA method
    // aksi lain (Simpan dll punya spinner sendiri). Ditunda 150ms agar request kilat tak berkedip.
    const METHOD_PAGING = ['$set', 'gotoPage', 'nextPage', 'previousPage', 'setPage'];
    let sedangMemuat = 0;
    let timerData = null;
    const tampilData = (on) => window.dispatchEvent(new CustomEvent('simbape-data', { detail: on }));

    Livewire.hook('commit', ({ component, commit, succeed, fail }) => {
        const el = tombolTerakhir;
        tombolTerakhir = null;
        if (el) {
            el.classList.add('btn-memuat');
            const selesai = () => el.classList.remove('btn-memuat');
            succeed(selesai);
            fail(selesai);
            return;
        }

        const panggilan = commit?.calls ?? [];
        const adaUpdate = Object.keys(commit?.updates ?? {}).length > 0;
        const hanyaPaging = panggilan.every((c) => METHOD_PAGING.includes(c.method));
        if (!hanyaPaging || (!adaUpdate && panggilan.length === 0)) return;
        if (component?.el?.hasAttribute('data-tanpa-loader')) return;
        // Selama modal/form terbuka, jangan gelapkan layar: isian form tampak berkedip.
        // Dicek se-dokumen (bukan hanya komponen ini): komponen anak di dalam modal juga terhitung.
        const modalTerbuka = [...document.querySelectorAll('.fixed.inset-0:not(.pointer-events-none)')].some((m) => m.getClientRects().length > 0);
        if (modalTerbuka) return;

        sedangMemuat++;
        clearTimeout(timerData);
        timerData = setTimeout(() => { if (sedangMemuat > 0) tampilData(true); }, 150);
        const beres = () => {
            sedangMemuat = Math.max(0, sedangMemuat - 1);
            if (sedangMemuat === 0) { clearTimeout(timerData); tampilData(false); }
        };
        succeed(beres);
        fail(beres);
    });

    Livewire.on('notify', ({ type, message }) => {
        const iconColor = { success: '#10b981', error: '#ef4444', warning: '#f59e0b' }[type] ?? '#3b82f6';
        // Berhasil = toast di atas; gagal/peringatan = kotak info yang harus ditutup user.
        if (type !== 'error' && type !== 'warning') {
            window.Toast.fire({ icon: type, title: message, iconColor });
            return;
        }
        window.Swal.fire({
            icon: type,
            iconColor,
            title: type === 'error' ? 'Tidak bisa diproses' : 'Perhatian',
            text: message,
            confirmButtonText: 'Mengerti',
            background: '#ffffff',
            color: '#1e293b',
            buttonsStyling: false,
            customClass: {
                popup: 'border border-slate-200 shadow-xl rounded-2xl',
                title: 'text-lg font-bold text-slate-800',
                confirmButton: 'px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-hover text-white font-semibold text-sm',
            },
        });
    });
});
