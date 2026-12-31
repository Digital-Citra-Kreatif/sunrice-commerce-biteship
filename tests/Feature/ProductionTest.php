<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Sunrice\Admin\Panel;
use Sunrice\Cms\Actions\Entries\CreateEntry;
use Sunrice\Cms\Actions\Entries\PublishEntry;
use Sunrice\Cms\Models\Collection;
use Sunrice\Commerce\Cart\CartView;
use Sunrice\Commerce\Cart\Models\Cart;
use Sunrice\Commerce\Catalog\Models\Product;
use Sunrice\Commerce\Checkout\CheckoutData;
use Sunrice\Commerce\Features\Actions\ToggleFeature;
use Sunrice\Commerce\Orders\Actions\MarkOrderPaid;
use Sunrice\Commerce\Orders\Actor;
use Sunrice\CommerceBiteship\BiteshipHealthCheck;
use Sunrice\CommerceBiteship\BiteshipPlugin;
use Sunrice\CommerceBiteship\BiteshipShipping;
use Sunrice\CommerceBiteship\Client;

/*
 * Biteship against Http::fake with the payloads Biteship documents
 * (biteship.com/id/docs: rates, orders, webhooks): rates cached per cart
 * and destination, bundles weighed by their components, insurance,
 * retries, the documented webhook bodies (never trusted, the booking is
 * fetched), the panel without app changes and the health check.
 */

beforeEach(function () {
    $this->method = biteshipStore();
});

function biteshipQuote(Cart $cart, array $input): array
{
    app()->forgetScopedInstances();

    return CartView::for($cart->fresh(), CheckoutData::fromCart($cart->fresh())->merge($input)->context())->state->shipping['rates'] ?? [];
}

/** Biteship's documented webhook body for an event. @return array<string, mixed> */
function biteshipWebhook(string $event, array $overrides = []): array
{
    return [...match ($event) {
        'order.status' => ['event' => 'order.status', 'courier_tracking_id' => 'bs_track_1', 'courier_waybill_id' => 'JNE0001', 'courier_company' => 'jne',
            'courier_type' => 'reg', 'courier_driver_name' => 'Budi', 'courier_driver_phone' => '08123456789', 'courier_driver_photo_url' => '',
            'courier_driver_plate_number' => 'D 1234 AB', 'courier_link' => 'https://track.example/JNE0001', 'order_id' => 'bs_order_1', 'order_price' => 12500, 'status' => 'picked'],
        'order.price' => ['event' => 'order.price', 'courier_tracking_id' => 'bs_track_1', 'courier_waybill_id' => 'JNE0001', 'order_id' => 'bs_order_1',
            'price' => 15000, 'cash_on_delivery_fee' => 0, 'proof_of_delivery_fee' => 0, 'shippment_fee' => 15000, 'status' => 'picked'],
        'order.waybill_id' => ['event' => 'order.waybill_id', 'courier_tracking_id' => 'bs_track_1', 'courier_waybill_id' => 'JNE0001', 'order_id' => 'bs_order_1', 'status' => 'allocated'],
    }, ...$overrides];
}

it('adds its order panel to the admin without changes to the app\'s panel provider', function () {
    expect(app(Panel::class)->hasPlugin(BiteshipPlugin::ID))->toBeTrue()
        ->and(route('sunrice.admin.commerce-biteship.book', ['order' => 1]))->toEndWith('/admin/commerce/orders/1/biteship/book');
});

it('quotes a cart and destination once, and again for another destination or cart', function () {
    Http::fake(['api.biteship.com/v1/rates/couriers' => Http::response(biteshipRates())]);
    $cart = cartWithMugs(2);

    biteshipQuote($cart, checkoutInput($this->method));
    biteshipQuote($cart, checkoutInput($this->method));   // the checkout page drawn again
    expect(Http::recorded())->toHaveCount(1);

    biteshipQuote($cart, checkoutInput($this->method, overrides: ['shipping_address' => ['village_code' => null, 'postal_code' => '40553']]));
    $cart->items()->update(['quantity' => 3]);
    biteshipQuote($cart, checkoutInput($this->method));
    expect(Http::recorded())->toHaveCount(3);
});

