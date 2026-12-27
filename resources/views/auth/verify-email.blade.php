<x-app-layout>
    <section class="py-16 sm:py-24">
        <div class="container mx-auto px-4">
            <div class="max-w-md mx-auto bg-white border rounded-2xl shadow-sm p-8 text-center">
                <div
                    class="mx-auto mb-6 w-20 h-20 rounded-full bg-sky-100 text-sky-700 flex items-center justify-center text-3xl">
                    <i class="fa-solid fa-envelope-circle-check"></i>
                </div>

                <h1 class="text-2xl font-bold text-gray-800 mb-3">Cek email Anda</h1>
                <p class="text-gray-600">Kami sudah mengirim link verifikasi ke</p>
                <p class="font-semibold text-gray-800 break-all mb-3">{{ auth()->user()->email }}</p>
                <p class="text-sm text-gray-500 mb-6">Klik link di email tersebut untuk mengaktifkan akun. Belum masuk?
                    Cek folder spam.</p>

                @if (session('status') === 'verification-link-sent')
                    <p role="status" class="mb-6 rounded-lg bg-green-50 text-green-700 text-sm p-3">
                        <i class="fa-solid fa-circle-check mr-1"></i> Link verifikasi baru sudah dikirim.
                    </p>
                @endif

                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit"
                        class="w-full bg-sky-700 text-white font-medium py-3 rounded-lg hover:bg-sky-800 transition">
                        <i class="fa-solid fa-paper-plane mr-1"></i> Kirim ulang email
                    </button>
                </form>

                <form method="POST" action="{{ route('logout') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="text-sm text-gray-500 underline hover:text-gray-800">
                        Keluar atau pakai akun lain
                    </button>
                </form>
            </div>
        </div>
    </section>
</x-app-layout>
