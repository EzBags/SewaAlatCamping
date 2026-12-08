<div class="panel mt-4 table-wrap" tabindex="0" role="region" aria-label="Tabel transaksi">
    <table class="table min-w-[860px]">
        <thead>
            <tr>
                <th scope="col">Kode</th>
                <th scope="col">Pemesan</th>
                <th scope="col">Tanggal sewa</th>
                <th scope="col" class="text-right">Total</th>
                <th scope="col">Bayar</th>
                <th scope="col">Status</th>
                <th scope="col">Dibuat</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookings as $booking)
                <tr>
                    <td data-label="Kode"><a href="{{ route('dashboard.bookings.show', $booking->code) }}" class="tabular link">{{ $booking->code }}</a></td>
                    <td data-label="Pemesan">{{ $booking->contact_name }}<br><span class="text-sm text-muted">{{ $booking->contact_phone }}</span></td>
                    <td data-label="Tanggal sewa" class="whitespace-nowrap">{{ tanggal($booking->start_date, 'j M') }} – {{ tanggal($booking->end_date, 'j M Y') }}</td>
                    <td data-label="Total" class="tabular text-right">{{ rupiah($booking->total) }}</td>
                    <td data-label="Bayar" class="text-sm">{{ ['paid' => 'Lunas', 'unpaid' => 'Belum', 'refunded' => 'Direfund'][$booking->payment_status] ?? $booking->payment_status }}</td>
                    <td data-label="Status">
                        <span class="status-stack">
                            <x-status :booking="$booking" />
                            @if ($booking->replacement_status === 'unpaid')
                                <x-status value="unpaid" label="Tagihan ganti" />
                            @endif
                        </span>
                    </td>
                    <td data-label="Dibuat" class="whitespace-nowrap text-sm text-muted">{{ tanggal($booking->created_at, 'j M Y, H.i') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-muted">Tidak ada transaksi yang cocok dengan filter.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
