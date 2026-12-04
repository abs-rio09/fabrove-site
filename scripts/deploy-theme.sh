#!/usr/bin/env bash
# =============================================================================
# Deploy the child theme to the live container and verify it.
#   1. build minified CSS/JS          (scripts/build-theme.sh)
#   2. copy fabrove-child into the container
#   3. clear the Cache Enabler page cache (as www-data)
#   4. verify with curl: pages answer 200, live CSS version = new file,
#      optional marker text is present on a page
#
# Usage:  scripts/deploy-theme.sh                      # build + deploy + basic checks
#         scripts/deploy-theme.sh my-account fr-auth   # also: /my-account/ must contain "fr-auth"
# =============================================================================
set -euo pipefail
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
THEME="$HERE/../fabrove-child"
CONTAINER=clothing-shop-wordpress-1
DEST=/var/www/html/wp-content/themes/fabrove-child
SITE=https://fabrove.com
FAIL=0
ok()  { printf '  \033[32m✔\033[0m %s\n' "$1"; }
bad() { printf '  \033[31m✘\033[0m %s\n' "$1"; FAIL=1; }

echo "==> 1/4 Build"
"$HERE/build-theme.sh" >/dev/null 2>&1 && ok "CSS/JS minified" || bad "build-theme.sh failed"

echo "==> 2/4 Copy theme into $CONTAINER"
docker cp "$THEME/." "$CONTAINER:$DEST/" && ok "copied" || bad "docker cp failed"
docker exec "$CONTAINER" php -l "$DEST/functions.php" >/dev/null 2>&1 || bad "PHP syntax error in functions.php"
for f in $(cd "$THEME" && find inc woocommerce -name '*.php' 2>/dev/null); do
	docker exec "$CONTAINER" php -l "$DEST/$f" >/dev/null 2>&1 || bad "PHP syntax error in $f"
done

echo "==> 3/4 Clear page cache"
docker exec -u www-data "$CONTAINER" wp cache-enabler clear >/dev/null 2>&1 && ok "Cache Enabler cleared" || bad "cache clear failed"

echo "==> 4/4 Verify $SITE"
for path in / /my-account/ /shop/; do
	code=$(curl -s -o /dev/null -w '%{http_code}' "$SITE$path")
	[ "$code" = 200 ] && ok "$path → 200" || bad "$path → $code"
done
want=$(docker exec "$CONTAINER" stat -c %Y "$DEST/assets/css/fabrove.min.css")
live=$(curl -s "$SITE/?deploycheck=$RANDOM" | grep -aoE 'fabrove\.min\.css\?ver=[0-9.]+' | head -1 | grep -oE '[0-9]+$' || true)
[ "$live" = "$want" ] && ok "live CSS is the new file (ver …$want)" || bad "live CSS ver '$live' ≠ file '$want'"
if [ $# -ge 2 ]; then
	page=$(curl -s "$SITE/$1/?deploycheck=$RANDOM")
	grep -qF -- "$2" <<<"$page" && ok "/$1/ contains \"$2\"" || bad "/$1/ does not contain \"$2\""
fi

[ $FAIL = 0 ] && echo "Deploy OK" || { echo "Deploy finished WITH PROBLEMS (see ✘)"; exit 1; }
