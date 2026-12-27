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

const refreshCart = (id, change) => {
  window.prestashop.emit('updateCart', {
    reason: { idProduct: id, idProductAttribute: 0, idCustomization: 0, linkAction: 'add-to-cart', cart: change.cart },
    resp: change,
  });
};

/**
 * Returns what the shop had against single lines, for example too few pieces in stock. The first line is what the others
 * go with: when it is refused, nothing is added.
 */
export const addToCart = async (cart, [first, ...others]) => {
  const change = await add(cart, first);
  if (change.hasError) return Object.values(change.errors);

  const refusals = [];
  try {
    for (const line of others) {
      // One request at a time: two at once would each start a cart of their own.
      const answer = await add(cart, line);
      if (answer.hasError) refusals.push(...Object.values(answer.errors));
    }
  } finally {
    // The cart has changed even when the connection broke halfway.
    refreshCart(first.id, change);
  }
  return refusals;
};
