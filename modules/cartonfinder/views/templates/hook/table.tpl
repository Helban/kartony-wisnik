<section class="carton-table" id="all-sizes">
  <div class="container">
    <div class="carton-table__head">
      <h2>{l s='All our boxes at a glance' d='Modules.Cartonfinder.Shop'}</h2>
      <div class="carton-table__filter js-locker-filter" role="group" aria-label="{l s='Show boxes that fit a parcel locker' d='Modules.Cartonfinder.Shop'}" hidden>
        <span>{l s='Fits a locker:' d='Modules.Cartonfinder.Shop'}</span>
        {foreach from=$lockers item='locker'}
          <button type="button" data-locker="{$locker.size}" aria-pressed="false">{$locker.label}</button>
        {/foreach}
        <button type="button" data-locker="" aria-pressed="true">{l s='All' d='Modules.Cartonfinder.Shop'}</button>
      </div>
    </div>
    <p class="carton-table__hint">
      {l s='Lockers go by the outside size, board and flaps included. Every compartment is 38 × 64 cm and only the height changes: Small 8 cm, Medium 19 cm, Large 41 cm.' d='Modules.Cartonfinder.Shop'}
      {if $is_net}{l s='Prices are ex. VAT.' d='Modules.Cartonfinder.Shop'}{/if}
    </p>
    <div class="carton-table__scroll">
      <table>
        <thead>
          <tr>
            <th scope="col">{l s='Inside size' d='Modules.Cartonfinder.Shop'}</th>
            <th scope="col" class="carton-table__locker">{l s='Smallest locker' d='Modules.Cartonfinder.Shop'}</th>
            {foreach from=$quantities item='quantity'}
              <th scope="col">{if $quantity === 1}{l s='1' d='Modules.Cartonfinder.Shop'}{else}{l s='%quantity%+' sprintf=['%quantity%' => $quantity] d='Modules.Cartonfinder.Shop'}{/if}</th>
            {/foreach}
            <th scope="col"><span class="carton-table__unseen">{l s='Order' d='Modules.Cartonfinder.Shop'}</span></th>
          </tr>
        </thead>
        <tbody>
          {foreach from=$cartons item='carton'}
            <tr class="js-carton-row" data-locker="{$carton.locker}">
              <th scope="row">
                <a href="{$carton.url}">
                  <span class="carton-table__drawing"><svg viewBox="{$carton.drawing.view_box}" width="{$carton.drawing.width}" aria-hidden="true">
                    {foreach from=$carton.drawing.faces item='face'}<polygon class="carton-{$face.class}" points="{$face.points}"/>{/foreach}
                  </svg></span>
                  <span><b>{$carton.inside}</b><small>{l s='%size% outside' sprintf=['%size%' => $carton.outside] d='Modules.Cartonfinder.Shop'}</small></span>
                </a>
              </th>
              <td class="carton-table__locker">{$carton.locker_label}</td>
              {foreach from=$carton.prices item='price'}<td>{$price}</td>{/foreach}
              <td>
                <form action="{$urls.pages.cart}" method="post">
                  <input type="hidden" name="id_product" value="{$carton.id}">
                  <input type="hidden" name="token" value="{$static_token}">
                  <input type="hidden" name="qty" value="{$order_quantity}">
                  <button type="submit" data-button-action="add-to-cart" aria-label="{l s='Add %quantity% boxes of %size% to the basket' sprintf=['%quantity%' => $order_quantity, '%size%' => $carton.inside] d='Modules.Cartonfinder.Shop'}">{l s='Add %quantity%' sprintf=['%quantity%' => $order_quantity] d='Modules.Cartonfinder.Shop'}</button>
                </form>
              </td>
            </tr>
          {/foreach}
        </tbody>
      </table>
    </div>
  </div>
</section>
<script type="module" src="{$script}"></script>
