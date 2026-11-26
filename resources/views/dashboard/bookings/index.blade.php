<x-layout.dashboard title="Transaksi">
    <form method="get" class="panel flex flex-wrap items-end gap-3 p-4" role="search">
        <div class="min-w-56 flex-1">
            <label for="q" class="field-label">Cari kode, nama, email, atau HP</label>
            <input id="q" name="q" value="{{ $search }}" class="input" placeholder="BW-… atau nama pemesan">
        </div>
        <div>
            <label for="status" class="field-label">Status</label>
            <select id="status" name="status" class="input">
                <option value="">Semua status</option>
                @foreach (\App\Models\Booking::STATUS_LABELS as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="tagihan" value="1" class="h-5 w-5 accent-pine" @checked(request('tagihan'))> Ada tagihan ganti</label>
        <button class="btn btn-dark">Terapkan</button>
        @if ($search || $status || request('tagihan'))
            <a href="{{ route('dashboard.bookings.index') }}" class="btn btn-ghost">Reset</a>
        @endif
    </form>

    @include('dashboard.bookings.table')
    <div class="mt-6">{{ $bookings->links() }}</div>
</x-layout.dashboard>
