<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['name', 'slug', 'status', 'image', 'parent_id'])]
class Category extends Model
{
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /** Semua produk di kategori ini, baik kategori utama maupun tambahan. */
    public function linkedProducts()
    {
        return $this->belongsToMany(Product::class, 'category_product');
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'category_id');
    }
}
