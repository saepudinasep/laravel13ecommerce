<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-6">
        <h1 class="text-2xl font-bold mb-4">Search</h1>
        <div class="md:hidden mb-4">@include('partials.admin-search')</div>

        @forelse ($results as $group => $items)
            <div class="bg-white rounded-xl p-6 mb-4">
                <h2 class="font-bold mb-2">{{ $group }}</h2>
                @foreach ($items as [$title, $info, $url])
                    <a href="{{ $url }}" class="flex justify-between gap-4 border-b py-2 text-sm hover:text-primary">
                        <span>{{ $title }}</span>
                        <span class="text-gray-500">{{ $info }}</span>
                    </a>
                @endforeach
            </div>
        @empty
            <p class="text-gray-500">{{ $q === '' ? 'Ketik kata kunci lalu tekan Enter.' : "Tidak ada hasil untuk \"{$q}\"." }}</p>
        @endforelse
    </main>
</x-admin-layout>
