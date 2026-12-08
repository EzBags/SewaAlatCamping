<x-layout.dashboard title="Paket sewa">
    <x-slot:actions><a href="{{ route('dashboard.packages.create') }}" class="btn btn-primary">Tambah paket</a></x-slot:actions>

    <div class="grid gap-4 lg:grid-cols-2">
        @forelse ($packages as $package)
            <article class="panel p-5">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="text-2xl">{{ $package->name }}</h2>
                    @if ($package->is_active) <x-status value="active" label="Aktif" /> @else <x-status value="expired" label="Nonaktif" /> @endif
                </div>
                <p class="tabular mt-1">{{ rupiah($package->daily_rate) }}/hari, deposit {{ rupiah($package->deposit) }} <span class="text-sm text-muted">(harga satuan {{ rupiah($package->normalDailyRate()) }})</span></p>
                <p class="mt-2 text-sm text-pine-soft">{{ $package->items->map(fn ($i) => $i->pivot->qty.'× '.$i->name)->join(', ') }}</p>
                <div class="mt-4 flex gap-2">
                    <a href="{{ route('dashboard.packages.edit', $package) }}" class="btn btn-ghost btn-sm">Edit</a>
                    <form method="post" action="{{ route('dashboard.packages.destroy', $package) }}" data-confirm="Hapus {{ $package->name }}?" data-confirm-danger>@csrf @method('delete')<button class="btn btn-danger btn-sm">Hapus</button></form>
                </div>
            </article>
        @empty
            <div class="panel p-8 text-center text-muted lg:col-span-2">Belum ada paket.</div>
        @endforelse
    </div>
</x-layout.dashboard>
