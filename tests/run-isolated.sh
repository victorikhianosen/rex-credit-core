#!/usr/bin/env bash
# Runs the legacy tests that build their own tables (phpunit.isolated.xml), one
# file at a time, each against a freshly wiped rexcore_isolated_test — they drop
# and recreate tables, so sharing one database between files makes them collide.
#
#   tests/run-isolated.sh            # all files
#   tests/run-isolated.sh path/to/FooTest.php
#   JUNIT_DIR=build/junit tests/run-isolated.sh   # also write one JUnit report per file
set -uo pipefail

cd "$(dirname "$0")/.."

DB="${ISOLATED_DB_DATABASE:-rexcore_isolated_test}"
case "$DB" in
  *_test) ;;
  *) echo "Refusing to wipe \"$DB\": the isolated test database name must end in _test" >&2; exit 2 ;;
esac

if [ "$#" -gt 0 ]; then
  files=("$@")
else
  files=()
  while IFS= read -r f; do files+=("$f"); done < <(sed -n 's:.*<file>\(.*\)</file>.*:\1:p' phpunit.isolated.xml)
fi

status=0
for f in "${files[@]}"; do
  echo "==> $f"
  DB_DATABASE="$DB" php artisan db:wipe --force --quiet || { echo "db:wipe failed for $DB" >&2; exit 2; }
  junit=()
  if [ -n "${JUNIT_DIR:-}" ]; then
    mkdir -p "$JUNIT_DIR"
    junit=(--log-junit "$JUNIT_DIR/isolated-$(basename "$f" .php).xml")
  fi
  DB_DATABASE="$DB" vendor/bin/phpunit -c phpunit.isolated.xml ${junit[@]+"${junit[@]}"} "$f" || status=1
done

exit $status
