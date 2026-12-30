import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import React from 'react';
import * as jsx from 'react/jsx-runtime';
import { renderToStaticMarkup } from 'react-dom/server';

// The built card (npm run build) on a stand-in panel: its buttons, links and question are recorded, its words translated.
const words = JSON.parse(readFileSync(new URL('../../resources/lang/id.json', import.meta.url), 'utf8'));
const buttons = {};
const posted = [];
const asked = [];
let indonesian = false;
globalThis.Sunrice = {
    version: 3,
    t: (text, replace = {}) => Object.entries(replace).reduce((said, [name, value]) => said.replace(`:${name}`, value), indonesian ? words[text] ?? text : text),
    modules: {
        react: React,
        'react/jsx-runtime': jsx,
        '@inertiajs/react': { router: { post: (url) => posted.push(url) } },
        '@imajiner/admin-sdk/ui': {
            Badge: ({ children }) => React.createElement('b', null, children),
            Button: ({ asChild, onClick, children }) => {
                if (asChild) return children;
                buttons[children] = onClick;

                return React.createElement('button', null, children);
            },
            useConfirm: () => [(question, run, options) => asked.push({ question, run, options }), null],
        },
    },
};
let Card;
globalThis.window = { SunriceCommerceQueue: [], confirm: () => assert.fail('the browser\'s own question') };
window.SunriceCommerceQueue.push = (call) => call({ registerOrderPanel: (name, component) => { Card = component; } });
await import('../../resources/dist/admin.js');

const booking = { order_id: 'bs_1', status_label: 'Booked', status_tone: 'secondary', courier: 'JNE REG', waybill: null, link: 'https://track.example/1', driver: null, price: 'Rp18.000' };
const data = { service: 'JNE Reguler', testing: true, problem: null, booking, can_book: false, can_cancel: true, urls: { book: '/book', cancel: '/cancel', refresh: '/refresh', label: '/label' } };
const render = (props) => renderToStaticMarkup(React.createElement(Card, { order: { number: 'ORD-1' }, data: Array.isArray(props) ? props : { ...data, ...props } }));

test('a refusal is announced, with the reason', () => {
    const html = render({ problem: { message: 'What to do now.', reason: 'Courier is not available for this route.' } });
    assert.match(html, /role="alert"[^>]*><p>What to do now\.<\/p><p>.*<span lang="en">Courier is not available for this route\.<\/span>/);
    assert.doesNotMatch(render({}), /role="alert"/);
});

test('cancelling asks with the panel\'s question, naming the courier and the order, and only then cancels', () => {
    render({});
    buttons['Cancel booking']();
    assert.equal(asked[0].question, 'Cancel the JNE REG booking for ORD-1? You can book again afterwards.');
    assert.deepEqual(asked[0].options, { label: 'Cancel booking', destructive: true });
    assert.deepEqual(posted, []);
    asked[0].run();
    assert.deepEqual(posted, ['/cancel']);
});

test('links that open a new tab show it', () => {
    assert.equal(render({}).match(/<a [^>]*target="_blank"[^>]*><svg/g).length, 2);
});

test('it speaks the panel\'s language', () => {
    indonesian = true;
    const html = render({}) + render({ booking: null, can_book: true });
    indonesian = false;
    for (const english of ['Testing mode', 'Not issued yet', 'Booking ID', 'Live tracking', 'Print label', 'Refresh', 'Cancel booking', 'Not booked yet', 'Book pickup']) assert.doesNotMatch(html, new RegExp(english));
});

test('an order that isn\'t shipped with Biteship says nothing', () => {
    assert.equal(render([]), '<span></span>');
});
