import '../css/admin.css';
import OrderCard from './OrderCard';

type Commerce = { registerOrderPanel(name: string, component: typeof OrderCard): void };

declare global {
    interface Window { SunriceCommerceQueue?: Array<(commerce: Commerce) => void> }
}

(window.SunriceCommerceQueue ??= []).push((commerce) => commerce.registerOrderPanel('biteship', OrderCard));
