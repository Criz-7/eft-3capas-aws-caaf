#!/bin/bash
# Sube los recursos estáticos al bucket S3 (nombre con iniciales, p. ej. assets-caaf-<sufijo>).
# Uso: ./scripts/upload-assets-s3.sh <nombre-bucket>
set -euo pipefail
BUCKET="${1:?Indica el nombre del bucket}"
aws s3 sync app/assets "s3://${BUCKET}/assets" --cache-control "public, max-age=31536000"
# Para que el navegador lea los archivos, el bucket necesita una política de lectura
# pública sobre assets/* (o CloudFront con OAC en producción; ver informe, sección 6).
echo "Listo: https://${BUCKET}.s3.amazonaws.com/assets/style.css"
