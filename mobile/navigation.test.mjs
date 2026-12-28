import assert from 'node:assert/strict';
import test from 'node:test';
import { START_URL, staysInApp } from './navigation.js';

test('pages of the gym site stay in the app', () => {
    assert.ok(staysInApp(START_URL));
    assert.ok(staysInApp('https://juliusgym.ro/member/dashboard'));
    assert.ok(staysInApp('https://beta.juliusgym.ro/member/login'));
    assert.ok(staysInApp('https://WWW.juliusgym.ro:443/member?tab=1'));
});

test('other links are handed to the phone', () => {
    for (const url of [
        'tel:+40700000000',
        'mailto:contact@example.com',
        'https://wa.me/40700000000',
        'http://www.juliusgym.ro/member/login',
        'https://www.juliusgym.ro.example.com/',
        'https://www.juliusgym.ro@example.com/',
        'https://example.com/?next=https://www.juliusgym.ro',
    ]) {
        assert.equal(staysInApp(url), false, url);
    }
});
