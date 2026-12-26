<div id="page-loader" class="hidden fixed inset-0 items-center justify-center" style="z-index: 9999; background: rgba(0,0,0,.35)"
    role="status" aria-label="Memuat">
    <i class="fa-solid fa-circle-notch fa-spin text-white text-5xl"></i>
</div>

@auth
    <form id="confirm-logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
        @csrf
    </form>
@endauth

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script>
    (function() {
        const loader = document.getElementById('page-loader');
        let timer, skip = false;

        function showLoader(visible) {
            loader.classList.toggle('hidden', !visible);
            loader.classList.toggle('flex', visible);
        }

        // Berlaku untuk semua perpindahan halaman: link, form, dan form.submit()
        window.addEventListener('beforeunload', () => {
            if (skip) {
                skip = false;
                return;
            }
            timer = setTimeout(() => showLoader(true), 150);
            setTimeout(() => showLoader(false), 15000);
        });

        // Halaman dibuka lagi lewat tombol Back
        window.addEventListener('pageshow', () => {
            clearTimeout(timer);
            showLoader(false);
        });

        // Unduhan tidak memindahkan halaman, jadi jangan tampilkan loading
        document.addEventListener('click', event => {
            if (event.target.closest('a[download], a[href*="export"]')) skip = true;
        }, true);
        document.addEventListener('submit', event => {
            if ((event.target.getAttribute('action') || '').includes('export')) skip = true;
        }, true);

        // Konfirmasi untuk semua link logout (fase capture, sebelum onclick bawaannya)
        document.addEventListener('click', event => {
            const link = event.target.closest('a[href$="/logout"]');
            if (!link) return;

            event.preventDefault();
            event.stopPropagation();

            Swal.fire({
                title: 'Keluar dari akun?',
                text: 'Anda perlu login lagi untuk melanjutkan.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, keluar',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#ef4444',
            }).then(result => {
                if (result.isConfirmed) document.getElementById('confirm-logout-form').submit();
            });
        }, true);

        @if ($toast = session()->pull('toast'))
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: @json($toast),
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
            });
        @endif
    })();
</script>
