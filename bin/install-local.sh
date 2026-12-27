#!/usr/bin/env bash
# A fresh local shop: PrestaShop without its sample data, our theme and modules, then the content of content/.
set -euo pipefail

cd "$(dirname "$0")/.."
readonly DOMAIN="localhost:8880"
readonly CORE_MODULES="contactform,ps_contactinfo,ps_customersignin,ps_customtext,ps_dataprivacy,ps_facetedsearch,ps_linklist,ps_mainmenu,ps_onepagecheckout,ps_searchbar,ps_shoppingcart,gsitemap"

in_shop() {
  docker compose exec -T -u www-data shop "$@"
}

./bin/dump-autoload.sh
docker compose up -d
until in_shop test -d install-done -a -d admin-dev; do sleep 1; done

in_shop php -d memory_limit=-1 install-done/index_cli.php \
  --domain="$DOMAIN" --db_server=db --db_user=root --db_password=local-only --db_name=prestashop \
  --language=pl --country=pl --timezone=Europe/Warsaw --name="Kartony Wiśnik" \
  --email=admin@example.com --password=local-only-panel --fixtures=0 --modules="$CORE_MODULES"
in_shop rm -r install-done

# The theme places our modules in hooks. Enabling it before they are installed ends in a missing language context.
for module in modules/*/; do
  in_shop php bin/console prestashop:module install "$(basename "$module")"
done
in_shop php bin/console prestashop:theme:enable wisnik
# The console leaves translations put together before our modules came.
in_shop sh -c 'rm -rf var/cache/*'
in_shop php /repo/content/seed.php
echo "http://$DOMAIN is ready, the panel is at /admin-dev (admin@example.com, local-only-panel)"
