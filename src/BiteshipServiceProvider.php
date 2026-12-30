<?php

declare(strict_types=1);

namespace Sunrice\CommerceBiteship;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Sunrice\Admin\Panel;
use Sunrice\Commerce\CommercePlugin;
use Sunrice\Commerce\Facades\Commerce;
use Sunrice\Commerce\Features\Feature;
use Sunrice\Commerce\Orders\Events\OrderPaid;
use Sunrice\Commerce\Orders\Events\OrderPlaced;
use Sunrice\Commerce\Orders\Models\Order;
use Sunrice\Commerce\Shipping\Models\ShippingMethod;
use Sunrice\Commerce\Support\MoneyFormatter;
use Sunrice\CommerceBiteship\Http\AdminController;
use Sunrice\CommerceBiteship\Listeners\BookWhenReady;

class BiteshipServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package->name('commerce-biteship')
            ->hasConfigFile()
            ->hasViews()
            ->hasTranslations();
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(Client::class);
        // The panel gets the booking panel without editing the app's panel provider (one that adds it itself is left alone).
        $this->app->extend(Panel::class, function (Panel $panel): Panel {
            if (config('commerce-biteship.register_plugin', true) && $panel->hasPlugin(CommercePlugin::ID) && ! $panel->hasPlugin(BiteshipPlugin::ID)) {
                $panel->plugin(BiteshipPlugin::make());
            }

            return $panel;
        });
    }

    public function packageBooted(): void
    {
        // Admin labels and the status line in the panel's language (Indonesian ships).
        $this->loadJsonTranslationsFrom(__DIR__.'/../resources/lang');
        Commerce::registerFeature(new Feature('biteship', 'shipping', 'Biteship', 'Live rates from Indonesian couriers, pickup booking, tracking and shipping labels.', ['shipping']));
        Commerce::registerShippingMethodType(BiteshipShipping::class);
        // A setting left empty reads as its default, so the method's form shows what checkout and bookings do.
        ShippingMethod::retrieved(BiteshipShipping::fillDefaults(...));
        Commerce::registerHealthCheck(BiteshipHealthCheck::class);
        Commerce::registerOrderPanel('biteship', 'Biteship', fn (Order $order): array => $this->panel($order), 'commerce.shipments.manage', 40);
        foreach (['tiki' => 'TIKI', 'sap' => 'SAP Express', 'jdl' => 'JDL Express', 'lalamove' => 'Lalamove', 'borzo' => 'Borzo', 'paxel' => 'Paxel'] as $key => $name) {
            Commerce::registerCourier($key, $name);
        }

        Commerce::onTick('biteship', fn (): int => commerce_feature('biteship') && app(Client::class)->configured() ? app(Bookings::class)->refreshPending(app(Client::class)) : 0);

        Event::listen(OrderPaid::class, BookWhenReady::class);
        Event::listen(OrderPlaced::class, BookWhenReady::class);

        // The admin script (BiteshipPlugin's bundle); sunrice:assets publishes it too.
        $this->publishes([__DIR__.'/../resources/dist' => public_path('vendor/commerce-biteship')], ['commerce-biteship-assets', 'laravel-assets']);

        if (! $this->app->routesAreCached()) {
            Route::group([], __DIR__.'/../routes/webhooks.php');
        }
    }

    /** @return array<string, mixed> the order page's Biteship panel (empty: not shipped with Biteship) */
    protected function panel(Order $order): array
    {
        if (! commerce_feature('biteship') || ($order->shipping_method['method'] ?? null) !== BiteshipShipping::key()) {
            return [];
        }
        $shipment = app(Bookings::class)->shipmentFor($order);
        $booking = (array) ($shipment?->meta['biteship'] ?? []);
        $active = Bookings::active($shipment) && ! in_array($shipment?->status, ['delivered', 'returned'], true);
        $cancellable = Bookings::cancellable($shipment);
        $processing = in_array($order->status, ['processing', 'completed', 'on_hold'], true);
        $unshipped = $order->items()->whereNull('parent_id')->where('requires_shipping', true)->get()->contains(fn ($i) => $i->unfulfilled() > 0);
        $driver = array_filter([$booking['driver']['name'] ?? null, $booking['driver']['phone'] ?? null, $booking['driver']['plate'] ?? null]);
        $route = fn (string $name) => $shipment === null ? null : route("sunrice.admin.commerce-biteship.{$name}", ['order' => $order->id, 'shipment' => $shipment->id]);

        return [
            'service' => $order->shipping_method['label'] ?? null,
            'testing' => app(Client::class)->testing(),
            'problem' => session(AdminController::problemKey($order)),
            'booking' => $shipment === null ? null : [
                'order_id' => $booking['order_id'] ?? null,
                'status_label' => Bookings::statusLabel((string) ($booking['status'] ?? '')),
                'status_tone' => Bookings::statusTone((string) ($booking['status'] ?? '')),
                'courier' => trim(($shipment->courier_name ?? '').' '.strtoupper((string) ($booking['type'] ?? ''))),
                'waybill' => $shipment->tracking_number,
                'link' => $booking['link'] ?? $shipment->tracking_url,
                'driver' => $driver === [] ? null : implode(' · ', $driver),
                'price' => isset($booking['price']) ? app(MoneyFormatter::class)->format((int) $booking['price']) : null,
            ],
            'can_book' => $processing && ! $active && ($unshipped || $shipment?->status === 'cancelled'),
            'can_cancel' => $cancellable,
            'urls' => [
                'book' => route('sunrice.admin.commerce-biteship.book', ['order' => $order->id]),
                'cancel' => $route('cancel'),
                'refresh' => $route('refresh'),
                'label' => $shipment !== null && $shipment->status !== 'cancelled' ? $route('label') : null,
            ],
        ];
    }
}
