#!/bin/bash
# Descarga PHPMailer (LGPL-2.1) y coloca sus clases fuera de public/.
# Ejecutar una sola vez desde Mac con conexión a Internet.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
VERSION="7.1.1"
URL="https://github.com/PHPMailer/PHPMailer/archive/refs/tags/v${VERSION}.zip"
echo "Instalando PHPMailer ${VERSION} para BibliotecAPP..."
curl --fail --location --silent --show-error --retry 2 --connect-timeout 15 --max-time 120 "$URL" -o "$TMP/phpmailer.zip"
unzip -q "$TMP/phpmailer.zip" -d "$TMP"
mkdir -p "$ROOT/vendor/phpmailer/src"
for f in Exception.php PHPMailer.php SMTP.php; do
  cp "$TMP/PHPMailer-${VERSION}/src/$f" "$ROOT/vendor/phpmailer/src/$f"
done
cp "$TMP/PHPMailer-${VERSION}/LICENSE" "$ROOT/vendor/phpmailer/LICENSE"
echo 'PHPMailer instalado correctamente en vendor/phpmailer/.'
echo 'No copies contraseñas en este script. Configúralas únicamente en config.php.'
