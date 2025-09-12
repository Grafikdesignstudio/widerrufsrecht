#!/bin/bash

# Widerrufsrecht API - Plesk Upload ZIP erstellen
# Nur die notwendigen Dateien für die Subdomain

echo "🚀 Erstelle Plesk-Upload ZIP..."

# Alte ZIP löschen falls vorhanden
rm -f plesk-upload.zip

# Sauberes ZIP mit allen notwendigen Dateien erstellen
zip -r plesk-upload.zip \
  app/ \
  config/ \
  database/ \
  public/ \
  routes/ \
  storage/ \
  tests/ \
  .env.example \
  .php-cs-fixer.dist.php \
  .psalm.xml \
  composer.json \
  Makefile \
  migrations-config.php \
  migrations.php \
  README.md \
  -x "storage/logs/*"

echo ""
echo "✅ ZIP erstellt: plesk-upload.zip"
echo "📊 Größe:"
ls -lh plesk-upload.zip

echo ""
echo "📋 Inhalt des ZIP:"
unzip -l plesk-upload.zip

echo ""
echo "🎯 Nächste Schritte:"
echo "1. plesk-upload.zip in Plesk File Manager hochladen"
echo "2. Im Verzeichnis api.widerrufsrecht.eu/ entpacken"
echo "3. ZIP-Datei nach dem Entpacken löschen"