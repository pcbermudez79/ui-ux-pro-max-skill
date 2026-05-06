# Reportes - Configuración Automática (PHP + PostgreSQL)

Aplicación web en PHP puro (sin frameworks ni Composer) para administrar configuraciones de generación automática de reportes y un script de cron que las ejecuta.

## Estructura

```
report-config-app/
├── config/
│   ├── database.php
│   └── session.php
├── classes/
│   ├── Database.php
│   ├── ReportConfig.php
│   └── ReportExecutor.php
├── public/
│   ├── index.php
│   ├── form_config.php
│   ├── save_config.php
│   ├── change_status.php
│   └── assets/
│       ├── js/report_config.js
│       └── css/styles.css
├── cron/
│   └── execute_reports.php
├── logs/
│   └── report_cron.log
└── sql/
    └── schema.sql
```

## Requisitos

- PHP 7.4 o superior con extensión `pgsql` habilitada.
- PostgreSQL 11+ (probado con 13/14).
- Servidor web (Apache/Nginx) apuntando a la carpeta `public/` como DocumentRoot.

## Instalación

1. **Base de datos**

   ```bash
   psql -U postgres -d reportes -f sql/schema.sql
   ```

   Esto crea las secuencias y las tablas `e_monitor71`, `e_monitor11` y `e_monitor11_1`, e inserta el catálogo de ejemplo.

2. **Configuración de conexión**

   Editar `config/database.php` o exportar variables de entorno antes de servir:

   ```bash
   export DB_HOST=127.0.0.1
   export DB_PORT=5432
   export DB_NAME=reportes
   export DB_USER=postgres
   export DB_PASS=secret
   ```

   Si no hay BD disponible, la aplicación opera en **modo mockup** para el catálogo de reportes (útil en demos).

3. **Servidor web**

   - Apache: hacer DocumentRoot a `report-config-app/public/`.
   - PHP embebido (desarrollo):

     ```bash
     php -S 0.0.0.0:8080 -t public
     ```

4. **Permisos de log**

   ```bash
   chmod 775 logs
   touch logs/report_cron.log && chmod 664 logs/report_cron.log
   ```

5. **Configurar cron**

   Ejemplo (cada 5 minutos):

   ```cron
   */5 * * * * /usr/bin/php /var/www/report-config-app/cron/execute_reports.php >> /var/www/report-config-app/logs/report_cron.log 2>&1
   ```

## Reglas funcionales

- **Frecuencias**: `1=Diaria`, `2=Semanal`, `3=Quincenal`, `4=Mensual`.
- **Días** (`diagen_rpt`): `L;M;X;J;V;S;D` (D no se permite en automático).
- **Horario permitido**: 06:00 – 12:00, lunes a sábado. Tolerancia ±5 minutos al evaluar la ejecución.
- **Quincenal**: ejecuta los días 15 y último día del mes.
- **Mensual**: ejecuta el último día del mes.
- **Anti-duplicado**: antes de ejecutar verifica `e_monitor11_1` por la misma `idmnt_rpt`, fecha y hora aproximada.

## Formato esperado del comando del reporte

El comando definido en `e_monitor71.cmdexe_rpt` debe imprimir en stdout una sola línea con el formato:

```
OK|/ruta/al/archivo.pdf
```

o, en caso de error:

```
ERROR|Mensaje descriptivo del error
```

Cualquier otra salida se considera respuesta inválida y se registra como error.

## Seguridad

- Consultas parametrizadas con `pg_query_params`.
- Validación frontend (JavaScript) y backend (`ReportConfig::validate`).
- Sanitización de salida con `htmlspecialchars`.
- Comando ejecutable proviene exclusivamente de `e_monitor71` (no editable por el usuario).
- Sesión validada en cada endpoint (`current_user_code`).
- El cron sólo se permite ejecutar desde CLI.
