/** Puts products into the cart one after another and lets the theme refresh its cart, as its own buttons do. */

const add = async ({ url, token }, { id, quantity }) => {
  const answer = await fetch(url, {
    method: 'POST',
    headers: { Accept: 'application/json' },
    body: new URLSearchParams({ token, id_product: id, qty: quantity, add: 1, action: 'update', ajax: 1 }),
  });
  if (!answer.ok) throw new Error(`HTTP ${answer.status}`);
  const change = await answer.json();
  if (change.hasError) throw new CartRefusal(change.errors);
  return change;
};

/** The shop said no and gave the reason, for example too few pieces in stock. */
export class CartRefusal extends Error {
  constructor(errors) {
    super(Object.values(errors).join(' '));
  }
}

export const addToCart = async (cart, lines) => {
  let first;
  try {
    for (const line of lines) {
      // One request at a time: two at once would each start a cart of their own.
      const change = await add(cart, line);
      first ??= change;
    }
  } finally {
    if (first) {
      window.prestashop.emit('updateCart', {
        reason: { idProduct: lines[0].id, idProductAttribute: 0, idCustomization: 0, linkAction: 'add-to-cart', cart: first.cart },
        resp: first,
      });
    }
  }
};
