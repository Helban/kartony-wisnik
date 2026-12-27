<section id="content" class="page-content page-content--not-found nothing-here">
  {block name='page_content'}
    {block name='error_content'}
      {if isset($errorContent)}{$errorContent nofilter}{/if}
    {/block}
    <p>{l s='Measure your item and we will find the carton, or look into one of the departments.' d='Shop.Theme.Wisnik'}</p>
    <p class="nothing-here__ways">
      <a class="btn btn-primary" href="{$urls.pages.index}">{l s='Find a carton' d='Shop.Theme.Wisnik'}</a>
      {foreach from=Category::getHomeCategories($language.id) item='department'}
        <a class="btn btn-outline-primary" href="{url entity='category' id=$department.id_category}">{$department.name}</a>
      {/foreach}
    </p>
  {/block}
</section>
