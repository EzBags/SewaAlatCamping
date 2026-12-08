<x-layout.public title="Cek booking">
    <div class="mx-auto grid max-w-6xl gap-12 px-4 pt-12 sm:px-6 lg:grid-cols-[1fr_420px]">
        <div>
            <h1 class="t-page">Cek booking</h1>
            <p class="mt-4 max-w-xl text-lg text-pine-soft">Masukkan kode booking dan email atau nomor HP yang dipakai saat reservasi. Jika pembayaran sudah terkonfirmasi, kartu pengambilan alat akan muncul di sini.</p>
            <p class="mt-6 max-w-xl text-pine-soft">Kode booking diawali <strong>BW-</strong> dan tertera di halaman pembayaran. Lupa kodenya? <a href="{{ route('login') }}" class="link">Masuk ke akun</a> untuk melihat riwayat sewa, atau hubungi WhatsApp basecamp.</p>
        </div>

        <form method="post" action="{{ route('booking-check.verify') }}" class="panel space-y-4 self-start p-6">
            @csrf
            <x-field name="code" label="Kode booking" placeholder="BW-XXXXXX" autocomplete="off" class="[&_input]:uppercase [&_input]:tabular" required />
            <x-field name="contact" label="Email atau nomor HP" placeholder="nama@email.com atau 0812…" required />
            <button class="btn btn-primary w-full">Tampilkan booking</button>
        </form>
    </div>
</x-layout.public>
