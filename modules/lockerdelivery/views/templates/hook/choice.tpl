<div class="locker-choice">
  <label for="locker-point">{l s='Parcel locker' d='Modules.Lockerdelivery.Shop'}</label>
  <select class="form-select" id="locker-point" name="{$locker_choice.field}" data-delivery="{$locker_choice.delivery}">
    <option value="">{l s='choose from the list' d='Modules.Lockerdelivery.Shop'}</option>
    {foreach from=$locker_choice.cities key='city' item='points'}
      <optgroup label="{$city}">
        {foreach from=$points item='point'}
          <option value="{$point.code}"{if $point.code === $locker_choice.code} selected{/if}>{$city}, {$point.street}, {$point.hint}</option>
        {/foreach}
      </optgroup>
    {/foreach}
  </select>
</div>
