# The same shop taken from PrestaShop 8.2.9 to 9.2.2

Rehearsed on 27 December 2026 on a local copy: 40 products with 242 quantity prices, a company account and an order. The
server had PHP 8.1, which both versions accept. Update Assistant (`autoupgrade`) was 7.6.7.

## Repeat it

    ./bin/build-zips.sh                 # module packages, installed below the way the panel does it
    ./upgrade/install-8.2.sh            # http://localhost:8882, PrestaShop 8.2.9 with its default theme

    cd upgrade
    docker compose exec -T -u www-data shop php /repo/upgrade/snapshot.php > before.txt

Unpack `autoupgrade` into `modules/` of the shop, then in its root directory:

| Step | Command | Time here |
|---|---|---|
| What can it be updated to | `php modules/autoupgrade/bin/console update:check-new-version admin-dev` | |
| Requirements | `… update:check-requirements --channel=online admin-dev` | |
| Modules | `… update:check-modules --channel=online admin-dev` | |
| Close the shop | `php bin/console prestashop:config set PS_SHOP_ENABLE --value=0` | |
| Copy of files, pictures and database | `… backup:create --include-images=1 admin-dev` | 16 s |
| Update | `… update:start --channel=online admin-dev` | 23 s |
| New theme | copy `themes/wisnik`, `php bin/console prestashop:theme:enable wisnik` | |
| Thumbnails | `php bin/console prestashop:thumbnails:regenerate products --delete` | 25 s |
| One-page checkout | `php bin/console prestashop:module install ps_onepagecheckout`, then `PS_ONE_PAGE_CHECKOUT_ENABLED` = 1 | |
| Open the shop | `php bin/console prestashop:config set PS_SHOP_ENABLE --value=1` | |

Run `snapshot.php` again and compare. It lists the number of rows in 22 tables, a hash of the columns that matter in 14 of
them, and the prices of all products for a visitor and for a company at five quantities. After the update and after the
change of theme all 121 lines were the same as before.

Then `cartonfinder` and `businessaccounts` were removed and uploaded again as ZIP files in the panel of 9.2.2, and an order
was placed and paid with test BLIK under the new theme.

## What went wrong, or would have

1. **Names in English after installing our modules from a ZIP on 8.2.** PrestaShop 8 puts its translations together before
   the files of an uploaded module exist, so the customer group came out as "Companies", the product features as "Size
   inside" and the lockers as "A, small". 9.2 loads them first. The modules now add their own translations whenever they
   save a name and the shop does not know them yet (`src/OwnTranslations.php`).
2. **Square thumbnails under the new theme.** Enabling a theme replaces the list of picture sizes, but makes only the files
   that are missing. Sizes that share a name with the old theme (`cart_default`, `medium_default`, `large_default`,
   `home_default`) kept their old files: 125 × 125 instead of 125 × 94 in the cart. Regenerating thumbnails fixes it.
3. **The update leaves the old theme on.** The shop comes back with Classic. Hummingbird is on the disk, but nobody turns it
   on, and a child theme has to be copied by hand.
4. **The one-page checkout is not turned on either.** The module arrives with the files of 9.2, not installed. It also waits
   for ever without a required consent next to the e-mail, so `ps_dataprivacy` has to be active.
5. **"Uncertain modules".** The assistant asks the PrestaShop Marketplace about every module and gets an error for those that
   were never sold there. These are the only warnings of the update itself. It left all six of ours installed and working, but it tells nothing about them: only a rehearsal
   like this one does.
6. **"Not officially supported".** The assistant says so about 9.2.2 and offers it only in the `online` channel, not as the
   recommended one.
