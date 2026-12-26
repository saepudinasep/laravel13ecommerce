<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;

class AdminSearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:100']);
        $q = trim((string) ($data['q'] ?? ''));
        $results = [];

        if ($q !== '') {
            $like = "%{$q}%";

            $results['Products'] = Product::where('name', 'like', $like)->orWhere('SKU', 'like', $like)
                ->orWhereHas('variants', fn($query) => $query->where('sku', 'like', $like))
                ->take(10)->get()
                ->map(fn($p) => [$p->name, $p->SKU, route('admin.product.edit', $p->id)]);

            $results['Categories'] = Category::where('name', 'like', $like)->take(10)->get()
                ->map(fn($c) => [$c->name, 'Category', route('admin.category.edit', $c->id)]);

            // Nomor pesanan bisa ditulis "ORD-12" atau "12"
            $number = preg_match('/^#?(?:ORD-)?(\d{1,18})$/i', $q, $match) ? (int) $match[1] : null;
            $results['Orders'] = Order::where('shipping_name', 'like', $like)
                ->when($number, fn($query) => $query->orWhere('id', $number))
                ->latest('id')->take(10)->get()
                ->map(fn($o) => ["ORD-{$o->id} · {$o->shipping_name}", $o->status, route('admin.orders.show', $o->id)]);

            // Data pelanggan hanya untuk admin
            if ($request->user()->utype === 'ADM') {
                $results['Customers'] = User::where('utype', 'USR')
                    ->where(fn($query) => $query->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)->orWhere('mobile', 'like', $like))
                    ->take(10)->get()
                    ->map(fn($u) => [$u->name, $u->email, route('admin.customers.edit', $u->id)]);
            }
        }

        return view('admin.search', ['q' => $q, 'results' => array_filter($results, fn($items) => $items->isNotEmpty())]);
    }
}
