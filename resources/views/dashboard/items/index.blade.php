<x-layout.dashboard title="Alat camping">
    <x-slot:actions><a href="{{ route('dashboard.items.create') }}" class="btn btn-primary">Tambah alat</a></x-slot:actions>

    <div class="panel table-wrap" tabindex="0" role="region" aria-label="Daftar alat">
        <table class="table min-w-[900px]">
            <thead>
                <tr>
                    <th scope="col">Alat</th><th scope="col">Kategori</th>
                    <th scope="col" class="text-right">Tarif/hari</th><th scope="col" class="text-right">Biaya ganti</th>
                    <th scope="col" class="text-right">Stok total</th><th scope="col" class="text-right">Rusak/hilang</th>
                    <th scope="col">Status</th><th scope="col"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td data-label="Alat" class="font-bold"><span class="flex items-center gap-3"><img src="{{ $item->photoUrl() }}" alt="" loading="lazy" class="icon-in-dark h-10 w-10 shrink-0 rounded-lg object-cover">{{ $item->name }}</span></td>
                        <td data-label="Kategori">{{ $item->category->name }}</td>
                        <td data-label="Tarif/hari" class="tabular text-right">{{ rupiah($item->daily_rate) }}</td>
                        <td data-label="Biaya ganti" class="tabular text-right">{{ rupiah($item->replacement_cost) }}</td>
                        <td data-label="Stok total" class="tabular text-right">{{ $item->total_stock }}</td>
                        <td data-label="Rusak/hilang" class="tabular text-right {{ $item->out_of_service ? 'font-bold text-blaze-ink' : '' }}">{{ $item->out_of_service }}</td>
                        <td data-label="Status">@if ($item->is_active) <x-status value="active" label="Aktif" /> @else <x-status value="expired" label="Nonaktif" /> @endif</td>
                        <td data-label="" class="whitespace-nowrap text-right">
                            <a href="{{ route('dashboard.items.edit', $item) }}" class="btn btn-ghost btn-sm">Edit</a>
                            <form method="post" action="{{ route('dashboard.items.destroy', $item) }}" class="inline" data-confirm="Hapus {{ $item->name }}?" data-confirm-danger>@csrf @method('delete')<button class="btn btn-danger btn-sm">Hapus</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-8 text-center text-muted">Belum ada alat. <a href="{{ route('dashboard.items.create') }}" class="link">Tambah alat pertama</a>.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layout.dashboard>
