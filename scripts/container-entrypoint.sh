#!/bin/sh
set -eu

php /opt/clair/container-start.php
exec docker-php-entrypoint "$@"
