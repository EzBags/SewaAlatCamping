@php
    $allItems = $categories->flatMap->items;
    $initialQty = [];
    foreach ($allItems as $item) {
        $initialQty['i'.$item->id] = (int) old('items.'.$item->id, $preselectItem === $item->id ? 1 : 0);
    }
    foreach ($packages as $package) {
        $initialQty['p'.$package->id] = (int) old('packages.'.$package->id, $preselectPackage === $package->id ? 1 : 0);
    }
    $config = [
        'endpoint' => route('reservation.availability'),
        'start' => old('start_date', $start),
        'end' => old('end_date', $end),
        'qty' => $initialQty,
        'items' => $allItems->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'rate' => $i->daily_rate, 'deposit' => $i->deposit])->values(),
        'packages' => $packages->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'rate' => $p->daily_rate, 'deposit' => $p->deposit, 'parts' => $p->items->pluck('pivot.qty', 'id')])->values(),
    ];
@endphp

<x-layout.public title="Reservasi alat camping">
    <div class="mx-auto max-w-6xl px-4 pb-24 pt-12 sm:px-6 lg:pb-0">
        <h1 class="text-6xl sm:text-7xl">Reservasi</h1>
        <p class="mt-3 max-w-2xl text-lg text-pine/80">Pilih tanggal dulu, sisa stok di bawah akan menyesuaikan. @guest Sudah punya akun? <a href="{{ route('login') }}" class="link">Masuk</a> agar riwayat sewa tersimpan. @endguest</p>

        <div class="mt-8"><x-flash /></div>
        @if ($replacementBlocked)
            <div role="alert" class="mb-8 rounded-md border-2 border-blaze-ink/50 bg-blaze-soft p-4">
                <p class="font-bold">Lunasi tagihan penggantian alat dulu.</p>
                <p class="mt-1">Akunmu masih punya tagihan alat rusak/hilang. Reservasi baru bisa dibuat setelah lunas. <a href="{{ route('account.index') }}" class="link">Buka tagihan di halaman akun</a>.</p>
            </div>
        @endif

        <form method="post" action="{{ route('reservation.store') }}" x-data="reservation(@js($config))" class="grid gap-10 lg:grid-cols-[1fr_360px] lg:items-start" novalidate>
            @csrf
            <div class="space-y-12">
                {{-- 1. Tanggal --}}
                <fieldset>
                    <legend class="font-display text-3xl font-extrabold" style="font-stretch: 72%">1. Tanggal sewa</legend>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <x-field name="start_date" label="Tanggal ambil" type="date" x-model="start" min="{{ today()->toDateString() }}" required />
                        <x-field name="end_date" label="Tanggal kembali" type="date" x-model="end" x-bind:min="start" required hint="Maksimal {{ $maxDays }} hari." />
                    </div>
                    <p class="mt-3 font-bold" aria-live="polite">
                        <span x-show="!dateError"><span x-text="days"></span> hari sewa <span x-show="loading" class="font-normal text-muted">(memperbarui stok…)</span></span>
                        <span x-show="dateError" x-text="dateError" class="text-blaze-ink"></span>
                    </p>
                </fieldset>

                {{-- 2. Alat & paket --}}
                <fieldset>
                    <legend class="font-display text-3xl font-extrabold" style="font-stretch: 72%">2. Pilih paket atau alat</legend>
                    @error('items') <p class="field-error mt-2">{{ $message }}</p> @enderror

                    <h2 class="mt-6 text-2xl">Paket</h2>
                    <ul class="mt-2 divide-y divide-line border-y border-line">
                        @foreach ($packages as $package)
                            @include('public.partials.qty-row', ['key' => 'p'.$package->id, 'field' => 'packages['.$package->id.']', 'name' => $package->name, 'rate' => $package->daily_rate, 'note' => $package->items->map(fn ($i) => $i->pivot->qty.'× '.$i->name)->join(', ')])
                        @endforeach
                    </ul>

                    @foreach ($categories as $category)
                        @continue($category->items->isEmpty())
                        <h2 class="mt-8 text-2xl">{{ $category->name }}</h2>
                        <ul class="mt-2 divide-y divide-line border-y border-line">
                            @foreach ($category->items as $item)
                                @include('public.partials.qty-row', ['key' => 'i'.$item->id, 'field' => 'items['.$item->id.']', 'name' => $item->name, 'rate' => $item->daily_rate, 'note' => 'Deposit '.rupiah($item->deposit).' per unit', 'photo' => $item->photoUrl()])
                            @endforeach
                        </ul>
                    @endforeach
                </fieldset>

                {{-- 3. Kontak --}}
                <fieldset>
                    <legend class="font-display text-3xl font-extrabold" style="font-stretch: 72%">3. Data kontak</legend>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <x-field class="sm:col-span-2" name="contact_name" label="Nama lengkap (sesuai KTP)" :value="$user?->name" autocomplete="name" required />
                        <x-field name="contact_email" label="Email" type="email" :value="$user?->email" autocomplete="email" required hint="Dipakai untuk cek booking." />
                        <x-field name="contact_phone" label="Nomor HP (WhatsApp)" type="tel" :value="$user?->phone" autocomplete="tel" inputmode="tel" placeholder="081234567890" required />
                        <x-field class="sm:col-span-2" name="notes" label="Catatan untuk staff (opsional)" type="textarea" rows="3" placeholder="Mis. ambil jam 05.00, tujuan Gunung Merbabu via Selo" />
                    </div>
                </fieldset>
            </div>

            {{-- Ringkasan --}}
            <aside id="panel-ringkasan" class="panel scroll-mt-4 p-5 lg:sticky lg:top-6" aria-labelledby="ringkasan">
                <h2 id="ringkasan" class="text-3xl">Ringkasan</h2>
                <p class="mt-1 text-sm text-muted"><span x-text="tanggal(start)"></span> sampai <span x-text="tanggal(end)"></span>, <span x-text="days"></span> hari</p>

                <ul class="mt-4 space-y-2 text-[0.95rem]" aria-live="polite">
                    <template x-for="line in lines" :key="line.key">
                        <li class="flex justify-between gap-3"><span><span x-text="line.qty"></span>× <span x-text="line.name"></span></span><span class="tabular shrink-0" x-text="rupiah(line.total)"></span></li>
                    </template>
                    <li x-show="lines.length === 0" class="text-muted">Belum ada alat dipilih.</li>
                </ul>

                <dl class="mt-4 space-y-1 border-t border-line pt-4">
                    <div class="flex justify-between"><dt>Sewa</dt><dd class="tabular" x-text="rupiah(subtotal)"></dd></div>
                    <div class="flex justify-between"><dt>Deposit (kembali)</dt><dd class="tabular" x-text="rupiah(deposit)"></dd></div>
                    <div class="flex justify-between border-t border-line pt-2 text-xl font-bold"><dt>Total bayar</dt><dd class="tabular" x-text="rupiah(subtotal + deposit)"></dd></div>
                </dl>

                <div x-show="shortages.length" x-cloak role="alert" class="mt-4 rounded-md border border-blaze-ink/40 bg-blaze-soft p-3 text-sm">
                    <p class="font-bold">Stok tidak cukup di tanggal ini:</p>
                    <ul class="mt-1 list-disc pl-5"><template x-for="s in shortages"><li x-text="s"></li></template></ul>
                </div>

                <label class="mt-5 flex items-start gap-3 text-sm">
                    <input type="checkbox" name="agree" value="1" class="mt-0.5 h-5 w-5 shrink-0 accent-pine" @checked(old('agree')) required>
                    <span>Saya setuju membayar deposit dan mengganti alat yang rusak atau hilang sesuai hasil pemeriksaan saat pengembalian.</span>
                </label>
                @error('agree') <p class="field-error">{{ $message }}</p> @enderror

                <button class="btn btn-primary mt-5 w-full" :disabled="lines.length === 0 || shortages.length > 0 || !!dateError || loading">Lanjut ke pembayaran</button>
                <p class="mt-2 text-center text-sm text-muted">Stok ditahan 60 menit setelah reservasi dibuat.</p>
            </aside>

            {{-- Bar total untuk layar kecil: ringkasan ada di bawah daftar alat yang panjang --}}
            <div x-show="lines.length" x-cloak class="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-paper/95 px-4 py-3 shadow-[0_-8px_24px_-16px_rgba(21,48,42,.5)] backdrop-blur lg:hidden">
                <div class="mx-auto flex max-w-6xl items-center justify-between gap-3">
                    <p class="leading-tight" aria-live="polite">
                        <span class="text-sm text-muted"><span x-text="lines.length"></span> pilihan, <span x-text="days"></span> hari</span><br>
                        <span class="tabular text-lg font-bold" x-text="rupiah(subtotal + deposit)"></span>
                        <span x-show="shortages.length" class="block text-sm font-bold text-blaze-ink">Stok tidak cukup</span>
                    </p>
                    <a href="#panel-ringkasan" class="btn btn-primary">Lihat ringkasan</a>
                </div>
            </div>
        </form>
    </div>
</x-layout.public>
