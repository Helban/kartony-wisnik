{extends file='parent:catalog/listing/search.tpl'}

{block name='error_content'}
  <p>{l s='We couldn\'t find any matching products.' d='Shop.Theme.Catalog'} {l s='Try a more general or different keyword.' d='Shop.Theme.Catalog'}</p>
{/block}
