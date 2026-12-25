#!/usr/bin/env bash
# Build dist/rewuu_feedback-1.0.0.zip for the WHMCS addon module.
set -euo pipefail

cd "$(dirname "$0")/.."

VERSION="1.0.0"
NAME="rewuu_feedback"
OUT="dist/${NAME}-${VERSION}.zip"

rm -f "$OUT"
mkdir -p dist

zip -r -X "$OUT" \
  "modules/addons/${NAME}/rewuu_feedback.php" \
  "modules/addons/${NAME}/hooks.php" \
  "modules/addons/${NAME}/lib/RewuuFeedback.php" \
  "README.md" \
  "LICENSE" \
  "CHANGELOG.md" >/dev/null

echo "Built $OUT"
unzip -l "$OUT"
shasum -a 256 "$OUT"
