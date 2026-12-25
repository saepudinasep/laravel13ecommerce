<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ReviewController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('admin.review', ['reviews' => Review::with(['product', 'user', 'images'])->latest()->paginate(20)]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Product $product)
    {
        abort_unless($product->status && $product->canBeReviewedBy($request->user()), 403);

        $data = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:1000',
            'images' => 'nullable|array|max:3',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);
        unset($data['images']);

        // Satu review per pembeli; kirim lagi berarti memperbarui
        $review = $product->reviews()->updateOrCreate(['user_id' => $request->user()->id], $data);

        // Foto baru menggantikan foto lama; tanpa unggahan, foto lama dipertahankan
        if ($request->hasFile('images')) {
            foreach ($review->images as $old) {
                File::delete(public_path('uploads/reviews/' . $old->path));
                $old->delete();
            }

            foreach ($request->file('images') as $file) {
                $name = Str::uuid() . '.' . $file->extension();
                $file->move(public_path('uploads/reviews'), $name);
                $review->images()->create(['path' => $name]);
            }
        }

        return back()->with('success', 'Review saved. Thank you!');
    }

    public function toggle(Review $review)
    {
        $review->update(['is_visible' => ! $review->is_visible]);

        return back()->with('success', 'Review updated successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Review $review)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Review $review)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Review $review)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Review $review)
    {
        //
    }
}
