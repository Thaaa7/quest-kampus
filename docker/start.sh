#!/bin/sh
# Dijalankan setiap kali container Railway menyala.
set -e

# Railway mengisi PORT sendiri; Vercel memakai port 80 kecuali PORT diatur.
PORT="${PORT:-80}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Buat tabel bila belum ada. Data yang sudah ada tidak diubah.
php database/setup.php

exec apache2-foreground
