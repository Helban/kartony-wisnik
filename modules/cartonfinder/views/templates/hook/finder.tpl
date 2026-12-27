<section class="carton-finder js-finder">
  <div class="carton-finder__top container">
    <div class="carton-finder__ask">
      <h1><span>{l s='Measure it.' d='Modules.Cartonfinder.Shop'}</span> <span>{l s='We find' d='Modules.Cartonfinder.Shop'}</span> <span>{l s='the carton.' d='Modules.Cartonfinder.Shop'}</span></h1>
      <div class="carton-finder__sides">
        {foreach from=$sides item='side'}
          <label>{$side.label}<span><input class="js-finder-side" inputmode="decimal" autocomplete="off" maxlength="5" value="{$side.value}"> cm</span></label>
        {/foreach}
      </div>
      <p class="carton-finder__rule">
        {l s='We add 1 cm to every side for the filling.' d='Modules.Cartonfinder.Shop'}
        {if $help_url}<a href="{$help_url}">{l s='How to measure' d='Modules.Cartonfinder.Shop'}</a>{/if}
      </p>
      <p class="carton-finder__fit js-finder-fit" aria-live="polite"></p>
      <div class="carton-finder__others js-finder-others" role="group" aria-label="{l s='Cartons that fit' d='Modules.Cartonfinder.Shop'}"></div>
    </div>
    <div class="carton-finder__scene js-finder-stage">
      <picture class="carton-finder__picture js-stage-picture">
        <source media="(width < 820px)" srcset="{$picture_url}poster-phone.webp?v={$version}" width="780" height="744">
        <img src="{$picture_url}poster.webp?v={$version}" width="1430" height="930" alt="{l s='A carton with your item inside' d='Modules.Cartonfinder.Shop'}" fetchpriority="high">
      </picture>
      <div class="carton-finder__stage js-stage-canvas"></div>
      <div class="carton-finder__handles js-stage-handles" hidden>
        <button class="js-stage-turn" type="button">{l s='Turn' d='Modules.Cartonfinder.Shop'}</button>
        <button class="js-stage-lid" type="button" aria-pressed="false" data-open="{l s='Open' d='Modules.Cartonfinder.Shop'}" data-close="{l s='Close and tape' d='Modules.Cartonfinder.Shop'}">{l s='Close and tape' d='Modules.Cartonfinder.Shop'}</button>
      </div>
    </div>
  </div>
  <div class="container">
    <form class="carton-finder__slip js-finder-slip" action="{$urls.pages.cart}" method="post">
      <div>
        <h2><a class="js-finder-name" href="#kartony"></a></h2>
        <p class="js-finder-locker"></p>
      </div>
      <div class="carton-finder__count">
        <label for="finder-count">{l s='How many?' d='Modules.Cartonfinder.Shop'}</label>
        <span><input class="js-finder-count" id="finder-count" type="number" min="1" max="9999" value="25" inputmode="numeric"> {l s='pcs.' d='Modules.Cartonfinder.Shop'}</span>
        <input class="js-finder-steps" type="range" min="0" max="8" value="3" aria-label="{l s='How many, in steps' d='Modules.Cartonfinder.Shop'}" tabindex="-1">
        <p class="js-finder-tier"></p>
      </div>
      {if $setup.tape || $setup.filler}
        <fieldset class="carton-finder__extras">
          <legend>{l s='To go with so many parcels' d='Modules.Cartonfinder.Shop'}</legend>
          {foreach from=['tape', 'filler'] item='kind'}
            {if $setup.$kind}
              <label>
                <input class="js-finder-extra js-finder-{$kind}" type="checkbox">
                <span class="js-finder-{$kind}-text"></span>
                <b class="js-finder-{$kind}-price"></b>
              </label>
            {/if}
          {/foreach}
        </fieldset>
      {/if}
      <div class="carton-finder__sum">
        <p>{if $is_net}{l s='Together, net' d='Modules.Cartonfinder.Shop'}{else}{l s='Together' d='Modules.Cartonfinder.Shop'}{/if} <b class="js-finder-total"></b></p>
        <a class="btn btn-primary js-finder-ask" href="{$urls.pages.contact}" hidden>{l s='Ask for a larger one' d='Modules.Cartonfinder.Shop'}</a>
        <button class="btn btn-primary js-finder-add" type="submit">{l s='Add to cart' d='Shop.Theme.Actions'}</button>
        <p class="carton-finder__trouble js-finder-trouble" role="alert"></p>
      </div>
    </form>
    <noscript><p>{l s='Choosing a carton by size needs JavaScript. All of them are in the table below.' d='Modules.Cartonfinder.Shop'}</p></noscript>
  </div>
  <script type="application/json" class="js-finder-setup">{$setup_json nofilter}</script>
</section>
<script type="module" src="{$script}"></script>