it('weighs a bundle by its components', function () {
    Http::fake(['api.biteship.com/v1/rates/couriers' => Http::response(biteshipRates())]);
    app(ToggleFeature::class)->handle('bundles', true);
    $products = Collection::query()->where('handle', 'products')->firstOrFail();
    $saucer = app(CreateEntry::class)->handle($products, ['title' => 'Saucer', 'slug' => 'saucer', 'data' => ['product' => ['variants' => [
        ['id' => 'saucer', 'sku' => 'SAUCER', 'price' => 20000, 'weight' => 200, 'track_stock' => false],
    ]]]]);
    app(PublishEntry::class)->handle($saucer->fresh());
    $saucerVariant = Product::query()->where('entry_id', $saucer->entry_id)->firstOrFail()->variants->sole();
    $set = app(CreateEntry::class)->handle($products, ['title' => 'Tea set', 'slug' => 'tea-set', 'data' => ['product' => ['type' => 'bundle',
        'variants' => [['id' => 'set', 'sku' => 'TEASET', 'price' => 0]],
        'bundle' => ['pricing' => 'percent_off', 'value' => 1000, 'items' => [
            ['variant_id' => mug()->id, 'quantity' => 2], ['variant_id' => $saucerVariant->id, 'quantity' => 2],
        ]]]]]);
    app(PublishEntry::class)->handle($set->fresh());
    app()->forgetScopedInstances();
    $setVariant = Product::query()->where('entry_id', $set->entry_id)->firstOrFail()->variants->sole();
    $cart = cartWithMugs(1);
    $cart->items()->create(['variant_id' => $setVariant->id, 'quantity' => 1]);

    expect(biteshipQuote($cart, checkoutInput($this->method)))->not->toBe([]);
    // The mug (500 g) and the set: 2 mugs + 2 saucers = 1.400 g.
    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'rates') && array_column($r['items'], 'weight') === [500, 1400]);
});

it('asks for insured rates and books the parcel insured when the method says so', function () {
    $this->method->update(['settings' => [...$this->method->settings, 'insurance' => true]]);
    Http::fake(['api.biteship.com/v1/rates/couriers' => Http::response(biteshipRates()), 'api.biteship.com/v1/orders' => Http::response(biteshipOrder())]);

    $order = placeOrder(cartWithMugs(2), checkoutInput($this->method->fresh()));
    app(MarkOrderPaid::class)->handle($order, Actor::system());

    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'rates') && $r['courier_insurance'] === 100000);
    Http::assertSent(fn (Request $r) => $r->url() === 'https://api.biteship.com/v1/orders' && $r['courier_insurance'] === 100000);
});

it('retries rates Biteship fails with a server error, and shows them', function () {
    Http::fake(['api.biteship.com/v1/rates/couriers' => Http::sequence()->push(['success' => false, 'error' => 'Server error'], 502)->push(biteshipRates())]);

    expect(biteshipQuote(cartWithMugs(2), checkoutInput($this->method)))->toHaveCount(2);
    Http::assertSentCount(2);
});

it('takes the documented webhooks as a hint only: the booking is fetched, the body never trusted', function () {
    Http::fake(['api.biteship.com/v1/rates/couriers' => Http::response(biteshipRates()), 'api.biteship.com/v1/orders' => Http::response(biteshipOrder('confirmed', null))]);
    $order = placeOrder(cartWithMugs(2), checkoutInput($this->method));
    app(MarkOrderPaid::class)->handle($order, Actor::system());
    $shipment = $order->shipments()->sole();
    Http::fakeSequence('api.biteship.com/v1/orders/bs_order_1')
        ->push(biteshipOrder('allocated', 'JNE0001'))
        ->push(biteshipOrder('picked', 'JNE0001', ['courier' => ['driver_name' => 'Budi']]))
        ->push(biteshipOrder('picked', 'JNE0001', ['price' => 15000]));

    $this->postJson('/biteship/webhook', biteshipWebhook('order.waybill_id'))->assertOk();
    expect($shipment->fresh()->tracking_number)->toBe('JNE0001');

    // The body says the price is 1.000; the API says 12.500 until it really changes.
    $this->postJson('/biteship/webhook', biteshipWebhook('order.status', ['order_price' => 1000]))->assertOk();
    expect($shipment->fresh())->status->toBe('in_transit')->cost->toBe(12500);

    $this->postJson('/biteship/webhook', biteshipWebhook('order.price'))->assertOk();
    expect($shipment->fresh()->cost)->toBe(15000)
        ->and($order->events()->pluck('message')->implode("\n"))->toContain('15.000');
});

