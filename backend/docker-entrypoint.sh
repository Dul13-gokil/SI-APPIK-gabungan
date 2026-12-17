#!/bin/sh
set -e

# Bila ada perintah eksplisit (mis. container scheduler menjalankan `php artisan schedule:work`),
# jalankan itu saja tanpa menyalakan Apache.
if [ "$#" -gt 0 ]; then
    exec "$@"
fi

# Pastikan hanya satu MPM (mpm_prefork) yang aktif di Apache
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* || true
a2enmod mpm_prefork rewrite deflate expires headers >/dev/null 2>&1 || true

# Sesuaikan port Apache dengan variabel PORT yang diberikan oleh Railway
PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen $PORT/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:$PORT>/g" /etc/apache2/sites-available/000-default.conf

# Generate app key jika belum ada
if [ -z "$APP_KEY" ]; then
    echo "Peringatan: APP_KEY belum diatur di environment variable Railway! Mengenerate APP_KEY..."
    php artisan key:generate --force || true
fi

# Dump si-appik.sql sengaja tidak diimpor otomatis lagi. Blok lama menjalankan
# DROP SCHEMA setiap container naik, jadi seluruh aduan warga hilang pada setiap
# deploy/restart. Skema sekarang dibuat `php artisan migrate`, data awal oleh
# `php artisan db:seed`. Untuk memuat data contoh, impor dump secara manual.

# Buat ulang symlink storage dengan bersih dan pastikan permission dapat dibaca Apache
mkdir -p /var/www/html/storage/app/public

# Volume GeoJSON bersama (dipakai app & scheduler): isi dari seed bila masih kosong,
# supaya peta jalan langsung tersedia sebelum impor pertama dijalankan.
mkdir -p /var/www/html/public/geojson
if [ -z "$(ls -A /var/www/html/public/geojson 2>/dev/null)" ] && [ -d /var/www/html/geo-seed ]; then
    cp -a /var/www/html/geo-seed/. /var/www/html/public/geojson/ || true
    echo "GeoJSON awal disalin dari seed."
fi
chown -R www-data:www-data /var/www/html/public/geojson || true
chmod -R 775 /var/www/html/public/geojson || true

rm -rf /var/www/html/public/storage || true
php artisan storage:link --force || true
chown -R www-data:www-data /var/www/html/storage || true
chmod -R 775 /var/www/html/storage || true

# Bersihkan lalu bangun ulang cache produksi Laravel (config, routes, views)
php artisan optimize:clear || true
php artisan optimize || true

# Jalankan migrasi database otomatis saat deploy
echo "Menjalankan migrasi database..."
php artisan migrate --force || true

# Akun pertama: seed HANYA bila tabel users masih kosong, sehingga data yang sudah
# ada tidak pernah tertimpa walau container restart berkali-kali.
if [ "$(PGPASSWORD="$DB_PASSWORD" psql -h "$DB_HOST" -U "$DB_USERNAME" -d "$DB_DATABASE" -tAc 'select count(*) from users' 2>/dev/null)" = "0" ]; then
    echo "Database kosong: membuat akun awal (db:seed)..."
    php artisan db:seed --force || true
fi

# Perintah artisan di atas berjalan sebagai root dan bisa membuat storage/logs/laravel.log
# milik root. Akibatnya Apache (www-data) gagal menulis log dan error produksi tidak tercatat.
# Pastikan kepemilikan dikembalikan sebelum Apache dijalankan.
mkdir -p /var/www/html/storage/logs
chown -R www-data:www-data /var/www/html/storage/logs || true
chmod -R 775 /var/www/html/storage/logs || true

echo "Aplikasi Laravel siap melayani request di port $PORT..."
exec apache2-foreground
