{{-- Satu baris pilihan alat/paket dengan stepper jumlah dan sisa stok langsung. --}}
<li class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 py-4" :class="get('{{ $key }}') > 0 && 'bg-moss-soft/40'">
    @isset($photo)
        <img src="{{ $photo }}" alt="" loading="lazy" width="56" height="56" class="h-14 w-14 shrink-0 rounded-md border border-line object-cover">
    @endisset
    <div class="min-w-0 flex-1 basis-48">
        <p class="font-bold" id="lbl-{{ $key }}">{{ $name }}</p>
        <p class="text-sm text-muted">{{ $note }}</p>
    </div>
    <p class="w-28 text-sm">
        <span class="tabular font-bold">{{ rupiah($rate) }}</span><span class="text-muted">/hari</span><br>
        <span x-show="left('{{ $key }}') !== undefined" :class="left('{{ $key }}') === 0 ? 'text-blaze-ink font-bold' : 'text-muted'"
              x-text="left('{{ $key }}') === 0 ? 'Habis di tanggal ini' : 'Sisa ' + left('{{ $key }}')"></span>
    </p>
    <div class="flex items-center gap-1" role="group" aria-labelledby="lbl-{{ $key }}">
        <button type="button" class="btn btn-ghost h-11 w-11 px-0" @click="step('{{ $key }}', -1)" :disabled="get('{{ $key }}') === 0" aria-label="Kurangi {{ $name }}">−</button>
        <input type="number" name="{{ $field }}" min="0" max="50" inputmode="numeric" class="input tabular w-16 text-center" x-model.number="qty['{{ $key }}']" aria-label="Jumlah {{ $name }}">
        <button type="button" class="btn btn-ghost h-11 w-11 px-0" @click="step('{{ $key }}', 1, left('{{ $key }}'))" :disabled="left('{{ $key }}') !== undefined && get('{{ $key }}') >= left('{{ $key }}')" aria-label="Tambah {{ $name }}">+</button>
    </div>
</li>
