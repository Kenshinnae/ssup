#!/usr/bin/env bash
# Install this file beside public_html, never inside it. Run with Bash from hPanel.
set -euo pipefail
umask 077
export GIT_TERMINAL_PROMPT=0
repo=https://github.com/Kenshinnae/ssup.git
ref=refs/heads/hostinger
cd "$(dirname "$0")"
root="$(pwd -P)/public_html/wp-content"
test -f "$root/themes/ssup-innovation/style.css" && test -f "$root/plugins/ssup-core/ssup-core.php" || {
  echo "SSUP: expected an existing SSUP installation" >&2
  exit 1
}
mkdir -p .ssup-deploy
cd .ssup-deploy
if ! mkdir running 2>/dev/null; then
  echo "SSUP deployment already running or stale running directory" >&2
  exit 1
fi
stage=
cleanup() {
  if [[ -n "$stage" ]]; then rm -rf -- "$stage"; fi
  rmdir running
}
trap cleanup EXIT
trap 'echo "SSUP deployment failed on line $LINENO" >&2' ERR
revision=$(git ls-remote --exit-code "$repo" "$ref" | cut -f1)
[[ "$revision" =~ ^[0-9a-f]{40}$ ]]
if [[ -f current && "$(cat current)" == "$revision" ]]; then
  echo "SSUP current: $revision"
  exit 0
fi

# Fetch only the release branch. Do not run scripts or follow links from a checkout.
if [[ ! -d release.git ]]; then git init --bare -q release.git; fi
git --git-dir=release.git fetch --no-tags --quiet --depth=1 "$repo" "$ref"
test "$(git --git-dir=release.git rev-parse FETCH_HEAD)" = "$revision"
git --git-dir=release.git ls-tree -r FETCH_HEAD >tree
if grep -qvE '^100644 blob [0-9a-f]+[[:space:]](themes/ssup-innovation|plugins/ssup-core)/' tree; then
  echo "Unexpected path or non-regular file in release" >&2
  exit 1
fi
stage=$(mktemp -d "$PWD/stage.XXXXXXXX")
git --git-dir=release.git archive --format=tar FETCH_HEAD | tar -xf - -C "$stage"

# Keep a private rollback copy and replace individual files atomically, manifest last.
export SSUP_ROOT="$root" SSUP_STAGE="$stage" SSUP_REVISION="$revision"
php -d display_errors=1 <<'PHP'
<?php
set_error_handler(static function ($level, $message) { throw new RuntimeException($message); });
$root = getenv('SSUP_ROOT');
$stage = getenv('SSUP_STAGE');
$rev = getenv('SSUP_REVISION');
$theme = 'themes/ssup-innovation';
$plugin = 'plugins/ssup-core';
$manifest = "$theme/dist/manifest.json";
$entries = json_decode(file_get_contents("$stage/$manifest"), true, 512, JSON_THROW_ON_ERROR);
foreach (["$theme/style.css", "$theme/functions.php", "$plugin/ssup-core.php"] as $key) {
    if (!is_file("$stage/$key") || !filesize("$stage/$key")) throw new RuntimeException("Missing $key");
}
foreach (['src/site.js', 'src/catalog.css', 'src/technology.css', 'src/finder.jsx', 'src/news.jsx'] as $key) {
    if (empty($entries[$key]['file'])) throw new RuntimeException("Missing $key in manifest");
}
foreach ($entries as $entry) {
    foreach (array_merge([$entry['file']], $entry['css'] ?? [], $entry['assets'] ?? []) as $file) {
        if (!is_file("$stage/$theme/dist/$file")) throw new RuntimeException("Missing build file $file");
    }
}
$files = [];
foreach ([$plugin, $theme] as $prefix) {
    if (realpath("$root/$prefix") !== "$root/$prefix") throw new RuntimeException("Invalid destination $prefix");
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$stage/$prefix", FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST);
    foreach ($items as $item) {
        $path = substr($item->getPathname(), strlen($stage) + 1);
        $dest = "$root/$path";
        if (is_link($dest) || (file_exists($dest) && $item->isDir() !== is_dir($dest))) {
            throw new RuntimeException("Unsafe destination $path");
        }
        if ($item->isDir()) continue;
        if (!is_file($dest) || hash_file('sha256', $dest) !== hash_file('sha256', "$stage/$path")) {
            $files[$path] = is_file($dest);
        }
    }
}
if (isset($files[$manifest])) {
    $exists = $files[$manifest];
    unset($files[$manifest]);
    $files[$manifest] = $exists;
}
$backup = 'backups/' . gmdate('Ymd-His') . '-' . substr($rev, 0, 12);
foreach ($files as $path => $exists) {
    if (!$exists) continue;
    if (!is_dir(dirname("$backup/$path"))) mkdir(dirname("$backup/$path"), 0700, true);
    copy("$root/$path", "$backup/$path");
}
function installFile($src, $dest) {
    $dir = dirname($dest);
    if (!is_dir($dir)) {
        $mask = umask(0022);
        try { mkdir($dir, 0755, true); } finally { umask($mask); }
    }
    $tmp = tempnam($dir, '.ssup-');
    try {
        copy($src, $tmp);
        chmod($tmp, 0644);
        rename($tmp, $dest);
    } finally {
        if (file_exists($tmp)) unlink($tmp);
    }
}
$done = [];
try {
    foreach ($files as $path => $exists) {
        installFile("$stage/$path", "$root/$path");
        $done[$path] = $exists;
    }
    file_put_contents('current.tmp', "$rev\n");
    rename('current.tmp', 'current');
} catch (Throwable $error) {
    foreach (array_reverse($done, true) as $path => $exists) {
        if ($exists) installFile("$backup/$path", "$root/$path");
        else unlink("$root/$path");
    }
    throw $error;
}
$message = gmdate('c') . " SSUP deployed $rev (" . count($files) . " files)\n";
echo $message;
file_put_contents('deploy.log', $message, FILE_APPEND);
PHP
