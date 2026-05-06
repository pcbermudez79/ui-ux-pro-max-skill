<?php
/**
 * execute_reports.php
 * --------------------
 * Script ejecutado por cron (cada 5 minutos sugerido).
 * Procesa las configuraciones activas de e_monitor11 y, según
 * la frecuencia, día y hora configurados, ejecuta el comando de
 * generación definido en e_monitor71, registrando el resultado
 * en e_monitor11_1.
 *
 * Uso:
 *   php /var/www/report-config-app/cron/execute_reports.php
 */

// Asegurar que se ejecute solo desde CLI (no expuesto vía HTTP).
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo 'Acceso denegado.';
    exit(1);
}

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/ReportConfig.php';
require_once __DIR__ . '/../classes/ReportExecutor.php';

$logFile = __DIR__ . '/../logs/report_cron.log';

try {
    $exec = new ReportExecutor(Database::getInstance(), $logFile);
    $resumen = $exec->run();

    $line = sprintf(
        "[%s] Cron ejecutado: evaluadas=%d, ejecutadas=%d, ok=%d, error=%d, omitidas=%d\n",
        date('Y-m-d H:i:s'),
        $resumen['evaluadas'],
        $resumen['ejecutadas'],
        $resumen['ok'],
        $resumen['error'],
        $resumen['omitidas']
    );
    @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    echo $line;
    exit(0);
} catch (Throwable $e) {
    $line = '[' . date('Y-m-d H:i:s') . '] FATAL: ' . $e->getMessage() . PHP_EOL;
    @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    fwrite(STDERR, $line);
    exit(1);
}
