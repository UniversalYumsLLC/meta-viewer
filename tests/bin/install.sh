#!/usr/bin/env bash
# Download WordPress, its PHPUnit library and WooCommerce into tests/tmp.
# Usage: tests/bin/install.sh [wp-version] [wc-version]
set -euo pipefail
cd "$(dirname "$0")/../.."

WP=${1:-latest}
WC=${2:-latest}
TMP=tests/tmp

if [[ "$WP" == latest ]]; then
	WP=$(curl -fsSL https://api.wordpress.org/core/version-check/1.7/ | php -r 'echo json_decode( stream_get_contents( STDIN ) )->offers[0]->version;')
fi

# The wordpress-develop tags always have three parts: 7.2 is tagged 7.2.0.
TAG=$WP
[[ "$TAG" =~ ^[0-9]+\.[0-9]+$ ]] && TAG="$TAG.0"

rm -rf "$TMP"
mkdir -p "$TMP/wordpress"

curl -fsSL "https://wordpress.org/wordpress-$WP.tar.gz" | tar -xz --strip-components=1 -C "$TMP/wordpress"

git -c advice.detachedHead=false clone --quiet --depth 1 --filter=blob:none --sparse --branch "$TAG" https://github.com/WordPress/wordpress-develop.git "$TMP/develop"
git -C "$TMP/develop" sparse-checkout set tests/phpunit/includes tests/phpunit/data

[[ "$WC" == latest ]] && ZIP=woocommerce.zip || ZIP="woocommerce.$WC.zip"
curl -fsSL -o "$TMP/woocommerce.zip" "https://downloads.wordpress.org/plugin/$ZIP"
unzip -q "$TMP/woocommerce.zip" -d "$TMP/wordpress/wp-content/plugins"

echo "Installed WordPress $WP and WooCommerce $WC in $TMP"
