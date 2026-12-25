<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-6">
        <h1 class="text-2xl font-bold mb-6">Reviews</h1>
        @if (session('success'))
            <div class="mb-4 p-4 bg-green-100 text-green-700 rounded">{{ session('success') }}</div>
        @endif
        <div class="space-y-4">
            @forelse ($reviews as $review)
                <div class="bg-white p-4 rounded-xl flex flex-wrap gap-4 items-start">
                    <div class="flex-1">
                        <p class="font-bold">{{ $review->product->name }}</p>
                        <p class="text-sm text-gray-500">{{ $review->user->name }} ·
                            {{ $review->created_at->format('d-m-Y') }}</p>
                        <p class="text-yellow-500">
                            {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</p>
                        <p class="whitespace-pre-line">{{ $review->comment }}</p>
                        @include('partials.review-images')
                    </div>
                    <form method="POST" action="{{ route('admin.reviews.toggle', $review) }}">
                        @csrf @method('PUT')
                        <button class="text-primary">{{ $review->is_visible ? 'Hide' : 'Show' }}</button>
                    </form>
                </div>
            @empty
                <p class="text-gray-500">No reviews yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $reviews->links() }}</div>
    </main>
</x-admin-layout>
