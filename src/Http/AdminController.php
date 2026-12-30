<?php

declare(strict_types=1);

namespace Sunrice\CommerceBiteship\Http;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Sunrice\Commerce\Orders\Actor;
use Sunrice\Commerce\Orders\Models\Order;
use Sunrice\Commerce\Orders\Models\Shipment;
use Sunrice\CommerceBiteship\Actions\BookPickup;
use Sunrice\CommerceBiteship\Actions\CancelPickup;
use Sunrice\CommerceBiteship\BiteshipException;
use Sunrice\CommerceBiteship\Bookings;
use Sunrice\CommerceBiteship\Client;
use Sunrice\CommerceBiteship\Labels;
use Symfony\Component\HttpFoundation\Response;

/** The Biteship panel's buttons on the admin order page. */
class AdminController
{
    public function book(Request $request, Order $order, BookPickup $book): RedirectResponse
    {
        $this->guard();

        return $this->attempt($order, fn () => $book->handle($order, Actor::admin($request->user())), __('Pickup booked.'),
            __('The courier wasn\'t booked. Check the reason below and try again, or arrange a courier yourself and record it with Add shipment.'));
    }

    public function cancel(Request $request, Order $order, Shipment $shipment, CancelPickup $cancel): RedirectResponse
    {
        $this->guard($order, $shipment);

        return $this->attempt($order, fn () => $cancel->handle($shipment, Actor::admin($request->user())), __('Booking cancelled.'),
            __('The booking may still be active. Use Refresh to see its status, then try again or cancel it in Biteship\'s dashboard.'));
    }

    public function refresh(Order $order, Shipment $shipment, Client $client, Bookings $bookings): RedirectResponse
    {
        $this->guard($order, $shipment);

        return $this->attempt($order, fn () => $bookings->apply($shipment, $client->order((string) $shipment->meta['biteship']['order_id'])), __('Booking updated.'),
            __('The booking couldn\'t be updated. Try again, or look it up in Biteship\'s dashboard.'));
    }

    public function label(Order $order, Shipment $shipment, Labels $labels): Response
    {
        $this->guard($order, $shipment);
        $url = $labels->biteshipUrl($shipment);
        if ($url !== null) {
            return redirect()->away($url);
        }

        return response($labels->pdf($shipment), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="label-'.preg_replace('/[^A-Za-z0-9_-]/', '', (string) $order->number).'-'.$shipment->id.'.pdf"',
        ]);
    }

    protected function guard(?Order $order = null, ?Shipment $shipment = null): void
    {
        abort_unless(commerce_feature('biteship'), 404);
        Gate::authorize('commerce.shipments.manage');
        abort_if($shipment !== null && ($shipment->order_id !== $order?->id || ! isset($shipment->meta['biteship']['order_id'])), 404);
    }

    /** The session key of what an order's card says after a refusal. */
    public static function problemKey(Order $order): string
    {
        return "commerce-biteship-problem-{$order->id}";
    }

    /**
     * A refusal is flashed for the card, which says it once, with what to do next. As a
     * validation error the panel would show it in a toast as well.
     */
    protected function attempt(Order $order, callable $action, string $success, string $refused): RedirectResponse
    {
        try {
            $action();
        } catch (ValidationException $e) {
            return $this->problem($order, $e->validator->errors()->first());
        } catch (BiteshipException $e) {
            return match (true) {
                ! app(Client::class)->configured() => $this->problem($order, __('Biteship isn\'t connected. Ask your developer to add the Biteship key.')),
                $e->unreachable => $this->problem($order, __('Biteship isn\'t answering. Try again in a few minutes.')),
                default => $this->problem($order, $refused, $e->getMessage()),
            };
        }

        return back()->with('success', $success);
    }

    protected function problem(Order $order, string $message, ?string $reason = null): RedirectResponse
    {
        return back()->with(self::problemKey($order), ['message' => $message, 'reason' => $reason]);
    }
}
