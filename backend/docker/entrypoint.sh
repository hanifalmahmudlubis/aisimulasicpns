#!/bin/sh
set -e
# Dijalankan saat mulai, bukan saat build, karena nilainya berasal dari variabel lingkungan.
# Bukan `optimize`: perintah itu gagal karena API ini tidak punya folder resources/views.
php artisan config:cache --quiet
php artisan route:cache --quiet
php artisan event:cache --quiet
exec "$@"
