{extends file='page.tpl'}

{block name='page_header_container'}
  <h1>{$page.title}</h1>
{/block}

{block name='page_content_container'}
  {include file='errors/not-found.tpl'}
{/block}
