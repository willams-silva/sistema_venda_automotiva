#!/usr/bin/env bash
set -euo pipefail
umask 077
# Run on a dedicated recovery workstation, never on production.
[[ $# -eq 3 && "$3" == "--confirmar-isolado" ]] || { echo "Uso: bash mysql_isolado.sh dump.sql.gz imagem-local --confirmar-isolado"; exit 2; }
dump="$(realpath -- "$1")"
image="$2"
[[ -f "$dump" && "$dump" == *.sql.gz ]] || exit 2
[[ "$image" =~ ^sha256:[a-f0-9]{64}$ ]] || { echo "Informe ID SHA256 de imagem local MySQL compatível e confiável."; exit 2; }
docker image inspect "$image" >/dev/null
gzip -t -- "$dump"
name="restore-check-$(openssl rand -hex 12)"
password="$(openssl rand -hex 24)"
cleanup(){ docker rm -fv "$name" >/dev/null 2>&1 || true; }
trap cleanup EXIT
docker run --pull=never --network none --name "$name" --memory 2g --cpus 2 --pids-limit 256 -e MYSQL_ROOT_PASSWORD="$password" -d "$image" >/dev/null
ready=0
for i in $(seq 1 90); do
 if docker exec -e MYSQL_PWD="$password" "$name" mysqladmin -uroot ping --silent >/dev/null 2>&1; then ready=1; break; fi
 sleep 2
done
[[ "$ready" == 1 ]] || { echo "Instância não iniciou."; exit 1; }
gzip -dc -- "$dump" | docker exec -i -e MYSQL_PWD="$password" "$name" mysql --binary-mode=1 --local-infile=0 -uroot
docker exec -e MYSQL_PWD="$password" "$name" mysql -uroot --batch -e "SELECT TABLE_SCHEMA, COUNT(*) AS tabelas FROM information_schema.TABLES WHERE TABLE_SCHEMA NOT IN ('mysql','sys','performance_schema','information_schema') GROUP BY TABLE_SCHEMA;"
docker exec -e MYSQL_PWD="$password" "$name" mysqlcheck -uroot --all-databases --check
echo "Importação e checagem concluídas; instância descartável será removida."
