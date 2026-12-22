<x-app-layout>
    <!-- Main Content Start -->

    <div class="relative bg-sky-700 text-white h-64 flex items-center justify-center bg-cover bg-center"
        style="background-image: url('assets/images/page-banner.jpg');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h2 class="text-4xl font-bold mb-2">My Account</h2>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="index.php" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li class="text-primary">My Account</li>
            </ul>
        </div>
    </div>

    <section class="py-16">
        <div class="container mx-auto px-4">
            <div class="flex flex-col lg:flex-row gap-8">

                @include('users.sidebar')

                <div class="w-full lg:w-3/4">

                    <div id="dashboard" @class([
                        'account-tab-content',
                        'hidden' => $activeTab !== 'dashboard',
                    ])>
                        <div class="bg-white border rounded p-6">
                            <h4 class="text-xl font-bold mb-4">Dashboard</h4>
                            <div class="bg-blue-50 border-l-4 border-primary p-4 mb-6">
                                <p>Hello, <strong>{{ Auth::user()->name }}</strong> (If Not
                                    <strong>{{ Auth::user()->name }} !</strong> <a href="{{ route('logout') }}"
                                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
                                        class="text-primary hover:underline">Logout</a>)
                                </p>
                            </div>
                            <p class="text-gray-600 leading-relaxed">
                                From your account dashboard, you can easily check & view your recent orders, manage your
                                shipping and billing addresses, and edit your password and account details.
                            </p>
                        </div>
                    </div>

                    <div id="orders" @class(['account-tab-content', 'hidden' => $activeTab !== 'orders'])>
                        <div class="bg-white border rounded p-6">
                            <h4 class="text-xl font-bold mb-6">Orders</h4>
                            @include('checkout.index')
                        </div>
                    </div>

                    <div id="downloads" @class([
                        'account-tab-content',
                        'hidden' => $activeTab !== 'downloads',
                    ])>
                        <div class="bg-white border rounded p-6">
                            <h4 class="text-xl font-bold mb-6">Download</h4>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="bg-gray-100 border-b">
                                            <th class="p-4 font-bold">Product</th>
                                            <th class="p-4 font-bold">Date</th>
                                            <th class="p-4 font-bold">Expire</th>
                                            <th class="p-4 font-bold">Download</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y">
                                        <tr>
                                            <td class="p-4">Mostarizing Oil</td>
                                            <td class="p-4">Aug 22, 2020</td>
                                            <td class="p-4">Yes</td>
                                            <td class="p-4"><a href="#"
                                                    class="text-primary hover:underline">Download File</a></td>
                                        </tr>
                                        <tr>
                                            <td class="p-4">Katopeno Altuni</td>
                                            <td class="p-4">July 22, 2020</td>
                                            <td class="p-4">Never</td>
                                            <td class="p-4"><a href="#"
                                                    class="text-primary hover:underline">Download File</a></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div id="payment" @class(['account-tab-content', 'hidden' => $activeTab !== 'payment'])>
                        <div class="bg-white border rounded p-6">
                            <h4 class="text-xl font-bold mb-4">Payment Method</h4>
                            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4">
                                <p class="text-yellow-700">You Can't Save Your Payment Method yet.</p>
                            </div>
                        </div>
                    </div>

                    <div id="address" @class(['account-tab-content', 'hidden' => $activeTab !== 'address'])>
                        <div class="bg-white border rounded p-6">
                            <h4 class="text-xl font-bold mb-6">Address</h4>
                            @if (session('address_success'))
                                <div class="mb-6 p-4 bg-green-100 text-green-700 rounded">
                                    {{ session('address_success') }}</div>
                            @endif
                            <div class="grid md:grid-cols-2 gap-8">
                                @foreach (['billing' => 'Billing', 'shipping' => 'Shipping'] as $type => $label)
                                    @php($savedAddress = $addresses->get($type))
                                    <div class="border p-4 rounded bg-gray-50">
                                        <h5 class="font-bold text-lg mb-2">{{ $label }} Address</h5>
                                        @if ($savedAddress)
                                            <address class="not-italic text-sm text-gray-600 mb-4">
                                                <strong
                                                    class="block text-gray-800 text-base mb-1">{{ $savedAddress->name }}</strong>
                                                {{ $savedAddress->address }}<br>
                                                {{ $savedAddress->locality }}<br>
                                                {{ $savedAddress->city }}, {{ $savedAddress->state }}
                                                {{ $savedAddress->postal_code }}<br>
                                                @if ($savedAddress->landmark)
                                                    {{ $savedAddress->landmark }}<br>
                                                @endif
                                                Phone: {{ $savedAddress->phone }}
                                            </address>
                                        @else
                                            <p class="text-sm text-gray-500 mb-4">No {{ strtolower($label) }} address
                                                saved.</p>
                                        @endif
                                        <a href="{{ route('users.addresses.edit', $type) }}"
                                            class="inline-block bg-primary text-white px-4 py-2 rounded hover:bg-blue-600 text-sm"><i
                                                class="fa fa-edit"></i> {{ $savedAddress ? 'Edit' : 'Add' }}
                                            Address</a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div id="details" @class(['account-tab-content', 'hidden' => $activeTab !== 'details'])>
                        <div class="bg-white border rounded p-6">
                            <h4 class="text-xl font-bold mb-6">Account Details</h4>
                            <div class="space-y-4">
                                @include('profile.partials.update-profile-information-form', [
                                    'returnToAccount' => true,
                                ])
                                @include('profile.partials.update-password-form', [
                                    'returnToAccount' => true,
                                ])
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    <!-- Main Content End -->

    <script>
        const tabBtns = document.querySelectorAll('.account-tab-btn');
        const tabContents = document.querySelectorAll('.account-tab-content');

        tabBtns.forEach(btn => {
            btn.addEventListener('click', (event) => {
                if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey)
                    return;
                event.preventDefault();
                tabBtns.forEach(b => {
                    b.classList.remove('active');
                    b.classList.remove('bg-primary');
                    b.classList.remove('text-white');
                });
                btn.classList.add('active');
                btn.classList.add('bg-primary');
                btn.classList.add('text-white');

                tabContents.forEach(content => content.classList.add('hidden'));
                const targetId = btn.getAttribute('data-target');
                document.getElementById(targetId).classList.remove('hidden');

                const url = new URL(window.location.href);
                url.searchParams.set('tab', targetId);
                window.history.replaceState(null, '', url);
            });
        });
    </script>

</x-app-layout>
