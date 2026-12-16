#!/usr/bin/env bash
# Rebuilds the super-admin OneUI 5.12 assets (Bootstrap 5.3.8) from resources/oneui-5.12.
# Output is committed: public/css/saas-oneui.css and public/js/saas-oneui.app.js.
# Needs Node 18+. Dependencies are installed into a throwaway folder, not the app's node_modules.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
BUILD="${SAAS_ONEUI_BUILD_DIR:-$(mktemp -d)}"
if [ ! -d "$BUILD/node_modules/bootstrap" ]; then
  (cd "$BUILD" && npm init -y >/dev/null && npm i --no-audit --no-fund sass@1.77.5 bootstrap@5.3.8 @popperjs/core@2.11.8 simplebar@6.3.3 esbuild@0.24.0 >/dev/null)
fi
"$BUILD/node_modules/.bin/sass" --no-source-map --style=compressed --quiet-deps --quiet \
  "$ROOT/resources/oneui-5.12/saas/saas.scss" "$ROOT/public/css/saas-oneui.css"
NODE_PATH="$BUILD/node_modules" "$BUILD/node_modules/.bin/esbuild" "$ROOT/resources/oneui-5.12/saas/saas.js" \
  --bundle --minify --format=iife --target=es2018 --legal-comments=none --outfile="$ROOT/public/js/saas-oneui.app.js"
echo "Built public/css/saas-oneui.css and public/js/saas-oneui.app.js"
