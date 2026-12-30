import { useLayoutEffect, useRef, useState, type ReactNode } from 'react';
import { router } from '@inertiajs/react';
import { t } from '@imajiner/admin-sdk';
import { Badge, Button, useConfirm } from '@imajiner/admin-sdk/ui';

/** What BiteshipServiceProvider::panel() sends; an empty list for an order that isn't shipped with Biteship. */
interface CardData {
    service: string | null;
    testing: boolean;
    /** What was just refused: what to do now, and Biteship's own reason (in English). */
    problem: { message: string; reason: string | null } | null;
    booking: {
        order_id: string | null;
        status_label: string;
        status_tone: 'success' | 'warning' | 'secondary' | 'destructive';
        courier: string;
        waybill: string | null;
        link: string | null;
        driver: string | null;
        price: string | null;
    } | null;
    can_book: boolean;
    can_cancel: boolean;
    urls: { book: string; cancel: string | null; refresh: string | null; label: string | null };
}

export default function OrderCard({ order, data }: { order: { number: string }; data: CardData | [] }) {
    return Array.isArray(data) ? <NoCard /> : <Booking order={order.number} data={data} />;
}

/** Commerce draws a card around every order panel; this one takes it away when there is nothing to show. */
function NoCard() {
    const here = useRef<HTMLSpanElement>(null);
    useLayoutEffect(() => {
        const card = here.current?.closest<HTMLElement>('[data-card]');
        if (!card) return;
        card.hidden = true;

        return () => { card.hidden = false; };
    }, []);

    return <span ref={here} />;
}

function Booking({ order, data }: { order: string; data: CardData }) {
    const { booking, problem, urls } = data;
    const [busy, setBusy] = useState(false);
    const [confirm, confirmDialog] = useConfirm();
    const post = (url: string) => router.post(url, {}, { preserveScroll: true, onStart: () => setBusy(true), onFinish: () => setBusy(false) });
    const cancel = (url: string) => confirm(t('Cancel the :courier booking for :order? You can book again afterwards.', { courier: booking?.courier, order }), () => post(url),
        { label: t('Cancel booking'), destructive: true });

    return (
        <div className="biteship-card">
            {confirmDialog}
            {data.testing && <div><Badge variant="outline">{t('Testing mode: not a real pickup')}</Badge></div>}
            {/* Gone while a request runs, so the same refusal twice is announced twice. */}
            {problem && !busy && (
                <div role="alert" className="biteship-problem">
                    <p>{problem.message}</p>
                    {problem.reason && <p>{t('Reason from Biteship:')} <span lang="en">{problem.reason}</span></p>}
                </div>
            )}
            {booking ? (
                <dl className="biteship-facts">
                    <Fact label={t('Status')}><Badge variant={booking.status_tone}>{booking.status_label}</Badge></Fact>
                    <Fact label={t('Courier')}>{booking.courier || '—'}</Fact>
                    <Fact label={t('Tracking number')}>{booking.waybill || t('Not issued yet')}</Fact>
                    {booking.driver && <Fact label={t('Driver')}>{booking.driver}</Fact>}
                    <Fact label={t('Booking ID')}>{booking.order_id}</Fact>
                    {booking.price && <Fact label={t('Shipping cost')}>{booking.price}</Fact>}
                </dl>
            ) : <p>{data.service ? t('Not booked yet. The customer chose :service.', { service: data.service }) : t('Not booked yet.')}</p>}
            <div className="biteship-actions">
                {data.can_book && <Button size="sm" variant="outline" disabled={busy} onClick={() => post(urls.book)}>{booking ? t('Book again') : t('Book pickup')}</Button>}
                {booking?.link && <NewTab href={booking.link}>{t('Live tracking')}</NewTab>}
                {urls.label && <NewTab href={urls.label}>{t('Print label')}</NewTab>}
                {urls.refresh && <Button size="sm" variant="outline" disabled={busy} onClick={() => post(urls.refresh!)}>{t('Refresh')}</Button>}
                {data.can_cancel && urls.cancel && <Button size="sm" variant="outline" disabled={busy} onClick={() => cancel(urls.cancel!)}>{t('Cancel booking')}</Button>}
            </div>
        </div>
    );
}

function Fact({ label, children }: { label: string; children: ReactNode }) {
    return <div><dt>{label}</dt><dd>{children}</dd></div>;
}

/** A link that opens another tab, with the panel's icon for it (Lucide's ExternalLink). */
function NewTab({ href, children }: { href: string; children: ReactNode }) {
    return (
        <Button asChild size="sm" variant="outline">
            <a href={href} target="_blank" rel="noopener noreferrer">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                    <path d="M15 3h6v6M10 14 21 3M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
                </svg>
                {children}
            </a>
        </Button>
    );
}
