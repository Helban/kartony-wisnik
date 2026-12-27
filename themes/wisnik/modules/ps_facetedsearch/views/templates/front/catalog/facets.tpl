{* Open lists instead of the collapsed ones of Hummingbird: there are four short ones at most. The shop filters by
   features only, so sliders, colours, textures and dropdowns are left out. *}
{if $displayedFacets|count}
  <div id="search-filters" class="search-filters" role="region" aria-label="{l s='Product filters' d='Shop.Theme.Global'}">
    {if $activeFilters|count}
      <button data-search-url="{$clear_all_link}" class="search-filters__clear btn btn-outline-primary js-search-filters-clear-all" type="button">
        {l s='Clear all' d='Shop.Theme.Actions'}
      </button>
    {/if}

    {foreach from=$displayedFacets item='facet' name='facets'}
      {$facetId = "facet_`$smarty.foreach.facets.iteration`"}
      <fieldset class="search-filters__facet" data-type="{$facet.type}" data-name="{$facet.label}">
        <legend>{$facet.label}</legend>

        <ul>
          {foreach from=$facet.filters key='position' item='filter'}
            {if $filter.displayed}
              <li>
                <input
                  class="form-check-input"
                  id="{$facetId}_{$position}"
                  data-search-url="{$filter.nextEncodedFacetsURL}"
                  type="{if $facet.multipleSelectionAllowed}checkbox{else}radio{/if}"
                  {if $filter.active}checked{/if}
                >
                <label for="{$facetId}_{$position}">{$filter.label} {if $filter.magnitude && $show_quantities}<span class="search-filters__count">{$filter.magnitude}</span>{/if}</label>
              </li>
            {/if}
          {/foreach}
        </ul>
      </fieldset>
    {/foreach}
  </div>
{/if}
