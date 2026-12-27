/** Sizes are [length, width, height] in centimetres. Nothing here touches the page. */

export const CLEARANCE_CM = 1;
const TAPE_OVERLAP_CM = 7;
const STRIPS_PER_CARTON = 2;
const CM_PER_METRE = 100;
const CM3_PER_LITRE = 1000;

const ascending = (sides) => [...sides].sort((a, b) => a - b);
export const litres = ([length, width, height]) => (length * width * height) / CM3_PER_LITRE;

export const CM_PER_UNIT = { cm: 1, in: 2.54 };

/** "12,5" and "12.5" both mean twelve and a half. NaN for anything that is not a length. */
export const parseSide = (text) => {
  const side = Number(String(text).trim().replace(',', '.'));
  return Number.isFinite(side) && side > 0 ? side : Number.NaN;
};

/** Cartons that take the item turned any way round, with a little room for filling, the tightest first. */
export const cartonsFor = (item, cartons) => {
  const needed = ascending(item).map((side) => side + CLEARANCE_CM);
  return cartons
    .filter(({ inside }) => ascending(inside).every((side, rank) => side >= needed[rank]))
    .sort((a, b) => litres(a.inside) - litres(b.inside));
};

/** The way the item stands in the carton: the lowest one is the most stable, then the longer side goes along. */
export const standingIn = ([a, b, c], [length, width, height]) => [
  [a, b, c], [b, a, c], [a, c, b], [c, a, b], [b, c, a], [c, b, a],
].filter((turned) => turned[0] <= length && turned[1] <= width && turned[2] <= height)
  .sort((one, other) => one[2] - other[2] || other[0] - one[0])[0];

export const slack = (item, inside) => {
  const standing = standingIn(item, inside);
  return inside.map((side, axis) => Math.round((side - standing[axis]) * 10) / 10);
};

/** One strip under the bottom and one over the top, each reaching down both ends. */
export const tapeRolls = (count, inside, metresPerRoll) => {
  const perCarton = (STRIPS_PER_CARTON * (inside[0] + 2 * TAPE_OVERLAP_CM)) / CM_PER_METRE;
  return Math.ceil((count * perCarton) / metresPerRoll);
};

export const emptyLitres = (item, inside) => litres(inside) - litres(item);

export const fillerBags = (count, item, inside, litresPerBag) => Math.ceil((count * emptyLitres(item, inside)) / litresPerBag);

/** The price of one piece at this quantity. A ladder starts at one piece and goes up. */
export const priceAt = (ladder, count) => ladder.filter(({ from }) => from <= count).at(-1).price;

export const nextStep = (ladder, count) => ladder.find(({ from }) => from > count);

export const lineTotal = (ladder, count) => (count > 0 ? Math.round(priceAt(ladder, count) * count * 100) / 100 : 0);
