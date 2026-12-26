<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <link href="{{ asset('favicon.ico') }}" rel="shortcut icon" type="image/x-icon" />
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3b82f6', // Brand Blue
                        secondary: '#1f2937', // Dark Gray
                        sidebar: '#111827', // Darker Gray for Sidebar
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />

    <style>
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-100 font-sans antialiased">

    <div class="flex h-screen overflow-hidden">

        <aside id="sidebar"
            class="fixed inset-y-0 left-0 z-50 w-64 bg-sky-800 text-gray-100 transition-transform transform -translate-x-full md:translate-x-0 md:static md:inset-0 flex flex-col">
            <div class="flex items-center justify-center h-16 bg-sky-700 border-b border-gray-800">
                <a href="{{ route('admin.index') }}"><img src="{{ asset('assets/images/logo.png') }}" alt="Logo"
                        class="h-12" /></a>
            </div>

            <div class="flex-1 overflow-y-auto py-4">
                <nav class="px-4 space-y-2">
                    @if (auth()->user()->utype === 'ADM')
                        <a href="{{ route('admin.index') }}"
                            class="nav-link flex items-center gap-3 px-4 py-2.5 text-gray-100 hover:text-white hover:bg-gray-800 rounded-lg transition">
                            <i class="fa-solid fa-gauge-high w-5 text-center"></i>
                            <span>Dashboard</span>
                        </a>
                    @endif

                    <p class="px-4 text-xs font-semibold text-gray-300 uppercase mt-4 mb-2">Management</p>

                    <a href="{{ route('admin.products') }}"
                        class="nav-link flex items-center gap-3 px-4 py-2.5 text-gray-100 hover:text-white hover:bg-gray-800 rounded-lg transition">
                        <i class="fa-solid fa-box w-5 text-center"></i>
                        <span>Products</span>
                    </a>

                    <a href="{{ route('admin.categories') }}"
                        class="nav-link flex items-center gap-3 px-4 py-2.5 text-gray-100 hover:text-white hover:bg-gray-800 rounded-lg transition">
                        <i class="fa-solid fa-layer-group w-5 text-center"></i>
                        <span class="font-medium">Categories</span>
                    </a>

                    <a href="{{ route('admin.brands') }}"
                        class="nav-link flex items-center gap-3 px-4 py-2.5 text-gray-100 hover:text-white hover:bg-gray-800 rounded-lg transition">
                        <i class="fa-solid fa-tag w-5 text-center"></i>
                        <span>Brands</span>
                    </a>

                    @if (auth()->user()->utype === 'ADM')
                        <a href="{{ route('admin.coupons') }}"
                            class="nav-link flex items-center gap-3 px-4 py-2.5 text-gray-100 hover:text-white hover:bg-gray-800 rounded-lg transition">
                            <i class="fa-solid fa-ticket w-5 text-center"></i>
                            <span>Coupons</span>
                        </a>
                    @endif

                    <a href="{{ route('admin.orders') }}"
                        class="nav-link flex items-center gap-3 px-4 py-2.5 text-gray-100 hover:text-white hover:bg-gray-800 rounded-lg transition">
                        <i class="fa-solid fa-cart-shopping w-5 text-center"></i>
                        <span>Orders</span>
                    </a>

                    <a href="{{ route('admin.stock.movements') }}"
                        class="nav-link flex items-center gap-3 px-4 py-2.5 text-gray-100 hover:text-white hover:bg-gray-800 rounded-lg transition">
                        <i class="fa-solid fa-clock-rotate-left w-5 text-center"></i>
                        <span>Stock History</span>
                    </a>

                    @if (auth()->user()->utype === 'ADM')
                        <a href="{{ route('admin.customers') }}"
                            class="nav-link flex items-center gap-3 px-4 py-2.5 text-gray-100 hover:text-white hover:bg-gray-800 rounded-lg transition">
                            <i class="fa-solid fa-users w-5 text-center"></i>
                            <span>Customers</span>
                        </a>
                    @endif

                    @if (auth()->user()->utype === 'ADM')
                        <a href="{{ route('admin.banners') }}"
                            class="nav-link flex items-center gap-3 px-4 py-2.5 text-gray-100 hover:text-white hover:bg-gray-800 rounded-lg transition">
                            <i class="fa-solid fa-image w-5 text-center"></i>
                            <span>Banners</span>
                        </a>
                    @endif

                    <a href="{{ route('admin.contact-messages.index') }}"
                        class="nav-link flex items-center gap-3 px-4 py-2.5 text-gray-100 hover:text-white hover:bg-gray-800 rounded-lg transition">
                        <i class="fa-regular fa-envelope w-5 text-center"></i>
                        <span>Contact Messages</span>
                    </a>

                    <a href="{{ route('admin.reviews') }}"
                        class="nav-link flex items-center gap-3 px-4 py-2.5 text-gray-100 hover:text-white hover:bg-gray-800 rounded-lg transition">
                        <i class="fa-regular fa-star w-5 text-center"></i>
                        <span>Reviews</span>
                    </a>

                    @if (auth()->user()->utype === 'ADM')
                        <a href="{{ route('admin.reports') }}"
                            class="nav-link flex items-center gap-3 px-4 py-2.5 text-gray-100 hover:text-white hover:bg-gray-800 rounded-lg transition">
                            <i class="fa-solid fa-chart-column w-5 text-center"></i>
                            <span>Sales Report</span>
                        </a>
                    @endif

                    <p class="px-4 text-xs font-semibold text-gray-300 uppercase mt-4 mb-2">Settings</p>

                    <a href="{{ route('admin.settings') }}"
                        class="nav-link flex items-center gap-3 px-4 py-2.5 text-gray-100 hover:text-white hover:bg-gray-800 rounded-lg transition">
                        <i class="fa-solid fa-gear w-5 text-center"></i>
                        <span>General Settings</span>
                    </a>
                </nav>
            </div>

            <div class="p-4 border-t border-gray-800">
                <a href="{{ route('logout') }}"
                    onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
                    class="nav-link flex items-center gap-3 w-full px-4 py-2 text-gray-100 hover:text-white hover:bg-gray-800 rounded-lg transition">
                    <i class="fa-solid fa-right-from-bracket w-5 text-center"></i>
                    <span>Logout</span>
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
                    @csrf
                </form>
            </div>

        </aside>

        <div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden md:hidden"></div>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">

            <header class="bg-white shadow-sm h-16 flex items-center justify-between px-6 z-30">
                <button id="mobile-menu-btn" class="text-gray-500 focus:outline-none md:hidden">
                    <i class="fa-solid fa-bars text-2xl"></i>
                </button>

                <div class="hidden md:flex items-center bg-gray-100 rounded-lg px-3 py-2 w-96">
                    <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                    <input type="text" placeholder="Search categories..."
                        class="bg-transparent border-none outline-none ml-2 text-sm w-full text-gray-600">
                </div>

                <div class="flex items-center gap-6">
                    <button class="relative text-gray-500 hover:text-primary transition">
                        <i class="fa-regular fa-bell text-xl"></i>
                    </button>
                    <div class="flex items-center gap-3">
                        <div class="text-right hidden sm:block">
                            <p class="text-sm font-bold text-gray-700">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-gray-500">{{ auth()->user()->utype === 'ADM' ? 'Admin' : 'Staff' }}
                            </p>
                        </div>
                        @if (auth()->user()->avatar_path)
                            <img src="{{ route('admin.settings.avatar') }}" alt="Admin"
                                class="w-10 h-10 rounded-full border border-gray-200 object-cover">
                        @else
                            <span
                                class="w-10 h-10 rounded-full border border-gray-200 flex items-center justify-center bg-gray-100 text-gray-500"><i
                                    class="fa-solid fa-user"></i></span>
                        @endif
                    </div>
                </div>
            </header>

            <!-- Main Content Start -->

            {{ $slot }}

            <!-- Main Content End -->

        </div>
    </div>

    @include('partials.ui-feedback')

    <script>
        // Sidebar Toggle
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');

        function toggleSidebar() {
            const isClosed = sidebar.classList.contains('-translate-x-full');
            if (isClosed) {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            }
        }

        mobileMenuBtn.addEventListener('click', toggleSidebar);
        overlay.addEventListener('click', toggleSidebar);

        document.addEventListener("DOMContentLoaded", function() {
            // 1. Get the current URL filename
            const currentLocation = window.location.pathname.split("/").pop();

            // 2. Select all navigation links
            const menuLinks = document.querySelectorAll(".nav-link");

            menuLinks.forEach(link => {
                // 3. Check if link's href matches the current location
                const linkHref = link.getAttribute("href");

                if (linkHref === currentLocation) {
                    // 4. Apply Active Tailwind Classes
                    link.classList.add("bg-primary", "text-white", "shadow-md");
                    link.classList.remove("hover:bg-sky-700");

                    // 5. Optionally bold the text
                    const span = link.querySelector("span");
                    if (span) span.classList.add("font-medium");
                }
            });
        });
    </script>
    @stack('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const nameInput = document.getElementById('name');
            const slugInput = document.getElementById('slug');

            if (!nameInput || !slugInput) return;

            let slugManuallyEdited = false;

            // Generate slug dari brand name
            function generateSlug(text) {
                return text
                    .toLowerCase()
                    .trim()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/[\s-]+/g, '-')
                    .replace(/^-+|-+$/g, '');
            }

            // Deteksi apakah slug diedit secara manual
            slugInput.addEventListener('input', function() {
                slugManuallyEdited = true;
            });

            // Reset manual edit jika slug dikosongkan
            slugInput.addEventListener('input', function() {
                if (this.value.trim() === '') {
                    slugManuallyEdited = false;
                }
            });

            // Generate slug otomatis saat nama brand diketik
            nameInput.addEventListener('input', function() {
                if (!slugManuallyEdited) {
                    slugInput.value = generateSlug(this.value);
                }
            });
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
    <script>
        document.addEventListener('submit', function(event) {
            const form = event.target;
            if (!form.matches('.js-confirm')) return;

            event.preventDefault();
            Swal.fire({
                title: form.dataset.title || 'Are you sure?',
                text: form.dataset.text || 'This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete',
                confirmButtonColor: '#ef4444',
            }).then(result => result.isConfirmed && form.submit());
        });

        @foreach (['success', 'error'] as $type)
            @if (session($type))
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: '{{ $type }}',
                    title: @json(session($type)),
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                });
            @endif
        @endforeach
    </script>
</body>

</html>