it('refuses webhooks without the token once one is set, and answers Biteship\'s install ping', function () {
    config(['commerce-biteship.webhook_token' => 'Tok3n-random']);
    Http::fake();

    $this->postJson('/biteship/webhook', biteshipWebhook('order.status'))->assertForbidden();
    $this->postJson('/biteship/webhook?token=wrong', biteshipWebhook('order.status'))->assertForbidden();
    $this->postJson('/biteship/webhook?token=Tok3n-random', [])->assertOk();
    Http::assertNothingSent();
});

it('never puts the API key in an error', function () {
    config(['commerce-biteship.api_key' => 'biteship_live.secret-key', 'commerce-biteship.retries' => 0]);
    Http::fake(['api.biteship.com/*' => Http::failedConnection()]);

    try {
        app(Client::class)->order('bs_order_1');
        $this->fail('No exception');
    } catch (Throwable $e) {
        expect($e->getMessage())->toContain('could not be reached')->not->toContain('secret-key');
    }
});

it('says "Not configured" until the key is set, and errors once a Biteship method is active without it', function () {
    config(['commerce-biteship.api_key' => null]);
    $this->method->update(['active' => false]);
    expect(app(BiteshipHealthCheck::class)->run())->toMatchObject(['status' => 'ok', 'message' => 'Not configured.']);

    $this->method->update(['active' => true]);
    expect(app(BiteshipHealthCheck::class)->run()->status)->toBe('error')
        ->and(biteshipQuote(cartWithMugs(1), checkoutInput($this->method)))->toBe([]);
});

it('says on the method form whether Biteship is connected, without server variables or the token', function () {
    config(['commerce-biteship.api_key' => null, 'commerce-biteship.webhook_token' => 'Tok3n-secret', 'sunrice-admin.locale' => 'id']);
    actingAsUserWith(['commerce.settings.shipping']);

    $page = json_encode($this->get("/admin/commerce/settings/shipping/zones/{$this->method->zone_id}/methods/create?type=biteship")->assertOk()->viewData('page'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    expect($page)->toContain('Minta developer Anda memasang kunci Biteship.')->not->toContain('BITESHIP_')->not->toContain('Tok3n-secret');
});

it('describes itself in Features in the panel\'s language', function () {
    config(['sunrice-admin.locale' => 'id']);
    actingAsUserWith(['commerce.settings.features']);

    $groups = $this->get('/admin/commerce/settings/features')->assertOk()->viewData('page')['props']['groups'];

    expect(collect($groups)->pluck('features')->flatten(1)->firstWhere('key', 'biteship')['description'])
        ->toBe('Tarif langsung dari kurir Indonesia, pemesanan kurir, pelacakan, dan label pengiriman.');
});

it('shows and keeps the default of every setting left empty', function () {
    actingAsUserWith(['commerce.settings.shipping']);
    $settings = fn (string $url): array => $this->get("/admin/commerce/settings/shipping/{$url}")->assertOk()->viewData('page')['props']['form']['values']['settings'];

    expect($settings("zones/{$this->method->zone_id}/methods/create?type=biteship"))->toMatchArray(Arr::except(BiteshipShipping::DEFAULTS, 'couriers'));

    $this->method->update(['settings' => ['couriers' => [], 'booking' => null, 'category' => 'fashion', 'max_weight' => 5]]);
    expect($settings("methods/{$this->method->id}/edit"))->toMatchArray([...BiteshipShipping::DEFAULTS, 'category' => 'fashion'])
        ->and($this->method->fresh())->isDirty()->toBeFalse()->setting('max_weight')->toBe(5);
});
