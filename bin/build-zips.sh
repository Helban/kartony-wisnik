#!/usr/bin/env bash
# Module packages for the panel of PrestaShop, one ZIP each in dist/. The sources of the scripts stay in the repository.
set -euo pipefail

cd "$(dirname "$0")/.."
./bin/dump-autoload.sh
rm -rf dist
mkdir dist
for module in modules/*/; do
  name="$(basename "$module")"
  (cd modules && zip -qr "../dist/$name.zip" "$name" -x "$name/assets/*" "$name/config*.xml" "*/.gitkeep")
done
ls -l dist
