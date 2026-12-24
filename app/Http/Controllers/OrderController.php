<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['pending', 'processing', 'shipped', 'delivered', 'cancelled'])],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $orders = Order::with('user')
            ->when(isset($filters['search']) && $filters['search'] !== '', function ($query) use ($filters) {
                $search = $filters['search'];
                $query->where(function ($query) use ($search) {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('user', fn($query) => $query->where('name', 'like', "%{$search}%"));
                    if (preg_match('/^(?:#?ORD-)?([0-9]+)$/i', $search, $matches)) {
                        $query->orWhere('id', (int) $matches[1]);
                    }
                });
            })
            ->when($filters['status'] ?? null, fn($query, $status) => $query->where('status', $status))
            ->when($filters['date'] ?? null, fn($query, $date) => $query->whereDate('created_at', $date))
            ->latest('id')->paginate(12)->withQueryString();

        return view('admin.order', compact('orders'));
    }

    public function create(): View
    {
        return view('admin.order-create', [
            'customers' => User::where('utype', 'USR')->where('status', 'active')->orderBy('name')->get(),
            'choices' => $this->productChoices(),
        ]);
    }

    /** Daftar pilihan "idProduk:idVarian" beserta labelnya untuk order manual. */
    private function productChoices(): array
    {
        $choices = [];
        $products = Product::where('status', true)->where('stock_status', 'instock')->orderBy('name')->get();

        foreach ($products as $product) {
            $variants = $product->sellableVariants();

            foreach ($variants->isEmpty() ? [null] : $variants as $variant) {
                $stock = $variant && ! $variant->is_default ? $variant->quantity : $product->quantity;
                if ($stock > 0) {
                    $label = $variant ? "{$product->name} ({$variant->name})" : $product->name;
                    $choices[$product->id . ':' . ($variant?->id ?? 0)] = "{$label} - {$stock} in stock";
                }
            }
        }

        return $choices;
    }

    public function store(Request $request, OrderService $orders): RedirectResponse
    {
        $request->merge(['items' => collect($request->input('items', []))->map(function ($item) {
            if (is_string($item['choice'] ?? null)) {
                [$productId, $variantId] = array_pad(explode(':', $item['choice'], 2), 2, 0);
                $item['product_id'] = $productId;
                $item['variant_id'] = (int) $variantId ?: null;
            }

            return $item;
        })->all()]);

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'shipping_name' => ['required', 'string', 'max:255'],
            'shipping_phone' => ['required', 'string', 'max:30'],
            'shipping_address' => ['required', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'min:1'],
            'items.*.variant_id' => ['nullable', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);
        $order = $orders->create(User::findOrFail($data['user_id']), $data['items'], $data);

        return redirect()->route('admin.orders.show', $order)->with('success', 'Order created. The customer can pay from their order page.');
    }

    public function show(Order $order): View
    {
        return view('admin.order-show', ['order' => $order->load(['user', 'items'])]);
    }

    public function update(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['processing', 'shipped', 'delivered', 'cancelled'])],
            'tracking_number' => ['nullable', 'required_if:status,shipped', 'string', 'max:50', 'regex:/^[A-Za-z0-9-]+$/'],
        ]);
        DB::transaction(function () use ($order, $data, $orders) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $next = $data['status'];
            if ($next === 'cancelled' && $order->status === 'pending' && $order->payment_status === 'unpaid' && ! $order->payment_request_started_at) {
                $orders->cancelLocked($order);

                return;
            }
            $allowed = ['pending' => 'processing', 'processing' => 'shipped', 'shipped' => 'delivered'];
            if ($order->payment_status !== 'paid' || (($allowed[$order->status] ?? null) !== $next && ! ($order->status === 'shipped' && $next === 'shipped'))) {
                throw ValidationException::withMessages([
                    'status' => 'This status change is not allowed. Orders with a payment token can only be cancelled after Midtrans confirms cancellation or expiry.',
                ]);
            }
            $order->status = $next;
            if ($next === 'shipped') {
                $order->tracking_number = $data['tracking_number'];
                $order->shipped_at ??= now();
            } elseif ($next === 'delivered') {
                $order->delivered_at = now();
            }
            $order->save();
        }, attempts: 3);

        return back()->with('success', 'Order updated successfully.');
    }
}
