<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SavedCart;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class CartService
{
    protected string $instance = 'default';
    protected ?string $lastRowid = null;
    protected int $defaultTax = 10;

    public function instance(string $name): self
    {
        $this->instance = $name;
        return $this;
    }

    public function getChart(): Collection
    {
        $cart = Session::get("cart.{$this->instance}", collect());
        $collection = $cart instanceof Collection ? $cart : collect($cart);
        return $collection->map(function ($item) {
            return is_array($item) ? (object) $item : $item;
        });
    }


    public function add(
        mixed $id,
        ?string $name = null,
        ?int $qty = null,
        ?float $price = null,
        array $options = [],
        ?int $tax = null
    ): self {
        if (is_array($id)) {
            return $this->addArray($id);
        }

        $cart = $this->getChart();

        $rowId = md5((string) $id . serialize($options));

        // Gunakan tax default jika tidak ditentukan
        $tax = $tax ?? $this->defaultTax;

        if ($cart->has($rowId)) {
            $cartItem = $cart->get($rowId);

            $cartItem->qty += $qty;
            $cartItem->tax = $tax;
            $cartItem->subtotal = $cartItem->qty * $cartItem->price;
        } else {
            $cartItem = (object) [
                'rowId' => $rowId,
                'id' => $id,
                'name' => $name,
                'qty' => $qty,
                'price' => $price,
                'options' => $options,
                'tax' => $tax,
                'subtotal' => $qty * $price,
                'associatedModel' => null,
            ];
        }

        $cart->put($rowId, $cartItem);

        $this->lastRowid = $rowId;

        $this->store($cart);
        $this->invalidateShipping();

        return $this;
    }

    protected function addArray(array $data): self
    {
        return $this->add(
            $data['id'] ?? null,
            $data['name'] ?? null,
            (int) ($data['qty'] ?? 1),
            (float) ($data['price'] ?? 0),
            $data['options'] ?? [],
            isset($data['tax']) ? (int) $data['tax'] : null
        );
    }

    public function associate(string $model): self
    {
        if (!$this->lastRowid) {
            return $this;
        }

        $cart = $this->getChart();
        $item = $cart->get($this->lastRowid);

        if ($item) {
            $item->associatedModel = $model;
            $cart->put($this->lastRowid, $item);
            $this->store($cart);
        }
        return $this;
    }

    public function model(string $rowId): ?object
    {
        $item = $this->getChart()->get($rowId);

        if ($item && $item->associatedModel) {
            return $item->associatedModel::find($item->id);
        }
        return null;
    }

    public function content(): Collection
    {
        return $this->getChart();
    }

    public function update(string $rowId, mixed $data): object|bool
    {
        $cart = $this->getChart();
        if (!$cart->has($rowId)) return false;

        $item = $cart->get($rowId);

        if (is_numeric($data)) {
            $item->qty = (int) $data;
        } else {
            foreach ($data as $key => $value) {
                $item->$key = $value;
            }
        }

        $item->subtotal = $item->qty * $item->price;
        $this->store($cart);
        $this->invalidateShipping();
        return true;
    }

    public function remove(string $rowId): void
    {
        $cart = $this->getChart();
        $cart->forget($rowId);
        $this->store($cart);
        $this->invalidateShipping();
    }

    public function destroy(): void
    {
        Session::forget("cart.{$this->instance}");
        $this->persist(collect());
        $this->invalidateShipping();
    }

    protected function store(Collection $cart): void
    {
        Session::put("cart.{$this->instance}", $cart);
        $this->persist($cart);
    }

    /** Simpan salinan cart/wishlist milik user yang login ke database. */
    protected function persist(Collection $cart): void
    {
        if (! Auth::check()) {
            return;
        }

        $key = ['user_id' => Auth::id(), 'instance' => $this->instance];

        if ($cart->isEmpty()) {
            SavedCart::where($key)->delete();

            return;
        }

        SavedCart::updateOrCreate($key, ['content' => $cart->map(fn($item) => (array) $item)->all()]);
    }

    /** Gabungkan data tersimpan dengan isi session saat user login. */
    public function restore(int $userId): void
    {
        foreach (['cart', 'wishlist'] as $instance) {
            $this->instance($instance);
            $session = $this->getChart();
            $saved = collect(SavedCart::where('user_id', $userId)->where('instance', $instance)->value('content') ?? []);
            $active = Product::whereIn('id', $saved->pluck('id'))->where('status', true)->pluck('id')->all();

            foreach ($saved as $rowId => $item) {
                // Isi session (terbaru) lebih diutamakan
                if (! $session->has($rowId) && in_array($item['id'], $active)) {
                    $session->put($rowId, (object) $item);
                }
            }

            if ($session->isNotEmpty()) {
                $this->store($session);
                $this->invalidateShipping();
            }
        }
    }

    protected function invalidateShipping(): void
    {
        if ($this->instance === 'cart') {
            Session::forget(['cart_shipping_quote', 'shipping_rates', 'shipping_rate_location', 'shipping_rate_cart', 'shipping_rate_origin', 'shipping_rate_expires']);
        }
    }

    public function subTotal(): float
    {
        return (float) $this->getChart()->sum('subtotal');
    }

    public function subTax(): float
    {
        return (float) $this->getChart()->sum(function ($item) {
            return ($item->price * $item->qty) * ($item->tax / 100);
        });
    }

    public function total(): float
    {
        return $this->subTotal() + $this->subTax();
    }

    public function count(): int
    {
        return (int) $this->getChart()->sum('qty');
    }
    /**
     * Create a new class instance.
     */
    // public function __construct() {}
}
