<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Sunrice\Commerce\Orders\Actions\MarkOrderPaid;
use Sunrice\Commerce\Orders\Actor;
use Sunrice\Commerce\Settings\StoreSettings;

/*
 * Instant and same-day couriers need both map pins: the store's (Settings → General → Map pin, or
 * BITESHIP_ORIGIN_LATITUDE/LONGITUDE) and the customer's (Commerce's address pin). Without both, only the
 * regular couriers are offered, silently.
 */

/** Biteship's answer with a regular service, a regular courier's same-day service and an instant courier. @return array<string, mixed> */
function pinnedRates(): array
{
    return ['success' => true, 'pricing' => [
        ['courier_name' => 'JNE', 'courier_code' => 'jne', 'courier_service_name' => 'Reguler', 'courier_service_code' => 'reg', 'service_type' => 'standard', 'shipment_duration_range' => '2 - 3', 'shipment_duration_unit' => 'days', 'price' => 12000],
        ['courier_name' => 'SiCepat', 'courier_code' => 'sicepat', 'courier_service_name' => 'Same Day', 'courier_service_code' => 'sds', 'service_type' => 'same_day', 'shipment_duration_range' => '6 - 8', 'shipment_duration_unit' => 'hours', 'price' => 25000],
        ['courier_name' => 'Grab', 'courier_code' => 'grab', 'courier_service_name' => 'Instant', 'courier_service_code' => 'instant', 'service_type' => 'instant', 'shipment_duration_range' => '1 - 3', 'shipment_duration_unit' => 'hours', 'price' => 41000],
    ]];
}

function storePin(?string $coordinates): void
{
    $settings = app(StoreSettings::class);
    $settings->saveSection('general', ['address' => [...(array) $settings->get('general.address'), 'coordinates' => $coordinates]]);
    app()->forgetScopedInstances();
}

beforeEach(function () {
    $this->method = biteshipStore();
    $this->pin = ['shipping_address' => ['latitude' => '-6.8712345', 'longitude' => '107.5812345', 'pin_source' => 'gps']];
});

it('offers instant and same-day couriers when the store and the customer both have a pin', function () {
    storePin('-6.8925, 107.6131');
    Http::fake(['api.biteship.com/v1/rates/couriers' => Http::response(pinnedRates())]);

    $rates = quotedRates(cartWithMugs(1), checkoutInput($this->method, overrides: $this->pin));

    expect(array_column($rates, 'id'))->toBe([
        "biteship:{$this->method->id}:jne.reg", "biteship:{$this->method->id}:sicepat.sds", "biteship:{$this->method->id}:grab.instant",
    ]);
    Http::assertSent(fn (Request $r) => $r['couriers'] === 'jne,sicepat,grab'
        && $r['origin_latitude'] === -6.8925 && $r['origin_longitude'] === 107.6131
        && $r['destination_latitude'] === -6.8712345 && $r['destination_longitude'] === 107.5812345);
});

it('silently offers only regular couriers when either pin is missing', function (bool $store, bool $customer) {
    storePin($store ? '-6.8925, 107.6131' : null);
    Http::fake(['api.biteship.com/v1/rates/couriers' => Http::response(pinnedRates())]);

    $rates = quotedRates(cartWithMugs(1), checkoutInput($this->method, overrides: $customer ? $this->pin : []));

    expect(array_column($rates, 'id'))->toBe(["biteship:{$this->method->id}:jne.reg"]);
    Http::assertSent(fn (Request $r) => $r['couriers'] === 'jne,sicepat');
})->with([
    'no store pin' => [false, true],
    'no customer pin' => [true, false],
    'neither' => [false, false],
]);

it('takes the configured origin point over the store pin, and ignores a point off the map', function () {
    storePin('-6.8925, 107.6131');
    config(['commerce-biteship.origin.latitude' => '-6.9', 'commerce-biteship.origin.longitude' => '107.6']);
    Http::fake(['api.biteship.com/v1/rates/couriers' => Http::response(pinnedRates())]);
    quotedRates(cartWithMugs(1), checkoutInput($this->method, overrides: $this->pin));
    Http::assertSent(fn (Request $r) => $r['origin_latitude'] === -6.9 && $r['origin_longitude'] === 107.6);

    config(['commerce-biteship.origin.latitude' => '0', 'commerce-biteship.origin.longitude' => '0']);
    Http::fake(['api.biteship.com/v1/rates/couriers' => Http::response(pinnedRates())]);
    quotedRates(cartWithMugs(2), checkoutInput($this->method, overrides: $this->pin));
    Http::assertSent(fn (Request $r) => $r['origin_latitude'] === -6.8925);
});

it('books an instant courier with both points from the order', function () {
    storePin('-6.8925, 107.6131');
    Http::fake(['api.biteship.com/v1/rates/couriers' => Http::response(pinnedRates())]);
    $order = placeOrder(cartWithMugs(1), checkoutInput($this->method, 'grab.instant', $this->pin));
    expect($order->shipping_address['latitude'])->toBe('-6.8712345');
    Http::fake(['api.biteship.com/v1/orders' => Http::response(biteshipOrder())]);

    app(MarkOrderPaid::class)->handle($order, Actor::system());

    Http::assertSent(fn (Request $r) => $r->url() === 'https://api.biteship.com/v1/orders'
        && $r['courier_company'] === 'grab' && $r['courier_type'] === 'instant'
        && $r['origin_coordinate'] === ['latitude' => -6.8925, 'longitude' => 107.6131]
        && $r['destination_coordinate'] === ['latitude' => -6.8712345, 'longitude' => 107.5812345]);
});
