#!/usr/bin/env bash
# After an edit of theme.yml, a translation or a template: PrestaShop keeps a copy of each of them.
set -euo pipefail

cd "$(dirname "$0")/.."
docker compose exec -T -u www-data shop sh -c 'rm -rf config/themes/wisnik var/cache/*/smarty var/cache/*/translations var/cache/*/*/translations'
