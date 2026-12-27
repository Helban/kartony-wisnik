#!/usr/bin/env bash
# A fresh local shop: PrestaShop without its sample data, our theme and modules, then the content of one edition.
#   ./bin/install-local.sh      Kartony Wiśnik, in Polish
#   ./bin/install-local.sh en   Cherrybarrow Boxes, in English, next to it
set -euo pipefail

cd "$(dirname "$0")/.."
source bin/edition.sh
readonly DOMAIN="localhost:$SHOP_PORT"
readonly CORE_MODULES="contactform,ps_contactinfo,ps_customersignin,ps_customtext,ps_dataprivacy,ps_facetedsearch,ps_linklist,ps_mainmenu,ps_onepagecheckout,ps_searchbar,ps_shoppingcart,gsitemap"

# A fact about the edition, a list with one entry in a line.
fact() {
  in_shop php -r '$facts = json_decode(file_get_contents("/repo/content/'"$EDITION"'/shop.json"), true); echo implode("\n", (array) $facts[$argv[1]]);' "$1"
}

./bin/dump-autoload.sh
docker compose up -d
until in_shop test -d install-done -a -d admin-dev; do sleep 1; done

in_shop php -d memory_limit=-1 install-done/index_cli.php \
  --domain="$DOMAIN" --db_server=db --db_user=root --db_password=local-only --db_name=prestashop \
  --language="$(fact language)" --country="$(fact country | tr '[:upper:]' '[:lower:]')" --timezone=Europe/Warsaw --name=Shop \
  --email=admin@example.com --password=local-only-panel --fixtures=0 --modules="$CORE_MODULES"
in_shop rm -r install-done

# The theme places our modules in hooks. Enabling it before they are installed ends in a missing language context.
for module in $(fact modules); do
  in_shop php bin/console prestashop:module install "$module"
done
in_shop php bin/console prestashop:theme:enable wisnik
# The console leaves translations put together before our modules came.
in_shop sh -c 'rm -rf var/cache/*'
in_shop php /repo/content/seed.php "$EDITION"
echo "http://$DOMAIN is ready, the panel is at /admin-dev (admin@example.com, local-only-panel)"
