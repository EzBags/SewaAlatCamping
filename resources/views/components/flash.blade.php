{{-- Pesan status (sukses) dan ringkasan galat umum. --}}
@if (session('status'))
    <div role="status" class="no-print mb-6 flex items-start gap-3 rounded-md border border-moss/40 bg-moss-soft px-4 py-3 text-pine">
        <svg viewBox="0 0 20 20" class="mt-0.5 h-5 w-5 shrink-0 text-moss" aria-hidden="true"><path fill="currentColor" d="M8.2 13.6 4.6 10l-1.4 1.4 5 5 9-9-1.4-1.4z"/></svg>
        <p>{{ session('status') }}</p>
    </div>
@endif

@php $general = collect(['items', 'payment', 'status', 'id_card', 'reason', 'replacement', 'item', 'category', 'package', 'user', 'role', 'refund_amount', 'components'])->filter(fn ($k) => $errors->has($k)); @endphp
@if ($general->isNotEmpty())
    <div role="alert" class="no-print mb-6 rounded-md border border-blaze-ink/40 bg-blaze-soft px-4 py-3 text-pine">
        <p class="font-bold">Belum bisa diproses:</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach ($general as $key)
                @foreach ($errors->get($key) as $message)
                    <li>{{ $message }}</li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif
