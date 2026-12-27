<section class="carton-size">
  <dl>
    <div>
      <dt>{l s='Inside' d='Modules.Cartonfinder.Shop'}</dt>
      <dd>{$carton.inside}</dd>
    </div>
    <div>
      <dt>{l s='Outside' d='Modules.Cartonfinder.Shop'}</dt>
      <dd>{$carton.outside}</dd>
    </div>
    <div>
      <dt>{l s='Smallest parcel locker' d='Modules.Cartonfinder.Shop'}</dt>
      <dd>
        {if $carton.locker}
          {l s='%size%, up to %height% cm high' sprintf=['%size%' => $carton.locker, '%height%' => $carton.locker_height] d='Modules.Cartonfinder.Shop'}
        {else}
          {l s='does not fit, courier only' d='Modules.Cartonfinder.Shop'}
        {/if}
      </dd>
    </div>
  </dl>
  <p>{l s='The locker is chosen by the size outside, with the board and the closed flaps.' d='Modules.Cartonfinder.Shop'}</p>
</section>
