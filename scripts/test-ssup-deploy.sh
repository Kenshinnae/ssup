#!/usr/bin/env bash
# Run from the repository root with PHP CLI and a local hostinger ref.
set -euo pipefail
box=$(mktemp -d)
trap 'rm -rf -- "$box"' EXIT
git clone -q --bare --no-hardlinks . "$box/test.git"
export GIT_CONFIG_COUNT=1 GIT_CONFIG_KEY_0="url.file://$box/test.git.insteadOf" GIT_CONFIG_VALUE_0="https://github.com/Kenshinnae/ssup.git"
cp scripts/ssup-deploy.sh "$box/"
cd "$box"
root=public_html/wp-content
theme=$root/themes/ssup-innovation
plugin=$root/plugins/ssup-core
mkdir -p "$theme" "$plugin" "$root/uploads" "$root/plugins/unrelated" "$root/themes/unrelated"
echo previous > "$theme/style.css"
echo previous > "$plugin/ssup-core.php"
echo untouched > "$root/uploads/photo.jpg"
echo unrelated > "$root/plugins/unrelated/hello.php"
echo original > "$root/themes/unrelated/style.css"
echo preserved > "$theme/extra-file.txt"
bash ssup-deploy.sh
test -s "$theme/dist/manifest.json" && test -s "$plugin/ssup-core.php"
for package in themes/ssup-innovation plugins/ssup-core; do
  marker="$package/ssup-release.txt"
  grep -Eq '^[0-9a-f]{64}$' "$root/$marker"
  git --git-dir=test.git show "hostinger:$marker" | cmp - "$root/$marker"
done
test -f .ssup-deploy/backups/*/themes/ssup-innovation/style.css
grep -q previous .ssup-deploy/backups/*/plugins/ssup-core/ssup-core.php
bash ssup-deploy.sh | grep 'SSUP current'
mv "$theme/style.css" saved.css
ln -s "$PWD/$root/uploads/photo.jpg" "$theme/style.css"
mv .ssup-deploy/current .ssup-deploy/test-revision
if bash ssup-deploy.sh >err 2>&1; then echo "Did not reject symlink"; exit 1; fi
grep -q 'Unsafe destination' err
test ! -f .ssup-deploy/current
grep -qx untouched "$root/uploads/photo.jpg"
grep -qx unrelated "$root/plugins/unrelated/hello.php"
grep -qx original "$root/themes/unrelated/style.css"
grep -qx preserved "$theme/extra-file.txt"
test ! -e "$root/app"
echo "PASS: copy, package identifiers, backup, unchanged commit, destination guard and unrelated files"
