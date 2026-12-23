#!/usr/bin/env bash
# Build dist/meta-viewer.zip from HEAD. .gitattributes lists the files it leaves out.
# Usage: bin/archive.sh [expected-version]
set -euo pipefail
cd "$(dirname "$0")/.."

VERSION=$(sed -n 's/^ \* Version:[ ]*//p' meta-viewer.php)
CONSTANT=$(sed -n "s/.*'META_VIEWER_VERSION', '\(.*\)'.*/\1/p" meta-viewer.php)

if [[ "$VERSION" != "$CONSTANT" || "$VERSION" != "${1:-$VERSION}" ]]; then
	echo "Version mismatch: header $VERSION, constant $CONSTANT, expected ${1:-$VERSION}" >&2
	exit 1
fi

mkdir -p dist
git archive --prefix=meta-viewer/ --output=dist/meta-viewer.zip HEAD
echo "Built dist/meta-viewer.zip ($VERSION)"
