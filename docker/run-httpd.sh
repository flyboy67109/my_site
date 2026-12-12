#!/bin/bash
# Clear stale Apache state so the container restarts cleanly
rm -rf /run/httpd/* /tmp/httpd*

# Make sure the log directory exists and is writable by Apache
mkdir -p /var/www/vhosts/mysite.localhost/logs
chown -R apache:apache /var/www/vhosts/mysite.localhost/logs

exec /usr/sbin/httpd -DFOREGROUND