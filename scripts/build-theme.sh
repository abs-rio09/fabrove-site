#!/usr/bin/env bash
# =============================================================================
# Build minified child-theme assets.
#   fabrove-child/assets/css/fabrove.css -> fabrove.min.css   (csso)
#   fabrove-child/assets/js/fabrove.js   -> fabrove.min.js    (terser)
# functions.php loads the .min files (falls back to the sources when
# SCRIPT_DEBUG is on or a .min file is missing). Run after every CSS/JS edit.
# Requires Node.js (npx downloads csso-cli / terser on first use).
# =============================================================================
set -euo pipefail
THEME="$(cd "$(dirname "${BASH_SOURCE[0]}")/../fabrove-child" && pwd)"

npx --yes csso-cli "$THEME/assets/css/fabrove.css" --output "$THEME/assets/css/fabrove.min.css"
npx --yes terser "$THEME/assets/js/fabrove.js" --compress --mangle --output "$THEME/assets/js/fabrove.min.js"

for f in css/fabrove.css css/fabrove.min.css js/fabrove.js js/fabrove.min.js; do
  printf '%-22s %7s bytes  (gzip %s)\n' "$f" "$(stat -c%s "$THEME/assets/$f")" "$(gzip -9c "$THEME/assets/$f" | wc -c)"
done
