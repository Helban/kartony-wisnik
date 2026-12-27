{* The class names starting with "js-" are used by the script of Hummingbird. *}
<div class="shop-search js-search-widget" data-search-controller-url="{$search_controller_url}">
  <form class="shop-search__form" method="get" action="{$search_controller_url}" role="search">
    <input type="hidden" name="controller" value="search">
    <label for="ps_searchbar_input" class="visually-hidden">{l s='Search' d='Shop.Theme.Catalog'}</label>
    <input
      class="shop-search__input js-search-input"
      type="search"
      name="s"
      value="{$search_string}"
      placeholder="{l s='Search, e.g. 40 × 30' d='Shop.Theme.Wisnik'}"
      id="ps_searchbar_input"
      autocomplete="off"
      role="combobox"
      aria-haspopup="listbox"
      aria-autocomplete="list"
      aria-controls="ps_searchbar_results"
      aria-expanded="false"
    >
    <button class="shop-search__submit" type="submit" aria-label="{l s='Search' d='Shop.Theme.Catalog'}">
      <i class="material-icons" aria-hidden="true">&#xE8B6;</i>
    </button>
  </form>

  <div class="shop-search__dropdown js-search-dropdown d-none" id="ps_searchbar_dropdown" tabindex="-1">
    <div class="js-search-results" id="ps_searchbar_results" role="listbox" aria-label="{l s='Search results' d='Shop.Theme.Catalog'}" tabindex="-1"></div>
  </div>
</div>

<template id="ps_searchbar_result" class="js-search-template">
  <a data-ps-ref="searchbar-result-link" class="shop-search__result" id="" href="">
    <img src="" alt="" width="98" height="74">
    <p></p>
  </a>
</template>
