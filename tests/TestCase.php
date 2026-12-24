<?php

namespace Tests;

use App\Facades\Cart;
use App\Services\ShippingService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Mengabaikan baris baru dari formatter Blade saat mencari teks
        TestResponse::macro('assertSeeSquished', function (string $value) {
            Assert::assertStringContainsString($value, Str::squish($this->getContent()));

            return $this;
        });
    }

    protected function selectTestShipping(): void
    {
        config(['services.rajaongkir.origin' => '1']);
        $cart = app(ShippingService::class)->cartSignature(Cart::instance('cart')->content());
        session(['cart_shipping_quote' => [
            'location' => [
                'id' => 2,
                'label' => 'Village, District, City, Province 12345',
                'province_name' => 'Province',
                'city_name' => 'City',
                'district_name' => 'District',
                'subdistrict_name' => 'Village',
                'zip_code' => '12345',
            ],
            'rate' => ['code' => 'jne', 'service' => 'REG', 'cost' => 0, 'etd' => '2-3 days'],
            'signature' => $cart['signature'],
            'origin' => '1',
            'expires' => now()->addMinutes(30)->timestamp,
        ]]);
    }
}
