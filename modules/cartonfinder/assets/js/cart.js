/** Puts products into the cart one after another and lets the theme refresh its cart, as its own buttons do. */

const add = async ({ url, token }, { id, quantity }) => {
  const answer = await fetch(url, {
    method: 'POST',
    headers: { Accept: 'application/json' },
    body: new URLSearchParams({ token, id_product: id, qty: quantity, add: 1, action: 'update', ajax: 1 }),
  });
  if (!answer.ok) throw new Error(`HTTP ${answer.status}`);
  return answer.json();
};

/**
 * Returns what the shop had against single lines, for example too few pieces in stock. The first line is what the others
 * go with: when it is refused, nothing is added.
 */
export const addToCart = async (cart, lines) => {
  const refusals = [];
  let first;
  for (const line of lines) {
    // One request at a time: two at once would each start a cart of their own.
    const change = await add(cart, line);
    if (change.hasError) refusals.push(...Object.values(change.errors));
    else first ??= change;
    if (!first) return refusals;
  }
  window.prestashop.emit('updateCart', {
    reason: { idProduct: lines[0].id, idProductAttribute: 0, idCustomization: 0, linkAction: 'add-to-cart', cart: first.cart },
    resp: first,
  });
  return refusals;
};
