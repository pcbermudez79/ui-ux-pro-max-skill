<?php
/**
 * Configuración de conexión a PostgreSQL.
 * Devuelve un arreglo con los parámetros de conexión utilizados
 * por la clase Database.
 */

return [
    'host'     => getenv('DB_HOST') ?: '127.0.0.1',
    'port'     => getenv('DB_PORT') ?: '5432',
    'dbname'   => getenv('DB_NAME') ?: 'reportes',
    'user'     => getenv('DB_USER') ?: 'postgres',
    'password' => getenv('DB_PASS') ?: 'postgres',

    /*
     * Si está en true y la conexión falla, el sistema operará en modo
     * mockup (datos en memoria) para el catálogo de reportes.
     * Útil para entornos de desarrollo o demo sin BD real.
     */
    'allow_mockup' => true,
];
