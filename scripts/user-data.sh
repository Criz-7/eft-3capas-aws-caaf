#!/bin/bash
# User Data para la plantilla de lanzamiento LT-CAAF (Amazon Linux 2023, t3.micro).
# Cada instancia del ASG ejecuta esto al arrancar: instala Apache + PHP, descarga
# la aplicación desde el repositorio y genera config.php con los datos de RDS.
#
# ANTES DE USAR: reemplaza los valores marcados con <...>.
set -euxo pipefail

REPO_URL="https://github.com/<TU_USUARIO>/eft-3capas-aws-caaf.git"
DB_HOST="<ENDPOINT_RDS>"        # p. ej. db-app-caaf.xxxx.us-east-1.rds.amazonaws.com
DB_USER="admin"
DB_PASS="<PASSWORD_RDS>"
DB_NAME="appdb"
ASSETS_URL=""                    # p. ej. https://<bucket-caaf>.s3.amazonaws.com/assets (vacío = local)

dnf install -y httpd php php-mysqlnd git

rm -rf /tmp/repo
git clone --depth 1 "$REPO_URL" /tmp/repo
cp -r /tmp/repo/app/. /var/www/html/

cat > /var/www/html/config.php <<EOF
<?php
return [
    'db_host'    => '${DB_HOST}',
    'db_user'    => '${DB_USER}',
    'db_pass'    => '${DB_PASS}',
    'db_name'    => '${DB_NAME}',
    'iniciales'  => 'CAAF',
    'assets_url' => '${ASSETS_URL}',
];
EOF
chmod 640 /var/www/html/config.php
chown root:apache /var/www/html/config.php

systemctl enable --now httpd
