<div class="space-y-6 mb-10">
    @forelse ($reviews as $review)
        <div>
            <h6 class="font-bold">{{ $review->user->name }}
                <span class="text-xs font-normal text-gray-500 ml-2">{{ $review->created_at->format('d-m-Y') }}</span>
            </h6>
            <p class="text-yellow-500">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
            </p>
            <p class="text-sm whitespace-pre-line">{{ $review->comment }}</p>
            @include('partials.review-images')
        </div>
    @empty
        <p class="text-sm text-gray-500">Belum ada review.</p>
    @endforelse
</div>

@if (session('success'))
    <p class="mb-4 text-green-700">{{ session('success') }}</p>
@endif

@auth
    @if ($product->canBeReviewedBy(auth()->user()))
        @php
            $mine = $product->reviews()->where('user_id', auth()->id())->first();
        @endphp
        <div class="bg-white p-6 rounded border">
            <h3 class="text-xl font-bold mb-4">{{ $mine ? 'Ubah review' : 'Tulis review' }}</h3>
            <form method="POST" action="{{ route('reviews.store', $product->id) }}" class="space-y-4"
                enctype="multipart/form-data">
                @csrf
                <label class="block">
                    <span class="block mb-2 font-medium">Rating</span>
                    <select name="rating" required class="border rounded p-2">
                        <option value="">Pilih rating</option>
                        @for ($i = 5; $i >= 1; $i--)
                            <option value="{{ $i }}" @selected((int) old('rating', $mine?->rating) === $i)>{{ $i }} ★</option>
                        @endfor
                    </select>
                </label>
                <textarea name="comment" maxlength="1000" placeholder="Komentar" class="w-full border p-3 rounded h-32">{{ old('comment', $mine?->comment) }}</textarea>
                <label class="block">
                    <span class="block mb-2 font-medium">Foto (maksimal 3, masing-masing 2 MB)</span>
                    <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp">
                </label>
                @foreach (['rating', 'comment', 'images', 'images.*'] as $field)
                    @error($field)
                        <p class="text-red-500 text-sm">{{ $message }}</p>
                    @enderror
                @endforeach
                <button class="bg-sky-700 text-white px-6 py-2 rounded">Kirim Review</button>
            </form>
        </div>
    @else
        <p class="text-sm text-gray-500">Review bisa ditulis setelah pesanan produk ini diterima.</p>
    @endif
@else
    <p class="text-sm text-gray-500"><a href="{{ route('login') }}" class="text-primary">Login</a> untuk menulis review.
    </p>
@endauth
