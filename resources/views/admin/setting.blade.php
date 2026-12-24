<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-6 bg-gray-100">

        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-800">Account Settings</h1>
            <p class="text-sm text-gray-500">Update your profile, security, and store preferences.</p>
        </div>

        <div class="w-full mx-auto">
            <div class="flex border-b border-gray-200 mb-8 overflow-x-auto no-scrollbar">
                <button
                    class="tab-btn {{ $tab === 'profile' ? 'active border-primary text-primary' : 'border-transparent' }} px-6 py-3 text-sm font-medium border-b-2 transition whitespace-nowrap"
                    data-target="profile-tab">
                    <i class="fa-solid fa-user-gear mr-2"></i> Profile Info
                </button>
                <button
                    class="tab-btn {{ $tab === 'security' ? 'active border-primary text-primary' : 'border-transparent' }} px-6 py-3 text-sm font-medium border-b-2 transition whitespace-nowrap"
                    data-target="security-tab">
                    <i class="fa-solid fa-shield-halved mr-2"></i> Password & Security
                </button>
                <button
                    class="tab-btn {{ $tab === 'store' ? 'active border-primary text-primary' : 'border-transparent' }} px-6 py-3 text-sm font-medium border-b-2 transition whitespace-nowrap"
                    data-target="store-tab">
                    <i class="fa-solid fa-store mr-2"></i> Store Configuration
                </button>
            </div>

            @if (session('status'))
                <div role="status" class="mb-6 p-4 bg-green-100 text-green-700 rounded-lg">
                    {{ session('status') === 'password-updated' ? 'Password updated.' : session('status') }}</div>
            @endif
            @if ($errors->any() || $errors->updatePassword->any())
                <div role="alert" class="mb-6 p-4 bg-red-100 text-red-700 rounded-lg">
                    @foreach (array_merge($errors->all(), $errors->updatePassword->all()) as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div id="profile-tab" class="tab-content {{ $tab === 'profile' ? '' : 'hidden' }} animate-fadeIn">
                <form action="{{ route('admin.settings.profile') }}" method="POST" enctype="multipart/form-data"
                    class="space-y-6">
                    @csrf
                    @method('PUT')
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
                        <h3 class="text-lg font-bold text-gray-800 mb-6 border-b pb-4">Personal Information</h3>

                        <div class="flex flex-col md:flex-row gap-8 items-start mb-8">
                            <div class="relative group">
                                @if ($user->avatar_path)
                                    <img src="{{ route('admin.settings.avatar') }}"
                                        class="w-32 h-32 rounded-full border-4 border-gray-100 shadow-sm object-cover"
                                        alt="Profile">
                                @else
                                    <div
                                        class="w-32 h-32 rounded-full border-4 border-gray-100 shadow-sm bg-gray-100 flex items-center justify-center text-gray-400 text-4xl">
                                        <i class="fa-solid fa-user"></i>
                                    </div>
                                @endif
                                <label
                                    class="absolute inset-0 flex items-center justify-center bg-black bg-opacity-40 rounded-full opacity-0 group-hover:opacity-100 cursor-pointer transition text-white">
                                    <i class="fa-solid fa-camera"></i>
                                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"
                                        class="hidden" aria-label="Profile photo">
                                </label>
                            </div>
                            <div class="flex-1 space-y-4 w-full">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                                        <input type="text" name="name" value="{{ old('name', $user->name) }}"
                                            required maxlength="255"
                                            class="w-full border px-4 py-2 rounded-lg focus:ring-1 focus:ring-primary outline-none text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Email
                                            Address</label>
                                        <input type="email" name="email" value="{{ old('email', $user->email) }}"
                                            required maxlength="255"
                                            class="w-full border px-4 py-2 rounded-lg focus:ring-1 focus:ring-primary outline-none text-sm">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                                    <input type="text" name="mobile" value="{{ old('mobile', $user->mobile) }}"
                                        inputmode="numeric" pattern="[0-9]{11,13}"
                                        class="w-full border px-4 py-2 rounded-lg focus:ring-1 focus:ring-primary outline-none text-sm">
                                    <p class="text-xs text-gray-500 mt-1">Enter 11-13 digits. Profile photos: JPG, PNG
                                        or
                                        WebP, up to 2 MB.</p>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 border-t pt-6">
                            <button type="submit"
                                class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-blue-600 transition text-sm font-medium shadow-md">Save
                                Changes</button>
                        </div>
                    </div>
                </form>
            </div>

            <div id="security-tab" class="tab-content {{ $tab === 'security' ? '' : 'hidden' }} animate-fadeIn">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8 max-w-2xl mx-auto">
                    <h3 class="text-lg font-bold text-gray-800 mb-6 border-b pb-4">Update Password</h3>
                    <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                            <input type="password" name="current_password" required autocomplete="current-password"
                                class="w-full border px-4 py-2 rounded-lg focus:ring-1 focus:ring-primary outline-none text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                            <input type="password" name="password" required autocomplete="new-password"
                                class="w-full border px-4 py-2 rounded-lg focus:ring-1 focus:ring-primary outline-none text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                            <input type="password" name="password_confirmation" required autocomplete="new-password"
                                class="w-full border px-4 py-2 rounded-lg focus:ring-1 focus:ring-primary outline-none text-sm">
                        </div>
                        <div class="pt-4">
                            <button type="submit"
                                class="w-full bg-primary text-white py-2.5 rounded-lg hover:bg-blue-600 transition font-medium shadow-sm">Update
                                Password</button>
                        </div>
                    </form>

                    {{-- <div class="mt-8 pt-6 border-t">
                        <h4 class="text-sm font-bold text-red-600 mb-2">Two-Factor Authentication</h4>
                        <p class="text-xs text-gray-500 mb-4">Two-factor authentication is not available yet.</p>
                        <button type="button" disabled
                            class="px-4 py-2 border border-primary text-primary rounded-lg text-xs font-bold opacity-50 cursor-not-allowed">Enable
                            2FA</button>
                    </div> --}}
                </div>
            </div>

            <div id="store-tab" class="tab-content {{ $tab === 'store' ? '' : 'hidden' }} animate-fadeIn">
                <form action="{{ route('admin.settings.store') }}" method="POST"
                    class="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
                    @csrf
                    @method('PUT')
                    <h3 class="text-lg font-bold text-gray-800 mb-6 border-b pb-4">Store Settings</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Store Name</label>
                                <input type="text" name="name" value="{{ old('name', $settings->name) }}"
                                    required maxlength="255"
                                    class="w-full border px-4 py-2 rounded-lg focus:ring-1 focus:ring-primary outline-none text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Currency</label>
                                <select disabled aria-label="Currency"
                                    class="w-full border px-4 py-2 rounded-lg focus:ring-1 focus:ring-primary outline-none text-sm bg-white">
                                    <option selected>IDR (Rp)</option>
                                </select>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Store Status</label>
                                <div class="flex items-center gap-3 py-2">
                                    <input type="hidden" name="is_online" value="0">
                                    <label class="relative inline-block w-10 h-5 cursor-pointer">
                                        <input type="checkbox" name="is_online" value="1" class="peer sr-only"
                                            aria-label="Store online" @checked(old('is_online', $settings->is_online))>
                                        <span
                                            class="absolute inset-0 bg-gray-400 peer-checked:bg-green-500 rounded-full transition"></span>
                                        <span
                                            class="absolute w-5 h-5 bg-white border border-gray-300 rounded-full transition-transform peer-checked:translate-x-5"></span>
                                    </label>
                                    <span class="text-sm text-gray-600">Online / Public</span>
                                </div>
                                <p class="text-xs text-gray-500">Offline prevents new orders; existing orders can still
                                    be paid.</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Order Notifications
                                    Email</label>
                                <input type="email" name="order_notification_email"
                                    value="{{ old('order_notification_email', $settings->order_notification_email) }}"
                                    maxlength="255"
                                    class="w-full border px-4 py-2 rounded-lg focus:ring-1 focus:ring-primary outline-none text-sm">
                                <p class="text-xs text-gray-500 mt-1">Saved for future use; order email notifications
                                    are not active.</p>

                            </div>
                        </div>
                        <div class="flex justify-end pt-8">
                            <button
                                class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-blue-600 transition text-sm font-medium shadow-md">Update
                                Store</button>
                        </div>
                </form>
            </div>
        </div>

        </div>

    </main>

    <script>
        // Tabs Switching Logic
        const tabBtns = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');

        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                // Remove active classes
                tabBtns.forEach(b => b.classList.remove('active', 'border-primary', 'text-primary'));
                tabContents.forEach(c => c.classList.add('hidden'));

                // Add active classes
                btn.classList.add('active', 'border-primary', 'text-primary');
                const target = btn.getAttribute('data-target');
                document.getElementById(target).classList.remove('hidden');
                const url = new URL(window.location.href);
                url.searchParams.set('tab', target.replace('-tab', ''));
                window.history.replaceState({}, '', url);
            });
        });
    </script>

</x-admin-layout>
