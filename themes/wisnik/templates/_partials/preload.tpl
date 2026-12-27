<link rel="preload" href="{$urls.child_theme_assets}fonts/rubik-pl.woff2" as="font" type="font/woff2" crossorigin>
{* A product brings its own picture. *}
{if $page.page_name !== 'product' && Configuration::get('WISNIK_CARD')}
  <meta property="og:image" content="{$urls.img_ps_url}{Configuration::get('WISNIK_CARD')}">
{/if}
