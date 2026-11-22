#!/usr/bin/env bash

set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."

export COMPOSE_PROJECT_NAME=saas-core-demo
export SAIL_FILES=compose.demo.yaml
export APP_SERVICE=laravel.test

initialize_demo_bucket() {
    local attempt

    for attempt in {1..30}; do
        if ./vendor/bin/sail artisan tinker --execute '$client = new \Aws\S3\S3Client(["version" => "latest", "region" => config("filesystems.disks.minio.region"), "endpoint" => config("filesystems.disks.minio.endpoint"), "use_path_style_endpoint" => true, "credentials" => ["key" => config("filesystems.disks.minio.key"), "secret" => config("filesystems.disks.minio.secret")]]); $bucket = config("filesystems.disks.minio.bucket"); if (! $client->doesBucketExistV2($bucket)) { $client->createBucket(["Bucket" => $bucket]); } echo "Bucket de demo listo: {$bucket}\n";' >/dev/null 2>&1; then
            printf '%s\n' 'Bucket de demo listo.'
            return
        fi

        sleep 2
    done

    printf '%s\n' 'No se pudo preparar el bucket. Revisa logs con ./scripts/demo-local.sh logs y reintenta ./scripts/demo-local.sh storage-init.' >&2
    return 1
}

require_demo_database() {
    local running_services

    if ! running_services=$(./vendor/bin/sail ps --status running --services 2>/dev/null); then
        printf '%s\n' 'No se pudo consultar Sail. Verifica que Docker esté iniciado y que tu usuario tenga acceso al socket.' >&2
        exit 1
    fi

    if ! grep -qx 'pgsql' <<<"${running_services}"; then
        printf '%s\n' 'La base aislada no está arriba. Ejecuta primero: ./scripts/demo-local.sh up' >&2
        exit 1
    fi

    if ! ./vendor/bin/sail exec -T pgsql pg_isready -q -U sail -d saas_core_demo; then
        printf '%s\n' 'La base saas_core_demo todavía no está lista; no se ejecutó ninguna migración.' >&2
        exit 1
    fi
}

case "${1:-help}" in
    up)
        ./vendor/bin/sail up -d
        initialize_demo_bucket
        ;;
    ps)
        ./vendor/bin/sail ps
        ;;
    migrate)
        require_demo_database
        ./vendor/bin/sail artisan migrate --force
        ;;
    reset-data)
        require_demo_database
        printf '%s\n' 'Esto elimina y vuelve a crear las tablas de la base aislada saas-core-demo.'
        printf '%s\n' 'No afecta al proyecto Sail normal ni a sus volúmenes.'
        ./vendor/bin/sail exec -T -e DB_DESTRUCTIVE_ALLOWLIST=saas_core_demo laravel.test php artisan migrate:fresh --seed --force
        ;;
    logs)
        ./vendor/bin/sail logs -f laravel.test
        ;;
    stop)
        ./vendor/bin/sail stop
        ;;
    down)
        ./vendor/bin/sail down
        ;;
    storage-init)
        initialize_demo_bucket
        ;;
    help|--help|-h)
        cat <<'HELP'
Uso: scripts/demo-local.sh {up|ps|migrate|reset-data|storage-init|logs|stop|down}

up           Levanta el perfil aislado en localhost:8086.
migrate      Aplica migraciones a saas_core_demo.
reset-data   Destructivo solo para saas_core_demo: migra desde cero y carga DatabaseSeeder.
storage-init Crea el bucket local de RustFS si todavía no existe.
logs         Sigue los logs de la app.
stop         Detiene contenedores y conserva volúmenes.
down         Quita contenedores y red; conserva volúmenes.

Credenciales demo existentes en DatabaseSeeder: admin@demo.com / password.
Consola de objetos RustFS: http://localhost:8902 (sail / password).
No usar sail share ni publicar estos servicios.
HELP
        ;;
    *)
        printf 'Comando desconocido: %s\n' "$1" >&2
        exit 2
        ;;
esac
