@props(['model', 'live' => false])

{{--
    Isian uang berpemisah ribuan (1.500.000, koma = desimal) supaya kelebihan
    angka 0 langsung terlihat. Nilai yang dikirim ke Livewire tetap angka biasa.
    Tombol titik dianggap koma agar "107700.50" tidak menjadi 10.770.050.
--}}
<input type="text" inputmode="decimal" autocomplete="off" wire:ignore
    data-model="{{ $model }}" data-live="{{ $live ? 1 : 0 }}"
    x-data="{
        awal: null,
        tulis(v) {
            return v === null || v === undefined || v === '' ? '' : Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 });
        },
        ketik(el) {
            const dariKanan = el.value.length - el.selectionStart;
            const [utuh, ...pecahan] = el.value.replace(/[^\d,]/g, '').split(',');
            const bulat = utuh.replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            el.value = pecahan.length ? (bulat || '0') + ',' + pecahan.join('').slice(0, 2) : bulat;
            const posisi = Math.max(el.value.length - dariKanan, 0);
            el.setSelectionRange(posisi, posisi);
            $wire.set(el.dataset.model, el.value === '' ? null : Number(el.value.replaceAll('.', '').replace(',', '.')), false);
        },
     }"
    x-effect="const v = $wire.get($el.dataset.model); if (document.activeElement !== $el) $el.value = tulis(v)"
    @focus="awal = $el.value"
    @input="ketik($el)"
    @keydown="if ($event.key === '.') { $event.preventDefault(); $el.setRangeText(',', $el.selectionStart, $el.selectionEnd, 'end'); ketik($el) }"
    @blur="if ($el.dataset.live === '1' && $el.value !== awal) $wire.set($el.dataset.model, $wire.get($el.dataset.model), true)"
    {{ $attributes->merge(['class' => 'form-input']) }}>
