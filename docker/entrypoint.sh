#!/bin/sh
# This file is part of SuluProjekt_Vorlage.
#
# (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
#
# This source file is subject to the GNU Affero General Public License v3
# that is bundled with this source code in the file LICENSE.

set -e

APP_ENV="${APP_ENV:-prod}"

# Cache is not warmed at build time (no environment/DB there). Each container has its
# own var/cache, so app and cron never clear each other's cache.
# Safe, non-destructive operations only - migrations are run manually (docs/docker.md).
php bin/adminconsole cache:clear --env="$APP_ENV" --no-warmup
php bin/adminconsole cache:warmup --env="$APP_ENV"
php bin/websiteconsole cache:clear --env="$APP_ENV" --no-warmup
php bin/websiteconsole cache:warmup --env="$APP_ENV"

exec "$@"
