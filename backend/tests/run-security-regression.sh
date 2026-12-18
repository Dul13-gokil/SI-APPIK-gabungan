#!/usr/bin/env bash
# Regresi keamanan SI-APPIK di container lokal tanpa jaringan.
# Source dipasang read-only; hanya /scratch (tmpfs) yang bisa ditulis.
set -euo pipefail
root="$(cd "$(dirname "$0")/.." && pwd -W)"
docker run --rm --network none --read-only --cap-drop ALL \
  --security-opt no-new-privileges --memory 512m --cpus 1 --pids-limit 64 \
  --ulimit nofile=256:256 --ulimit fsize=65536:65536 --user 65534:65534 \
  --tmpfs /scratch:rw,nosuid,nodev,size=128m,mode=1777 \
  --mount "type=bind,source=$root,target=/audit,readonly" \
  --entrypoint /usr/bin/env si-appik-app:latest -i \
  PATH=/usr/local/bin:/usr/bin:/bin HOME=/scratch TMPDIR=/scratch \
  AUDIT_APP_ROOT=/audit AUDIT_VENDOR_ROOT=/var/www/html/vendor \
  AUDIT_STORAGE=/scratch/storage APP_ENV=testing \
  APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
  DB_CONNECTION=sqlite DB_DATABASE=:memory: CACHE_STORE=array SESSION_DRIVER=array \
  LOG_CHANNEL=stderr APP_CONFIG_CACHE=/scratch/config.php \
  APP_SERVICES_CACHE=/scratch/services.php APP_PACKAGES_CACHE=/scratch/packages.php \
  sh -c 'mkdir -p /scratch/storage/app/public /scratch/storage/logs \
      /scratch/storage/framework/cache/data /scratch/storage/framework/sessions \
      /scratch/storage/framework/views /scratch/storage/framework/testing \
    && exec php -d max_execution_time=60 /audit/tests/security_regression.php'