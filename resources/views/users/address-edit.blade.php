<x-app-layout>
    <section class="container mx-auto px-4 py-16 max-w-3xl">
        <h1 class="text-2xl font-bold mb-6">{{ ucfirst($type) }} Address</h1>
        @if ($errors->any())
            <div class="mb-6 p-4 bg-red-100 text-red-700 rounded" role="alert">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('users.addresses.update', $type) }}" class="bg-gray-50 border rounded p-8">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach ([
                    'name' => ['Full Name', 255],
                    'phone' => ['Phone Number', 30],
                    'postal_code' => ['Postal Code', 20],
                    'state' => ['Province / State', 100],
                    'city' => ['Town / City', 100],
                    'address' => ['House no, Building Name', 255],
                    'locality' => ['Road Name / Area', 255],
                    'landmark' => ['Landmark (optional)', 255],
                ] as $field => [$label, $max])
                    @php
                        $default = $address?->{$field};
                        if ($default === null && $field === 'name') $default = auth()->user()->name;
                        if ($default === null && $field === 'phone') $default = auth()->user()->mobile;
                    @endphp
                    <div>
                        <label for="{{ $field }}" class="block mb-2 text-sm font-medium">{{ $label }}{{ $field === 'landmark' ? '' : ' *' }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'phone' ? 'tel' : 'text' }}"
                            value="{{ old($field, $default) }}" maxlength="{{ $max }}" @required($field !== 'landmark')
                            class="w-full border p-3 rounded focus:outline-none focus:border-primary bg-white">
                    </div>
                @endforeach
            </div>
            <div class="flex flex-wrap gap-4 mt-6">
                <button class="bg-primary text-white px-6 py-3 rounded font-bold">Save Address</button>
                <a href="{{ route('users.index', ['tab' => 'address']) }}" class="border px-6 py-3 rounded">Cancel</a>
            </div>
        </form>
    </section>
</x-app-layout>
