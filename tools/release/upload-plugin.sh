#!/bin/sh
# Brings a finished version of the plugin to WordPress.org: upload-plugin.sh 1.0.0
# The theme is uploaded by hand on its own page there.
set -eu
version="$1"
unzip -q dist/pressylo.zip -d upload
svn checkout --quiet --depth immediates https://plugins.svn.wordpress.org/pressylo svn
svn update --quiet --set-depth infinity svn/trunk
if svn ls "https://plugins.svn.wordpress.org/pressylo/tags/$version" >/dev/null 2>&1; then
	echo "Version $version is already there."
	exit 1
fi
rsync -a --delete --exclude .svn upload/pressylo/ svn/trunk/
# Icon, banner and pictures for the page of the plugin.
svn update --quiet --set-depth infinity svn/assets
rsync -a --delete --exclude .svn tools/release/wordpress-org/ docs/brand/wordpress/ svn/assets/
cd svn
svn add --force --quiet trunk assets
svn propset --quiet svn:mime-type image/png assets/*.png
svn status trunk assets | sed -n 's/^! *//p' | while IFS= read -r gone; do
	svn delete --quiet "$gone@"
done
svn copy --quiet trunk "tags/$version"
printf '%s' "$SVN_PASSWORD" | svn commit --non-interactive --no-auth-cache --username "$SVN_NAME" --password-from-stdin -m "Version $version"
