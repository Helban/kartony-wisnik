<div id="js-product-list-top">
  <div class="products__selection">
    <p class="products__count">{l s='Products: %number%' sprintf=['%number%' => $listing.pagination.total_items] d='Shop.Theme.Wisnik'}</p>

    <div class="products__sort">
      {block name='sort_by'}
        {include file='catalog/_partials/sort-orders.tpl' sort_orders=$listing.sort_orders}
      {/block}

      {if !empty($listing.rendered_facets)}
        <button id="search_filter_toggler" class="products__filter-button btn btn-outline-primary js-search-toggler" data-bs-toggle="offcanvas" data-bs-target="#offcanvas-faceted">
          <i class="material-icons" aria-hidden="true">&#xE152;</i>
          {l s='Filters' d='Shop.Theme.Wisnik'}
        </button>
      {/if}
    </div>
  </div>
</div>
