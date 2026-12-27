import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
  cartonsFor, emptyLitres, fillerBags, lineTotal, nextStep, parseSide, priceAt, slack, standingIn, tapeRolls,
} from '../../modules/cartonfinder/assets/js/packing.js';

const cartons = [[40, 30, 20], [20, 15, 6], [30, 20, 15], [35, 25, 6]].map((inside) => ({ inside }));
const ladder = [{ from: 1, price: 2.39 }, { from: 25, price: 1.89 }, { from: 100, price: 1.49 }];

test('the tightest carton comes first', () => {
  assert.deepEqual(cartonsFor([27, 17, 12], cartons).map(({ inside }) => inside), [[30, 20, 15], [40, 30, 20]]);
});

test('an item may be turned to fit', () => {
  assert.deepEqual(cartonsFor([5, 33, 23], cartons)[0].inside, [35, 25, 6]);
  assert.deepEqual(standingIn([5, 33, 23], [35, 25, 6]), [33, 23, 5]);
});

test('a carton without a centimetre to spare is left out', () => {
  assert.deepEqual(cartonsFor([29, 19, 14], cartons)[0].inside, [30, 20, 15]);
  assert.deepEqual(cartonsFor([29.5, 19, 14], cartons)[0].inside, [40, 30, 20]);
  assert.deepEqual(cartonsFor([80, 10, 10], cartons), []);
});

test('of the ways it fits, the item takes the lowest', () => {
  assert.deepEqual(standingIn([10, 12, 14], [30, 20, 15]), [14, 12, 10]);
});

test('slack has no float noise', () => {
  assert.deepEqual(slack([27.3, 17, 12], [30, 20, 15]), [2.7, 3, 3]);
});

test('tape: 88 cm for a 30 cm carton, so 75 of them take one roll of 66 m', () => {
  assert.equal(tapeRolls(75, [30, 20, 15], 66), 1);
  assert.equal(tapeRolls(76, [30, 20, 15], 66), 2);
});

test('filling: whole bags for the empty space', () => {
  assert.equal(emptyLitres([27, 17, 12], [30, 20, 15]).toFixed(3), '3.492');
  assert.equal(fillerBags(28, [27, 17, 12], [30, 20, 15], 100), 1);
  assert.equal(fillerBags(29, [27, 17, 12], [30, 20, 15], 100), 2);
});

test('the price changes exactly at the step', () => {
  assert.deepEqual([24, 25, 99, 100, 500].map((count) => priceAt(ladder, count)), [2.39, 1.89, 1.89, 1.49, 1.49]);
  assert.equal(nextStep(ladder, 24).from, 25);
  assert.equal(nextStep(ladder, 100), undefined);
  assert.equal(lineTotal(ladder, 25), 47.25);
  assert.equal(lineTotal(ladder, 0), 0);
});

test('lengths are read with a comma, a dot and spaces, and nothing else', () => {
  assert.deepEqual(['12', ' 12,5 ', '12.5'].map(parseSide), [12, 12.5, 12.5]);
  ['', '0', '-3', 'dwa', '1,2,3', 'Infinity'].forEach((text) => assert.ok(Number.isNaN(parseSide(text)), text));
});
