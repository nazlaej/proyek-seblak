import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const view = readFileSync(new URL('../resources/views/dapur.blade.php', import.meta.url), 'utf8');
const start = view.indexOf('function parseQueueTimestamp');
const end = view.indexOf('function compareArrivalOrder', start);
assert.notEqual(start, -1);
assert.notEqual(end, -1);

const context = vm.createContext({
    document: {querySelectorAll: () => []},
});
vm.runInContext(view.slice(start, end), context);

test('duration uses minutes, hours, and days without negative or unbounded values', () => {
    const startAt = Date.UTC(2026, 10, 22, 0, 0);

    assert.equal(context.formatQueueDuration(startAt, startAt + 15 * 60_000), '15 menit');
    assert.equal(context.formatQueueDuration(startAt, startAt + 61 * 60_000), '1 jam 1 menit');
    assert.equal(context.formatQueueDuration(startAt, startAt + 26 * 60 * 60_000), '1 hari 2 jam');
    assert.equal(context.formatQueueDuration(startAt, startAt - 60_000), '0 menit');
    assert.equal(context.formatQueueDuration(startAt, startAt + 366 * 24 * 60 * 60_000), 'lebih dari 365 hari');
});

test('each active status starts from its own persisted timestamp', () => {
    const now = Date.UTC(2026, 10, 22, 12, 0);
    const createdAt = '2026-11-22T09:00:00.000000Z';
    const changedAt = '2026-11-22T11:30:00.000000Z';

    assert.equal(context.queueStatusStartedAt({status: 'menunggu', created_at: createdAt, updated_at: changedAt}, now), Date.UTC(2026, 10, 22, 9, 0));
    for (const status of ['diterima', 'dimasak', 'siap']) {
        assert.equal(context.queueStatusStartedAt({status, created_at: createdAt, updated_at: changedAt}, now), Date.UTC(2026, 10, 22, 11, 30));
    }
    assert.equal(context.queueStatusStartedAt({status: 'dimasak', created_at: createdAt}, now), null);
    assert.equal(context.queueStatusStartedAt({status: 'menunggu', created_at: '2026-11-22 12:30:00'}, now), now);
});

test('SLA colors remain neutral until configured and distinguish normal, near, and overdue', () => {
    const startedAt = Date.UTC(2026, 10, 22, 0, 0);

    assert.equal(context.queueTimerTone(startedAt, null, startedAt + 90 * 60_000), 'neutral');
    assert.equal(context.queueTimerTone(startedAt, 60, startedAt + 30 * 60_000), 'normal');
    assert.equal(context.queueTimerTone(startedAt, 60, startedAt + 45 * 60_000), 'warning');
    assert.equal(context.queueTimerTone(startedAt, 60, startedAt + 60 * 60_000), 'overdue');
});

test('waiting SLA is green through 10 minutes, yellow through 15, then overdue', () => {
    const startedAt = Date.UTC(2026, 10, 22, 0, 0);

    assert.equal(context.queueTimerTone(startedAt, 15, startedAt + 10 * 60_000, 'menunggu'), 'normal');
    assert.equal(context.queueTimerTone(startedAt, 15, startedAt + 10 * 60_000 + 1, 'menunggu'), 'warning');
    assert.equal(context.queueTimerTone(startedAt, 15, startedAt + 15 * 60_000, 'menunggu'), 'warning');
    assert.equal(context.queueTimerTone(startedAt, 15, startedAt + 15 * 60_000 + 1, 'menunggu'), 'overdue');
    assert.match(view, /tone === 'overdue' \? ' · Terlambat' : ''/);
});

test('spice levels use a five point scale and identify historical outliers without remapping them', () => {
    assert.equal(context.formatSpiceLevel(1), '1/5');
    assert.equal(context.formatSpiceLevel(3), '3/5');
    assert.equal(context.formatSpiceLevel(5), '5/5');
    assert.equal(context.formatSpiceLevel(6), '6 (nilai lama di luar skala 1–5)');
    assert.doesNotMatch(view, /\/10/);
});

test('timers update automatically and FIFO remains based on arrival timestamp then order id', () => {
    assert.match(view, /setInterval\(updateQueueTimers, 1000\)/);
    assert.match(view, /order\.status === 'menunggu'[\s\S]*?order\.created_at[\s\S]*?order\.updated_at/);
    assert.match(view, /return normalizedLeft - normalizedRight \|\| Number\(left\.order_id\) - Number\(right\.order_id\)/);
});

test('pending sync indicators clear when an order reaches a terminal history state', () => {
    assert.match(view, /await loadHistory\(null, false\);[\s\S]*?\.\.\.data\.orders, \.\.\.archivedOrders\.values\(\)/);
    assert.match(view, /const isTerminal = \['selesai', 'dibatalkan'\]\.includes\(order\.status\)/);
    assert.match(view, /currentProgress >= progress\[pending\.status\] \|\| isTerminal/);
});
