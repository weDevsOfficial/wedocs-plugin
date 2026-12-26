#!/usr/bin/env bash
#
# Build the release zip: dist-zip/wedocs.v<version>.zip
#
#   bin/build.sh             a zip to test
#   bin/build.sh --release   also turns @since WEDOCS_SINCE into the version
#
# Works on a temporary copy, so the checkout keeps its own vendor/, its
# placeholders and its .pot. deploy-org.yml runs the same script.

set -euo pipefail

cd "$(dirname "$0")/.."
ROOT="$(pwd)"
SLUG="wedocs"

# Everything that ships. A new top-level folder has to be added here.
FILES=(
    wedocs.php
    readme.txt
    LICENSE
    assets/css
    assets/dist
    assets/fonts
    assets/img
    assets/js
    includes
    languages
    lib
    templates
)

fail() {
    echo "build.sh: $1" >&2
    exit 1
}

for tool in node pnpm composer wp zip; do
    command -v "$tool" > /dev/null || fail "$tool is not installed"
done

# wordpress.org and the updater read different ones of these four.
VERSION="$(node -p "require('./package.json').version")"
HEADER="$(sed -n 's/^Version: *//p' "$SLUG.php" | tr -d '[:space:]')"
CONSTANT="$(sed -n "s/^ *const VERSION = '\([^']*\)'.*/\1/p" "$SLUG.php")"
STABLE="$(sed -n 's/^Stable tag: *//p' readme.txt | tr -d '[:space:]')"
[[ "$HEADER" == "$VERSION" && "$CONSTANT" == "$VERSION" && "$STABLE" == "$VERSION" ]] ||
    fail "versions differ: package.json $VERSION, plugin header $HEADER, const VERSION $CONSTANT, Stable tag $STABLE"

ZIP="$ROOT/dist-zip/$SLUG.v$VERSION.zip"
rm -f "$ZIP"

[[ -d node_modules ]] || pnpm install --frozen-lockfile
pnpm run build

WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT
STAGE="$WORK/$SLUG"
mkdir -p "$STAGE/assets"

for file in "${FILES[@]}"; do
    [[ -e "$file" ]] || fail "$file is missing"
    cp -R "$file" "$STAGE/$file"
done

cp composer.json composer.lock "$STAGE/"
COMPOSER_ROOT_VERSION="$VERSION" composer install --no-dev --optimize-autoloader --no-interaction --quiet --working-dir="$STAGE"
rm "$STAGE/composer.json" "$STAGE/composer.lock"

if [[ "${1:-}" == "--release" ]]; then
    grep -rl --exclude-dir=vendor WEDOCS_SINCE "$STAGE" | xargs perl -pi -e "s/WEDOCS_SINCE/$VERSION/g" || true
    ! grep -rq --exclude-dir=vendor WEDOCS_SINCE "$STAGE" || fail "WEDOCS_SINCE is still in the zip"
fi

wp i18n make-pot "$ROOT" "$STAGE/languages/$SLUG.pot"

find "$STAGE" -name .DS_Store -delete
# Packages bring their own dot-files, source maps and notes for developers. Licences stay.
find "$STAGE/vendor" "$STAGE/lib" -depth \( -name '.*' -o -name '*.map' -o -name '*.d.ts' -o -name composer.json \) -exec rm -rf {} +
find "$STAGE" -name '*.md' ! -name 'LICENSE*' -delete
# The project file of the icon font, only for the tool that makes the font.
rm -f "$STAGE/assets/fonts/fonts.json"

# Without one of these the plugin stops with an error or shows an empty screen.
for file in \
    vendor/autoload.php \
    vendor/woocommerce/action-scheduler/action-scheduler.php \
    lib/packages/league/container/src/Container.php \
    assets/dist/app.js \
    assets/dist/vendor.js \
    assets/dist/block.js \
    assets/dist/editor.js \
    assets/dist/frontend.css \
    assets/dist/site.js \
    assets/dist/site.css \
    assets/dist/single-doc.css \
    assets/dist/blocks/helpers/block-styles.php; do
    [[ -s "$STAGE/$file" ]] || fail "$file is missing from the zip"
done

UNWANTED="$(cd "$STAGE" && find . -mindepth 1 \( \
    -name '.*' -o -name '*.map' -o -name composer.json -o -name composer.lock -o -name package.json -o -name '*.zip' -o -name '*.log' -o -name node_modules -o -name tests \
    -o -name '*.ts' -o -name '*.tsx' -o -name '*.test.*' -o -name 'phpunit*' -o -name 'phpcs*' \) -print)"
[[ -z "$UNWANTED" ]] || fail "development files would ship:
$UNWANTED"

# Every block with all its files, and every file the code names.
php "$ROOT/bin/check-package.php" "$STAGE" || fail "the package is not complete"
find "$STAGE" -name '*.php' -print0 | xargs -0 -n 50 -P 4 sh -c 'for f; do php -l "$f" > /dev/null || exit 255; done' sh ||
    fail "a PHP file does not parse"
# The same files as the build made: nothing got lost on the way.
diff -r assets/dist "$STAGE/assets/dist" > /dev/null || [[ "${1:-}" == "--release" ]] || fail "assets/dist differs from the build"
[[ "$(find assets/dist -type f ! -name .DS_Store | wc -l)" -eq "$(find "$STAGE/assets/dist" -type f | wc -l)" ]] ||
    fail "files of assets/dist are missing from the zip"

mkdir -p "$(dirname "$ZIP")"
(cd "$WORK" && zip -r -q -X "$ZIP" "$SLUG")

echo "Built $ZIP ($(du -h "$ZIP" | cut -f1 | tr -d ' '))"
