# EFT CCY0010 – Arquitectura de 3 capas en AWS (CAAF)

Evaluación Final Transversal · Soluciones Cloud (CCY0010) · AWS Academy Learner Lab · Región `us-east-1`

Sitio web desplegado sobre una arquitectura de 3 capas. Todos los recursos llevan las iniciales **CAAF** en su Name Tag.

## Arquitectura

```
Usuarios ─HTTP:80─▶ ALB-CAAF ──▶ ASG-CAAF (EC2 Apache+PHP, subredes públicas 1a/1b)
                                      │ MySQL :3306
                                      ▼
                         RDS MySQL db-app-caaf (Multi-AZ, subredes privadas 1a/1b)
                         S3 (sufijo CAAF): recursos estáticos
```

| Capa | Recurso (Name Tag) | Detalle |
|---|---|---|
| Red | VPC, Subnet-Priv-1a-CAAF (10.0.1.0/24), Subnet-Priv-1b-CAAF (10.0.2.0/24) | 2 AZ, subredes públicas y privadas |
| Balanceo | ALB-CAAF | Internet-facing, listener HTTP 80 |
| Cómputo | LT-CAAF / ASG-CAAF / EC2-CAAF | t3.micro, Amazon Linux 2023, 2 AZ |
| Datos | db-app-caaf, db-subnet-group-caaf | MySQL, db.t3.micro, Multi-AZ, privada |
| Almacenamiento | Bucket S3 (CAAF) | Recursos estáticos |
| Seguridad | SG-ALB-CAAF → SG-EC2-CAAF → SG-RDS-CAAF | Menor privilegio, encadenados |

El diagrama completo y las capturas están en el **Informe Técnico (PDF)** entregado en AVA.

## Contenido del repositorio

```
app/                 Aplicación PHP que corre en cada EC2
  index.php          Muestra servidor, estado de RDS y guarda/lista mensajes
  config.php.example Plantilla de configuración (config.php real NO se versiona)
  assets/            CSS y logo (se pueden servir desde S3)
scripts/
  user-data.sh       User Data de la plantilla de lanzamiento LT-CAAF
  init-db.sql        Esquema de la base de datos
  upload-assets-s3.sh Sube assets/ al bucket S3
```

## Despliegue (resumen)

1. Crear VPC, subredes, Internet Gateway y tablas de rutas (2 AZ).
2. Crear los Security Groups: `SG-ALB-CAAF` (HTTP 80 desde Internet), `SG-EC2-CAAF` (HTTP 80 solo desde `SG-ALB-CAAF`), `SG-RDS-CAAF` (3306 solo desde `SG-EC2-CAAF`).
3. Crear `db-subnet-group-caaf` y la instancia RDS MySQL Multi-AZ `db-app-caaf` (no pública).
4. Crear el bucket S3 y subir `app/assets` con `scripts/upload-assets-s3.sh`.
5. Crear la plantilla `LT-CAAF` con el contenido de `scripts/user-data.sh` (completar `REPO_URL`, `DB_HOST`, `DB_PASS`).
6. Crear `ALB-CAAF` + Target Group y `ASG-CAAF` (subredes públicas 1a y 1b, comprobaciones EC2 + ELB, gracia 300 s) asociado al Target Group.
7. Abrir la URL DNS del ALB: la página muestra el servidor que responde y `Conexión a RDS: OK`. Al recargar alterna entre instancias de ambas AZ, con los mismos mensajes (persistencia en RDS).

## Notas de seguridad

- `config.php` (credenciales) se genera en cada instancia y está en `.gitignore`.
- En un entorno productivo la contraseña se guardaría en AWS Secrets Manager / SSM Parameter Store en lugar de User Data.
