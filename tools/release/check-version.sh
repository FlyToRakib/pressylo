#!/bin/sh
# The version is the same everywhere: check-version.sh v1.0.0
set -eu
cd "$(dirname "$0")/../.."
version="${1#v}"
failed=0
same() {
	if ! grep -qF -- "$2" "$1"; then
		echo "$1 does not say: $2"
		failed=1
	fi
}
same plugin/pressylo.php "* Version:           $version"
same plugin/pressylo.php "'$version'"
same plugin/readme.txt "Stable tag: $version"
same plugin/readme.txt "= $version ="
same theme/style.css "Version: $version"
same theme/readme.txt "= $version ="
exit "$failed"
