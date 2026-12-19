#!/bin/bash
cd /var/www/vhosts/mysite.localhost/htdocs || exit 1
exec runuser -u apache -- php bin/console "$@"