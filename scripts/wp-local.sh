#!/bin/sh
# Convenience wrapper for this Local site. Override paths using SSUP_* variables if needed.
set -eu
SSUP_ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
SSUP_PHP_BIN=${SSUP_PHP_BIN:-"$HOME/Library/Application Support/Local/lightning-services/php-8.2.29+0/bin/darwin-arm64/bin/php"}
SSUP_PHP_INI=${SSUP_PHP_INI:-"$HOME/Library/Application Support/Local/run/bmGW2elmC/conf/php/php.ini"}
SSUP_WP_CLI=${SSUP_WP_CLI:-"/Applications/Local.app/Contents/Resources/extraResources/bin/wp-cli/wp-cli.phar"}
exec "$SSUP_PHP_BIN" -c "$SSUP_PHP_INI" "$SSUP_WP_CLI" --path="$SSUP_ROOT/app/public" "$@"
