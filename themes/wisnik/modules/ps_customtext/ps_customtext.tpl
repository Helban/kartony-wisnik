{* PrestaShop strips "loading" from texts saved in the panel. This block stands below the finder, so its pictures can wait. *}
<section class="ps-customtext">
  <div class="container">
    {$cms_infos.text|replace:'<img ':'<img loading="lazy" ' nofilter}
  </div>
</section>
