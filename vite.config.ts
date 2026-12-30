import { defineConfig } from 'vite';
import { sunrice } from '@imajiner/admin-sdk/vite';

// The admin bundle (resources/dist): the order page's Biteship card, using the panel's React, Inertia and UI.
export default defineConfig({
    plugins: [sunrice({ entry: 'resources/js/admin.tsx', outDir: 'resources/dist' })],
});
