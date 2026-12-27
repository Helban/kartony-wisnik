{$error = $form_errors.$name|default:null}
<div class="business-field">
  <label for="business-{$name}">{$label}</label>
  <input
    class="form-control{if $error} is-invalid{/if}"
    id="business-{$name}"
    name="{$name}"
    type="{$type|default:'text'}"
    autocomplete="{$autocomplete}"
    {if $type|default:'text' !== 'password'}value="{$entered.$name|default:''}"{/if}
    {if !empty($inputmode)}inputmode="{$inputmode}"{/if}
    {if $error || !empty($hint)}aria-describedby="business-{$name}-note"{/if}
    {if $error}aria-invalid="true"{/if}
    required
  >
  {if $error}
    <p class="business-field__error" id="business-{$name}-note">{$error}</p>
  {elseif !empty($hint)}
    <p class="business-field__hint" id="business-{$name}-note">{$hint}</p>
  {/if}
</div>
