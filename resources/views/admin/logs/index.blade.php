<x-layout.dashboard title="Catatan tindakan">
    <form method="get" class="panel flex flex-wrap items-end gap-3 p-4">
        <div>
            <label for="oleh" class="field-label">Dilakukan oleh</label>
            <select id="oleh" name="oleh" class="input">
                <option value="">Semua staff dan admin</option>
                @foreach ($actors as $actor)
                    <option value="{{ $actor->id }}" @selected($actorId === $actor->id)>{{ $actor->name }} ({{ $actor->roleLabel() }})</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-dark">Terapkan</button>
    </form>

    <ol class="panel mt-4 divide-y divide-line">
        @forelse ($logs as $log)
            <li class="grid gap-1 p-4 sm:grid-cols-[170px_180px_1fr] sm:gap-4">
                <time datetime="{{ $log->created_at->toIso8601String() }}" class="text-sm text-muted">{{ tanggal($log->created_at, 'j M Y, H.i') }}</time>
                <span class="font-bold">{{ $log->user?->name ?? 'Akun terhapus' }}</span>
                <span>{{ $log->description }} <span class="text-sm text-muted">({{ $log->action }}{{ $log->ip_address ? ', IP '.$log->ip_address : '' }})</span></span>
            </li>
        @empty
            <li class="p-8 text-center text-muted">Belum ada tindakan tercatat.</li>
        @endforelse
    </ol>
    <div class="mt-6">{{ $logs->links() }}</div>
</x-layout.dashboard>
