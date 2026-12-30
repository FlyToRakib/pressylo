#!/bin/sh
# The two checks of WordPress.org, for the plugin and for the theme.
set -eu
cd site
result=0
wp plugin install plugin-check --activate --quiet
wp plugin check pressylo --format=csv --error-severity=1 > plugin-check.txt || true
cut -c1-300 plugin-check.txt
if grep -q ',ERROR,' plugin-check.txt; then
	result=1
fi
wp plugin install theme-check --activate --quiet
wp theme-check run pressylo-daily > theme-check.txt 2>&1 || true
cat theme-check.txt
test -s theme-check.txt
if grep -qE 'REQUIRED|WARNING|Fatal' theme-check.txt; then
	result=1
fi
exit "$result"
