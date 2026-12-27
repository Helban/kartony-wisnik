<section class="blik-status js-blik-status" data-state="{$blik.state}" data-url="{$blik.status_url}">
  <h3>{l s='BLIK' d='Modules.Sandboxblik.Shop'}</h3>
  <div role="status">
    {foreach from=$blik.states key='state' item='sentence'}
      <p data-for="{$state}"{if $state !== $blik.state} hidden{/if}>{$sentence}</p>
    {/foreach}
  </div>
</section>
{if $blik.state === 'waiting'}<script type="module" src="{$blik.script}"></script>{/if}
