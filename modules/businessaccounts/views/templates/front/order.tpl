{extends file='page.tpl'}

{block name='page_title'}{l s='Order from a list' d='Modules.Businessaccounts.Shop'}{/block}

{block name='page_content'}
  {if $business.status !== 'approved'}
    <p class="business-state">{l s='Ordering from a list is for approved trade accounts.' d='Modules.Businessaccounts.Shop'}</p>
    <a class="btn btn-primary" href="{$business.register_url}">{l s='Open a trade account' d='Modules.Businessaccounts.Shop'}</a>
    {hook h='displayBusinessAccountEntry'}
  {else}
    <form class="business-list" action="{$business.order_url}" method="post" enctype="multipart/form-data">
      <input type="hidden" name="token" value="{$static_token}">
      <div class="business-list__text">
        <label for="business-list">{l s='One product code and quantity per row' d='Modules.Businessaccounts.Shop'}</label>
        <textarea class="form-control" id="business-list" name="list" rows="9" spellcheck="false" placeholder="{$order_placeholder}">{$entered}</textarea>
        <p>{l s='Copy two columns from Excel or Google Sheets, or put a semicolon between them.' d='Modules.Businessaccounts.Shop'} <a href="{$order_example_url}">{l s='Fill in an example' d='Modules.Businessaccounts.Shop'}</a></p>
      </div>
      <div class="business-list__file">
        <label for="business-file">{l s='or a CSV file' d='Modules.Businessaccounts.Shop'}</label>
        <input class="form-control" id="business-file" type="file" name="file" accept=".csv,.txt,text/csv,text/plain">
        <button class="btn btn-primary" type="submit" name="submitCheck" value="1">{l s='Check the list' d='Modules.Businessaccounts.Shop'}</button>
      </div>
    </form>

    {if $is_checked}
      <section class="business-check" aria-live="polite">
        {if $left_out}
          <p class="business-field__error">{l s='We couldn\'t add these, the rest is in your basket:' d='Modules.Businessaccounts.Shop'} {', '|implode:$left_out}</p>
        {/if}
        {if $is_cut}
          <p class="business-field__error">{l s='The list is too long. We read the first %number% rows.' sprintf=['%number%' => $most_rows] d='Modules.Businessaccounts.Shop'}</p>
        {/if}
        {if $unreadable}
          <p class="business-field__error">{l s='We couldn\'t read these rows:' d='Modules.Businessaccounts.Shop'}</p>
          <ul>
            {foreach from=$unreadable item='line'}<li>{l s='row %row%:' sprintf=['%row%' => $line.row] d='Modules.Businessaccounts.Shop'} {* outside the wording, which is printed raw *}{$line.text}</li>{/foreach}
          </ul>
        {/if}
        {if $rows}
          <div class="business-check__scroll">
            <table>
              <thead>
                <tr>
                  <th scope="col">{l s='Code' d='Modules.Businessaccounts.Shop'}</th>
                  <th scope="col">{l s='Product' d='Modules.Businessaccounts.Shop'}</th>
                  <th scope="col">{l s='Quantity' d='Modules.Businessaccounts.Shop'}</th>
                  <th scope="col">{l s='Price ex. VAT' d='Modules.Businessaccounts.Shop'}</th>
                  <th scope="col">{l s='Total ex. VAT' d='Modules.Businessaccounts.Shop'}</th>
                </tr>
              </thead>
              <tbody>
                {foreach from=$rows item='row'}
                  <tr{if $row.problem} class="business-check__problem"{/if}>
                    <td>{$row.reference}</td>
                    <td>{if $row.name}<a href="{$row.url}">{$row.name}</a>{/if}{if $row.problem}<span>{$row.problem}</span>{/if}</td>
                    <td>{$row.quantity}</td>
                    <td>{if !$row.problem}{$row.price}{/if}</td>
                    <td>{if !$row.problem}{$row.total}{/if}</td>
                  </tr>
                {/foreach}
              </tbody>
              {if $good_rows}
                <tfoot>
                  <tr>
                    <th scope="row" colspan="4">{l s='Order total ex. VAT' d='Modules.Businessaccounts.Shop'}</th>
                    <td>{$total}</td>
                  </tr>
                </tfoot>
              {/if}
            </table>
          </div>
        {/if}
        {if $good_rows}
          <form action="{$business.order_url}" method="post">
            <input type="hidden" name="token" value="{$static_token}">
            <input type="hidden" name="list" value="{foreach from=$rows item='row'}{if !$row.problem}{$row.reference};{$row.quantity}&#10;{/if}{/foreach}">
            <button class="btn btn-primary" type="submit" name="submitAdd" value="1">{l s='Add to cart' d='Shop.Theme.Actions'}</button>
          </form>
        {/if}
      </section>
    {/if}
  {/if}
{/block}
