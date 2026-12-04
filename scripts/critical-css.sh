#!/usr/bin/env bash
# Regenerate the homepage critical CSS (fabrove-child/assets/css/critical/*.css) and deploy the theme.
# Run after editing theme CSS or after a Kadence update:  scripts/critical-css.sh
set -euo pipefail
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PW=~/.claude/plugins/marketplaces/playwright-skill/skills/playwright-skill/node_modules
export NODE_PATH="${NODE_PATH:-$PW}"
node -e "require('playwright')" 2>/dev/null || { echo "Playwright not found. Install: npm i -g playwright && npx playwright install chromium"; exit 1; }
"$HERE/deploy-theme.sh" >/dev/null            # live site must serve the current full CSS first
node "$HERE/critical-css.js" https://fabrove.com/ "$HERE/../fabrove-child/assets/css/critical"
"$HERE/deploy-theme.sh"
