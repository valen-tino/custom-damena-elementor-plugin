#!/usr/bin/env bash
# Dev-only: start Mailpit and install the local Mailpit mailer mu-plugin.
# Usage: ./dev/mailpit/setup-local-mail.sh /path/to/wp-content
set -euo pipefail

WP_CONTENT="${1:-}"
MAILPIT_BIN="${MAILPIT_BIN:-$(command -v mailpit || true)}"

if [[ -z "$WP_CONTENT" || ! -d "$WP_CONTENT" ]]; then
  echo "Usage: $0 /path/to/wp-content" >&2
  exit 1
fi

if ! curl -s -o /dev/null -m 2 http://127.0.0.1:8025/; then
  if [[ -z "$MAILPIT_BIN" ]]; then
    echo "Mailpit is not running and the mailpit binary was not found." >&2
    echo "Install it (brew install mailpit) or run it from Local's lightning-services." >&2
    exit 1
  fi
  echo "Starting Mailpit (SMTP 127.0.0.1:1025, UI http://127.0.0.1:8025)..."
  "$MAILPIT_BIN" --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025 >/dev/null 2>&1 &
  sleep 1
fi

mkdir -p "$WP_CONTENT/mu-plugins"
cp "$(dirname "$0")/damena-mailpit.php" "$WP_CONTENT/mu-plugins/damena-mailpit.php"
echo "Installed mu-plugin: $WP_CONTENT/mu-plugins/damena-mailpit.php"
echo "Mailpit UI: http://127.0.0.1:8025"
echo "Smoke test: php -r 'wp_mail(\"dev@example.com\", \"Mailpit test\", \"Hello\");' (inside WordPress)"
