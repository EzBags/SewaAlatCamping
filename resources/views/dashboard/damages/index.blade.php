<x-layout.dashboard title="Kondisi alat">
    <p class="max-w-3xl text-pine-soft">Temuan kerusakan dan kehilangan dari pemeriksaan pengembalian. Biayanya menjadi tagihan wajib bagi pelanggan, dan KTP jaminan ditahan sampai lunas.</p>

    <section class="mt-8" aria-labelledby="ditarik">
        <h2 id="ditarik" class="text-3xl">Unit ditarik dari stok</h2>
        @if ($outOfService->isEmpty())
            <p class="mt-3 text-muted">Semua unit dalam kondisi layak sewa.</p>
        @else
            <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($outOfService as $item)
                    <li class="panel flex items-center justify-between gap-3 p-4">
                        <span><strong>{{ $item->name }}</strong><br><span class="text-sm text-muted">{{ $item->out_of_service }} dari {{ $item->total_stock }} unit tidak bisa disewa</span></span>
                        <a href="{{ route('dashboard.items.edit', $item) }}" class="btn btn-ghost btn-sm">Perbarui</a>
                    </li>
                @endforeach
            </ul>
            <p class="mt-2 text-sm text-muted">Setelah diperbaiki atau diganti, kurangi angka "unit rusak/hilang" di halaman edit alat.</p>
        @endif
    </section>

    <section class="mt-10" aria-labelledby="temuan">
        <h2 id="temuan" class="text-3xl">Riwayat temuan</h2>
        <div class="panel mt-4 table-wrap" tabindex="0" role="region" aria-label="Riwayat temuan kerusakan">
            <table class="table min-w-[820px]">
                <thead><tr><th scope="col">Tanggal</th><th scope="col">Booking</th><th scope="col">Alat</th><th scope="col">Jenis</th><th scope="col">Keterangan</th><th scope="col" class="text-right">Biaya</th><th scope="col">Tagihan</th></tr></thead>
                <tbody>
                    @forelse ($reports as $report)
                        <tr>
                            <td data-label="Tanggal" class="whitespace-nowrap text-sm">{{ tanggal($report->created_at, 'j M Y') }}</td>
                            <td data-label="Booking"><a href="{{ route('dashboard.bookings.show', $report->booking->code) }}" class="tabular link">{{ $report->booking->code }}</a><br><span class="text-sm text-muted">{{ $report->booking->contact_name }}</span></td>
                            <td data-label="Alat">{{ $report->qty }}× {{ $report->item?->name ?? 'Alat terhapus' }}</td>
                            <td data-label="Jenis"><x-status :value="$report->type" :label="$report->typeLabel()" /></td>
                            <td data-label="Keterangan" class="max-w-72 text-sm">{{ $report->description }}</td>
                            <td data-label="Biaya" class="tabular text-right">{{ rupiah($report->charge_amount) }}</td>
                            <td data-label="Tagihan">
                                @if ($report->booking->replacement_status === 'unpaid') <x-status value="unpaid" label="Belum lunas" />
                                @elseif ($report->booking->replacement_status === 'paid') <x-status value="paid" label="Lunas" />
                                @else <span class="text-sm text-muted">Tanpa biaya</span> @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-muted">Belum ada temuan kerusakan atau kehilangan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $reports->links() }}</div>
    </section>
</x-layout.dashboard>
