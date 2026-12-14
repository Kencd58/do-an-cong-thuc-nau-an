#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
image=${1:-cookingweb-ci:local}
labels=()
if [[ -n ${GITHUB_REPOSITORY:-} ]]; then
    labels+=(--label "org.opencontainers.image.source=https://github.com/$GITHUB_REPOSITORY")
    labels+=(--label "org.opencontainers.image.revision=$GITHUB_SHA")
fi
docker build --provenance=false "${labels[@]}" -t "$image" .
docker run --rm "$image" php vendor/bin/phpunit --testsuite Unit

# Share only the temporary DB's loopback interface. PHPUnit forces 127.0.0.1.
export MYSQL_PASSWORD="$(openssl rand -hex 24)"
export DB_PASSWORD="$MYSQL_PASSWORD"
export APP_KEY="base64:$(openssl rand -base64 32)"
db=$(docker run -d --rm -e MYSQL_RANDOM_ROOT_PASSWORD=yes -e MYSQL_DATABASE=recipe_test \
    -e MYSQL_USER=recipe_tester -e MYSQL_PASSWORD mysql:8.4)
trap 'docker rm -fv "$db" >/dev/null || true' EXIT
ready() {
    docker exec "$db" sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -h127.0.0.1 -urecipe_tester recipe_test -e "SELECT 1"' >/dev/null 2>&1
}
for i in {1..60}; do
    if ready; then break; fi
    sleep 2
done
ready || { echo "MySQL startup timed out" >&2; exit 1; }
docker run --rm --network "container:$db" -e APP_ENV=testing -e APP_KEY -e APP_LOCALE=vi \
    -e DB_CONNECTION=mysql -e DB_HOST=127.0.0.1 -e DB_DATABASE=recipe_test \
    -e DB_USERNAME=recipe_tester -e DB_PASSWORD -e HASH_DRIVER=argon2id \
    -e CACHE_STORE=array -e SESSION_DRIVER=array -e QUEUE_CONNECTION=sync \
    "$image" sh -ec 'php tests/prepare-database.php && php vendor/bin/phpunit --testsuite Feature'
