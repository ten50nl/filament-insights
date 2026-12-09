#!/bin/bash
# Installs Umami (cookieless visitor statistics) on ten50-web-1, run as root from this directory.
# - Umami and Postgres in Docker, Umami on 127.0.0.1:3010, settings in /root/umami/.env (generated once)
# - dashboard on https://stats.ten50.nl (Let's Encrypt), DNS A/AAAA must point here first
# - /etc/apache2/ten50/insights.conf: Include it in a site vhost to serve /_insights/script.js and /_insights/api/send
# - nightly pg_dump to /var/backups/ten50/db/umami.sql.gz, picked up by ten50-backup
# Usage: install.sh            install or update (safe to run again)
#        install.sh include <vhost-file>   add the Include line to a vhost (before </VirtualHost> of the 443 block)
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd)
dir=/root/umami
domain=stats.ten50.nl

if [ "${1:-}" = "include" ]; then
    f=${2:?vhost file}
    grep -q "ten50/insights.conf" "$f" && { echo "already included in $f"; exit 0; }
    cp "$f" "/root/ten50-vhost-backup-$(basename "$f").insights"
    python3 - "$f" <<'PY'
import sys
p = sys.argv[1]
t = open(p).read()
i = t.rfind("</VirtualHost>")
t = t[:i] + "    Include /etc/apache2/ten50/insights.conf\n" + t[i:]
open(p, "w").write(t)
PY
    apache2ctl configtest && systemctl reload apache2
    echo "included in $f"
    exit 0
fi

install -d -m 700 "$dir"
install -m 600 "$here/compose.yml" "$dir/compose.yml"
if [ ! -s "$dir/.env" ]; then
    umask 077
    printf 'POSTGRES_PASSWORD=%s\nAPP_SECRET=%s\n' "$(openssl rand -hex 24)" "$(openssl rand -hex 32)" > "$dir/.env"
fi
cd "$dir"
docker compose pull -q
docker compose up -d
for i in $(seq 1 60); do curl -fsS -o /dev/null http://127.0.0.1:3010/api/heartbeat && break; sleep 2; done
curl -fsS -o /dev/null http://127.0.0.1:3010/api/heartbeat

install -d /etc/apache2/ten50
install -m 644 "$here/stats-proxy.conf" /etc/apache2/ten50/insights.conf
a2enmod -q proxy proxy_http headers >/dev/null

vhost=/etc/apache2/sites-available/$domain.conf
if [ ! -f "/etc/letsencrypt/live/$domain/fullchain.pem" ]; then
    printf '<VirtualHost *:80>\n    ServerName %s\n    DocumentRoot /var/www/html\n    <Location /.well-known/acme-challenge/>\n        Require all granted\n    </Location>\n</VirtualHost>\n' "$domain" > "$vhost"
    a2ensite -q "$domain" >/dev/null
    systemctl reload apache2
    certbot certonly --webroot -w /var/www/html -d "$domain" --non-interactive --agree-tos --keep-until-expiring
fi
cat > "$vhost" <<CONF
<VirtualHost *:80>
    ServerName $domain
    DocumentRoot /var/www/html
    <Location /.well-known/acme-challenge/>
        Require all granted
    </Location>
    RewriteEngine On
    RewriteCond %{REQUEST_URI} !^/\.well-known/acme-challenge/
    RewriteRule ^ https://$domain%{REQUEST_URI} [R=301,L]
</VirtualHost>
<VirtualHost *:443>
    ServerName $domain
    ProxyPreserveHost On
    ProxyPass /.well-known/acme-challenge/ !
    Alias /.well-known/acme-challenge/ /var/www/html/.well-known/acme-challenge/
    ProxyPass / http://127.0.0.1:3010/
    ProxyPassReverse / http://127.0.0.1:3010/
    RequestHeader set X-Forwarded-Proto https
    Header always set X-Robots-Tag "noindex, nofollow"
    Header always set Strict-Transport-Security "max-age=31536000"
    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/$domain/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/$domain/privkey.pem
    ErrorLog \${APACHE_LOG_DIR}/$domain-error.log
    CustomLog \${APACHE_LOG_DIR}/$domain-access.log combined
</VirtualHost>
CONF
a2ensite -q "$domain" >/dev/null
apache2ctl configtest
systemctl reload apache2

cat > /etc/systemd/system/umami-dbdump.service <<'UNIT'
[Unit]
Description=Dump the Umami database for the nightly restic backup
[Service]
Type=oneshot
ExecStart=/bin/sh -c 'install -d -m 700 /var/backups/ten50/db && docker exec umami-db pg_dump -U umami -d umami | gzip -6 > /var/backups/ten50/db/umami.sql.gz.tmp && mv /var/backups/ten50/db/umami.sql.gz.tmp /var/backups/ten50/db/umami.sql.gz'
UNIT
cat > /etc/systemd/system/umami-dbdump.timer <<'UNIT'
[Unit]
Description=Nightly Umami database dump
[Timer]
OnCalendar=*-*-* 02:50:00
Persistent=true
[Install]
WantedBy=timers.target
UNIT
systemctl daemon-reload
systemctl enable --now -q umami-dbdump.timer
echo "Umami draait op https://$domain"
