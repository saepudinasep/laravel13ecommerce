@if ($review->images->isNotEmpty())
    <div class="flex flex-wrap gap-2 mt-2">
        @foreach ($review->images as $image)
            <a href="{{ asset('uploads/reviews/' . $image->path) }}" target="_blank" rel="noopener">
                <img src="{{ asset('uploads/reviews/' . $image->path) }}" alt="Foto review"
                    class="w-20 h-20 object-cover rounded border">
            </a>
        @endforeach
    </div>
@endif
