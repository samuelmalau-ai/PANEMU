<footer class="mt-16 border-t border-slate-800 bg-slate-950 text-slate-300">
    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-9 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
        <div class="sm:col-span-2">
            <div class="w-fit rounded-xl bg-white px-2 py-1">
                <x-ui.brand-logo :show-tagline="false" size="sm" />
            </div>
            <p class="mt-3 max-w-md text-sm leading-6 text-slate-400">
                Connecting Farmers to Better Markets. Platform marketplace hasil pertanian untuk menemukan komoditas dengan informasi harga, satuan, dan stok yang transparan.
            </p>
        </div>

        <div>
            <h2 class="text-sm font-semibold text-white">Belanja &amp; komoditas</h2>
            <ul class="mt-3 space-y-2 text-sm text-slate-400">
                <li><a href="{{ route('home') }}#kategori" class="transition hover:text-emerald-300">Kategori produk</a></li>
                <li><a href="{{ route('home') }}#produk" class="transition hover:text-emerald-300">Produk tersedia</a></li>
                <li><a href="{{ route('home') }}#lokasi" class="transition hover:text-emerald-300">Lokasi penjual</a></li>
            </ul>
        </div>

        <div>
            <h2 class="text-sm font-semibold text-white">Akun</h2>
            <ul class="mt-3 space-y-2 text-sm text-slate-400">
                @guest
                    <li><a href="{{ route('login') }}" class="transition hover:text-emerald-300">Masuk</a></li>
                    <li><a href="{{ route('register') }}" class="transition hover:text-emerald-300">Daftar</a></li>
                @else
                    <li class="font-medium text-slate-200">{{ auth()->user()->name }}</li>
                    <li>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="transition hover:text-emerald-300">Keluar</button>
                        </form>
                    </li>
                @endguest
            </ul>
        </div>

        <p class="border-t border-slate-800 pt-5 text-xs text-slate-500 sm:col-span-2 lg:col-span-4">
            &copy; {{ date('Y') }} PANEMU. Harga ditampilkan dalam Rupiah (IDR).
        </p>
    </div>
</footer>
