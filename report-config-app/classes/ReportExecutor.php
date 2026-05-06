<?php
/**
 * Clase ReportExecutor
 * --------------------
 * Encargada de evaluar cuándo se debe ejecutar una configuración
 * de reporte y de invocar el comando correspondiente registrando
 * la bitácora en e_monitor11_1.
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/ReportConfig.php';

class ReportExecutor
{
    /** Tolerancia en minutos sobre la hora configurada. */
    const TOLERANCIA_MIN = 5;

    /** @var Database */
    private $db;

    /** @var string ruta del log */
    private $logPath;

    public function __construct(Database $db = null, $logPath = null)
    {
        $this->db = $db ?: Database::getInstance();
        $this->logPath = $logPath ?: (__DIR__ . '/../logs/report_cron.log');
    }

    /**
     * Ejecuta el ciclo: lee configuraciones activas, evalúa y procesa.
     *
     * @return array resumen [evaluadas, ejecutadas, ok, error, omitidas]
     */
    public function run()
    {
        $resumen = ['evaluadas' => 0, 'ejecutadas' => 0, 'ok' => 0, 'error' => 0, 'omitidas' => 0];

        if ($this->db->isMockup()) {
            $this->log('Modo mockup: no se puede ejecutar cron sin BD.');
            return $resumen;
        }

        $sql = "SELECT c.*, r.cmdexe_rpt, r.nombre_rpt
                  FROM e_monitor11 c
                  JOIN e_monitor71 r ON r.codigo_rpt = c.codigo_rpt
                 WHERE c.codest_rpt = 1";
        $configs = $this->db->fetchAll($sql);
        $resumen['evaluadas'] = count($configs);

        foreach ($configs as $cfg) {
            if (!$this->shouldRun($cfg)) {
                $resumen['omitidas']++;
                continue;
            }
            if ($this->isAlreadyExecutedToday($cfg)) {
                $this->log("Omitido (duplicado) idmnt_rpt={$cfg['idmnt_rpt']}");
                $resumen['omitidas']++;
                continue;
            }

            $resumen['ejecutadas']++;
            $resp = $this->executeCommand($cfg['cmdexe_rpt']);
            $parsed = $this->parseResponse($resp);
            $this->saveLog((int) $cfg['idmnt_rpt'], $parsed);

            if ($parsed['stagen_rpt'] === 1) {
                $resumen['ok']++;
                $this->log("OK idmnt_rpt={$cfg['idmnt_rpt']} ruta={$parsed['rutgen_rpt']}");
            } else {
                $resumen['error']++;
                $this->log("ERROR idmnt_rpt={$cfg['idmnt_rpt']} obs={$parsed['obsgen_rpt']}");
            }
        }

        return $resumen;
    }

    /**
     * Determina si una configuración debe ejecutarse "ahora".
     *
     * @param array $cfg
     * @return bool
     */
    public function shouldRun(array $cfg)
    {
        $freq = (int) $cfg['fregen_rpt'];
        $hora = $cfg['horgen_rpt'];
        $dias = isset($cfg['diagen_rpt']) ? (string) $cfg['diagen_rpt'] : '';

        if (!$this->matchesHour($hora)) {
            return false;
        }

        $hoy        = (int) date('N'); // 1=Lun ... 7=Dom
        $codigoHoy  = $this->dayCodeFromN($hoy);

        // Domingo nunca dispara ejecución automática.
        if ($codigoHoy === 'D') {
            return false;
        }

        switch ($freq) {
            case ReportConfig::FREQ_DIARIA:
                $items = array_filter(array_map('trim', explode(';', $dias)));
                return in_array($codigoHoy, $items, true);

            case ReportConfig::FREQ_SEMANAL:
                return trim($dias) === $codigoHoy;

            case ReportConfig::FREQ_QUINCENAL:
                $diaMes  = (int) date('j');
                $ultimo  = (int) date('t');
                return ($diaMes === 15 || $diaMes === $ultimo);

            case ReportConfig::FREQ_MENSUAL:
                $diaMes = (int) date('j');
                $ultimo = (int) date('t');
                return $diaMes === $ultimo;
        }
        return false;
    }

    /**
     * Compara la hora configurada con la hora actual usando tolerancia.
     *
     * @param string $horaConfig HH:MM
     * @return bool
     */
    private function matchesHour($horaConfig)
    {
        if (!preg_match('/^(\d{2}):(\d{2})$/', $horaConfig, $m)) {
            return false;
        }
        $minutosCfg = ((int) $m[1]) * 60 + (int) $m[2];
        $minutosNow = ((int) date('H')) * 60 + (int) date('i');
        return abs($minutosNow - $minutosCfg) <= self::TOLERANCIA_MIN;
    }

    /**
     * Verifica si ya existe una ejecución para esta configuración hoy
     * dentro del rango de tolerancia.
     *
     * @param array $cfg
     * @return bool
     */
    public function isAlreadyExecutedToday(array $cfg)
    {
        $sql = "SELECT COUNT(*) AS c
                  FROM e_monitor11_1
                 WHERE idmnt_rpt = $1
                   AND fecgen_rpt::date = CURRENT_DATE
                   AND ABS(EXTRACT(EPOCH FROM (fecgen_rpt - (CURRENT_DATE + $2::time))) / 60) <= $3";
        $row = $this->db->fetchRow($sql, [
            (int) $cfg['idmnt_rpt'],
            $cfg['horgen_rpt'],
            self::TOLERANCIA_MIN,
        ]);
        return $row && (int) $row['c'] > 0;
    }

    /**
     * Ejecuta el comando shell de forma controlada.
     *
     * @param string $cmd
     * @return string respuesta cruda
     */
    public function executeCommand($cmd)
    {
        $cmd = trim((string) $cmd);
        if ($cmd === '') {
            return 'ERROR|Comando vacío';
        }
        // Sólo se permiten comandos provenientes de la BD (e_monitor71).
        // 2>&1 para capturar también stderr.
        $output = @shell_exec($cmd . ' 2>&1');
        if ($output === null) {
            return 'ERROR|No se obtuvo respuesta del comando';
        }
        return trim($output);
    }

    /**
     * Parsea la respuesta del comando con formato OK|... o ERROR|...
     *
     * @param string $resp
     * @return array ['stagen_rpt','rutgen_rpt','obsgen_rpt']
     */
    public function parseResponse($resp)
    {
        $resp = trim((string) $resp);
        if ($resp === '' || strpos($resp, '|') === false) {
            return [
                'stagen_rpt' => 2,
                'rutgen_rpt' => null,
                'obsgen_rpt' => 'Respuesta inválida del comando de generación',
            ];
        }
        list($estado, $detalle) = array_map('trim', explode('|', $resp, 2));
        $estado = strtoupper($estado);

        if ($estado === 'OK') {
            return [
                'stagen_rpt' => 1,
                'rutgen_rpt' => $detalle !== '' ? $detalle : null,
                'obsgen_rpt' => 'Generado correctamente',
            ];
        }
        if ($estado === 'ERROR') {
            return [
                'stagen_rpt' => 2,
                'rutgen_rpt' => null,
                'obsgen_rpt' => $detalle !== '' ? $detalle : 'Error no especificado',
            ];
        }
        return [
            'stagen_rpt' => 2,
            'rutgen_rpt' => null,
            'obsgen_rpt' => 'Respuesta inválida del comando de generación',
        ];
    }

    /**
     * Inserta el resultado en la bitácora e_monitor11_1.
     *
     * @param int   $idmnt
     * @param array $parsed
     */
    public function saveLog($idmnt, array $parsed)
    {
        $sql = "INSERT INTO e_monitor11_1
                 (idgen, idmnt_rpt, fecgen_rpt, rutgen_rpt, stagen_rpt, obsgen_rpt)
                VALUES
                 (nextval('seq_e_monitor11_1_idgen'), \$1, now(), \$2, \$3, \$4)";
        $this->db->query($sql, [
            $idmnt,
            $parsed['rutgen_rpt'],
            $parsed['stagen_rpt'],
            $parsed['obsgen_rpt'],
        ]);
    }

    /**
     * Convierte el número ISO de día a código de letra usado por la app.
     *
     * @param int $n 1=Lun ... 7=Dom
     * @return string
     */
    private function dayCodeFromN($n)
    {
        $map = [1 => 'L', 2 => 'M', 3 => 'X', 4 => 'J', 5 => 'V', 6 => 'S', 7 => 'D'];
        return isset($map[$n]) ? $map[$n] : '';
    }

    /**
     * Escribe en el log de cron.
     */
    private function log($msg)
    {
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
        @file_put_contents($this->logPath, $line, FILE_APPEND | LOCK_EX);
    }
}
