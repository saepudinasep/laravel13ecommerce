<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use UnexpectedValueException;

class ShippingService
{
    private function client()
    {
        $key = config('services.rajaongkir.key');
        $origin = config('services.rajaongkir.origin');
        if (! is_string($key) || $key === '' || ! is_numeric($origin) || (int) $origin < 1) {
            throw ValidationException::withMessages(['shipping' => 'Shipping is not configured. Please contact the administrator.']);
        }

        return Http::timeout(15)->withHeaders(['key' => $key])->acceptJson();
    }

    public function locations(string $level, ?int $parent = null): array
    {
        $paths = [
            'province' => 'province',
            'city' => 'city',
            'district' => 'district',
            'subdistrict' => 'sub-district',
        ];
        if (! isset($paths[$level]) || ($level !== 'province' && ($parent === null || $parent < 1))) {
            throw ValidationException::withMessages(['shipping' => 'Please select a valid location.']);
        }
        $path = $paths[$level] . ($level === 'province' ? '' : '/' . $parent);
        $response = $this->client()->get('https://rajaongkir.komerce.id/api/v1/destination/' . $path)->throw();
        $data = $response->json('data');
        if ($response->json('meta.status') !== 'success' || ! is_array($data)) {
            throw new UnexpectedValueException('Invalid RajaOngkir location response.');
        }
        foreach ($data as $location) {
            if (
                ! is_array($location) || ! isset($location['id'], $location['name'])
                || filter_var($location['id'], FILTER_VALIDATE_INT) === false || (int) $location['id'] < 1
                || ! is_string($location['name']) || trim($location['name']) === '' || strlen($location['name']) > 100
                || ($level === 'subdistrict' && (! isset($location['zip_code']) || ! is_scalar($location['zip_code'])
                    || trim((string) $location['zip_code']) === '' || strlen((string) $location['zip_code']) > 20))
            ) {
                throw new UnexpectedValueException('Invalid RajaOngkir location.');
            }
        }

        return $data;
    }

    public function destination(array $selection): array
    {
        $selected = [];
        $parent = null;
        foreach (['province', 'city', 'district', 'subdistrict'] as $level) {
            $location = collect($this->locations($level, $parent))
                ->first(fn($item) => (int) $item['id'] === (int) $selection[$level]);
            if (! $location) {
                throw ValidationException::withMessages(['shipping' => 'Please select a valid destination within the selected region.']);
            }
            $selected[$level] = $location;
            $parent = (int) $location['id'];
        }
        $label = implode(', ', [
            $selected['subdistrict']['name'],
            $selected['district']['name'],
            $selected['city']['name'],
            $selected['province']['name'],
            (string) $selected['subdistrict']['zip_code'],
        ]);
        if (strlen($label) > 255) {
            throw new UnexpectedValueException('RajaOngkir destination label is too long.');
        }

        return [
            'id' => (int) $selected['subdistrict']['id'],
            'label' => $label,
            'province_name' => $selected['province']['name'],
            'city_name' => $selected['city']['name'],
            'district_name' => $selected['district']['name'],
            'subdistrict_name' => $selected['subdistrict']['name'],
            'zip_code' => (string) $selected['subdistrict']['zip_code'],
        ];
    }

    public function rates(int $destination, int $weight): array
    {
        $response = $this->client()->asForm()->post('https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost', [
            'origin' => config('services.rajaongkir.origin'),
            'destination' => $destination,
            'weight' => $weight,
            'courier' => 'jne',
            'price' => 'lowest',
        ])->throw();
        $data = $response->json('data');
        if ($response->json('meta.status') !== 'success' || ! is_array($data)) {
            throw new UnexpectedValueException('Invalid RajaOngkir rate response.');
        }
        foreach ($data as $rate) {
            if (
                ! is_array($rate) || ! isset($rate['code'], $rate['service'], $rate['cost'], $rate['etd'])
                || strtolower((string) $rate['code']) !== 'jne' || ! is_string($rate['service'])
                || $rate['service'] === '' || filter_var($rate['cost'], FILTER_VALIDATE_INT) === false
                || (int) $rate['cost'] < 0 || (int) $rate['cost'] > 999999999999
                || strlen($rate['service']) > 200 || ! is_string($rate['etd'])
            ) {
                throw new UnexpectedValueException('Invalid RajaOngkir rate.');
            }
        }

        return $data;
    }

    public function cartSignature(Collection $items, bool $lock = false): array
    {
        $lines = [];
        foreach ($items as $item) {
            $id = (int) (is_array($item) ? $item['product_id'] : $item->id);
            $variantId = (int) (is_array($item) ? ($item['variant_id'] ?? 0) : ($item->options['variant_id'] ?? 0));
            $qty = (int) (is_array($item) ? $item['quantity'] : $item->qty);
            $key = sprintf('%020d:%020d', $id, $variantId);
            $lines[$key] ??= [$id, $variantId, 0];
            $lines[$key][2] += $qty;
        }
        ksort($lines);
        if (! $lines) {
            throw ValidationException::withMessages(['shipping' => 'Your cart is empty.']);
        }
        $query = Product::whereIn('id', array_column($lines, 0))->orderBy('id');
        $products = ($lock ? $query->lockForUpdate() : $query)->get()->keyBy('id');
        $weight = 0;
        $signature = [];
        foreach ($lines as [$id, $variantId, $qty]) {
            $product = $products->get($id);
            $variant = $variantId && $product ? $product->variants()->whereKey($variantId)->first() : null;
            $source = $variant && ! $variant->is_default ? $variant : $product;
            if (! $product || ($variantId && ! $variant) || $qty < 1 || $qty > 100000 || (int) $source->weight < 1) {
                throw ValidationException::withMessages(['shipping' => 'A cart product or its weight is invalid.']);
            }
            $weight += (int) $source->weight * $qty;
            $signature[] = $variantId ? [$id, $qty, (int) $source->weight, $variantId] : [$id, $qty, (int) $source->weight];
        }
        if ($weight > 2147483647) {
            throw ValidationException::withMessages(['shipping' => 'The cart exceeds the supported shipping weight.']);
        }

        return ['weight' => $weight, 'signature' => hash('sha256', json_encode($signature, JSON_THROW_ON_ERROR))];
    }

    public function selectedQuote(Collection $items, bool $lock = false): array
    {
        $quote = session('cart_shipping_quote');
        if (
            ! is_array($quote) || ! isset($quote['expires'], $quote['signature'], $quote['location'], $quote['rate'], $quote['origin'])
            || $quote['expires'] < now()->timestamp
            || $quote['origin'] !== (string) config('services.rajaongkir.origin')
            || $quote['signature'] !== $this->cartSignature($items, $lock)['signature']
        ) {
            throw ValidationException::withMessages(['shipping' => 'Please calculate and select shipping again in your cart.']);
        }

        return $quote;
    }
}
