<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-6">
        <h1 class="text-2xl font-bold mb-6">Banners</h1>
        @if (session('success'))
            <div class="mb-4 p-4 bg-green-100 text-green-700 rounded">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 p-4 bg-red-100 text-red-700 rounded">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.banners.store') }}" enctype="multipart/form-data"
            class="bg-white p-6 rounded-xl grid md:grid-cols-2 gap-4 mb-6">
            @csrf
            <input name="title" value="{{ old('title') }}" placeholder="Title" required class="border rounded px-3 py-2">
            <input name="subtitle" value="{{ old('subtitle') }}" placeholder="Subtitle" class="border rounded px-3 py-2">
            <input name="link" value="{{ old('link') }}" placeholder="Link, e.g. /shop" class="border rounded px-3 py-2">
            <input name="sort_order" type="number" min="0" value="{{ old('sort_order', 0) }}" aria-label="Order" class="border rounded px-3 py-2">
            <input name="image" type="file" accept="image/jpeg,image/png,image/webp" required class="border rounded px-3 py-2">
            <button class="bg-primary text-white rounded px-4 py-2">Add Banner</button>
        </form>

        <div class="space-y-4">
            @forelse ($banners as $banner)
                <div class="bg-white p-4 rounded-xl flex flex-wrap items-center gap-4">
                    <img src="{{ asset('uploads/banners/' . $banner->image) }}" alt="{{ $banner->title }}" class="w-48 h-24 object-cover rounded">
                    <div class="flex-1">
                        <p class="font-bold">{{ $banner->title }}</p>
                        <p class="text-sm text-gray-500">{{ $banner->subtitle }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.banners.toggle', $banner) }}">
                        @csrf @method('PUT')
                        <button class="text-primary">{{ $banner->is_active ? 'Deactivate' : 'Activate' }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" class="js-confirm"
                        data-title="Delete Banner" data-text="Delete this banner?">
                        @csrf @method('DELETE')
                        <button class="text-red-500">Delete</button>
                    </form>
                </div>
            @empty
                <p class="text-gray-500">No banners yet.</p>
            @endforelse
        </div>
    </main>
</x-admin-layout>
