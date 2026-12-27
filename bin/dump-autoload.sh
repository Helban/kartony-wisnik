#!/usr/bin/env bash
# PrestaShop loads the main file of every module in modules/, also of those not installed yet: without vendor/ in each
# of them neither the installer nor the panel starts.
set -euo pipefail

cd "$(dirname "$0")/.."
for manifest in modules/*/composer.json; do
  module="$(dirname "$manifest")"
  docker run --rm -u "$(id -u):$(id -g)" -v "$PWD/$module":/app composer:2 dump-autoload --optimize --no-dev --quiet
done
