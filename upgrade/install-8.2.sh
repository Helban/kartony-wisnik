#!/usr/bin/env bash
# PrestaShop 8.2.9 with the default theme, our modules installed from their ZIP files and the content of content/.
set -euo pipefail

cd "$(dirname "$0")"
in_shop() {
  docker compose exec -T -u www-data shop "$@"
}

docker compose up -d
until in_shop test -d install-done -a -d admin-dev; do sleep 1; done
in_shop php -d memory_limit=-1 install-done/index_cli.php \
  --domain=localhost:8882 --db_server=db --db_user=root --db_password=local-only --db_name=prestashop \
  --language=pl --country=pl --timezone=Europe/Warsaw --name="Kartony Wiśnik" \
  --email=admin@example.com --password=local-only-panel --fixtures=0
in_shop rm -r install-done
in_shop php /repo/upgrade/install-from-zip.php
in_shop php /repo/content/seed.php
echo "http://localhost:8882 is ready"
