<?php
/**
 * Clase ReportConfig
 * ------------------
 * Encapsula las operaciones CRUD sobre la tabla e_monitor11
 * (configuración de generación automática de reportes).
 */

require_once __DIR__ . '/Database.php';

class ReportConfig
{
    /** Frecuencias soportadas */
    const FREQ_DIARIA    = 1;
    const FREQ_SEMANAL   = 2;
    const FREQ_QUINCENAL = 3;
    const FREQ_MENSUAL   = 4;

    /** Estados */
    const ESTADO_ACTIVO   = 1;
    const ESTADO_INACTIVO = 2;

    /** Códigos de día válidos */
    public static $DIAS_VALIDOS = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];

    /** @var Database */
    private $db;

    public function __construct(Database $db = null)
    {
        $this->db = $db ?: Database::getInstance();
    }

    /**
     * Catálogo de reportes disponibles. Si no hay BD usa mockup.
     *
     * @return array
     */
    public function listAvailableReports()
    {
        if ($this->db->isMockup()) {
            return [
                ['codigo_rpt' => 'RPT001', 'nombre_rpt' => 'Reporte de Producción'],
                ['codigo_rpt' => 'RPT002', 'nombre_rpt' => 'Reporte de Facturación'],
                ['codigo_rpt' => 'RPT003', 'nombre_rpt' => 'Reporte de Usuarios'],
            ];
        }

        return $this->db->fetchAll(
            'SELECT codigo_rpt, nombre_rpt FROM e_monitor71 ORDER BY nombre_rpt ASC'
        );
    }

    /**
     * Lista todas las configuraciones registradas (con nombre de reporte).
     *
     * @return array
     */
    public function listAll()
    {
        if ($this->db->isMockup()) {
            return [];
        }

        $sql = 'SELECT c.idmnt_rpt, c.codigo_rpt, r.nombre_rpt,
                       c.fregen_rpt, c.diagen_rpt, c.horgen_rpt,
                       c.fecreg_rpt, c.codest_rpt, c.cod_usuari
                  FROM e_monitor11 c
                  LEFT JOIN e_monitor71 r ON r.codigo_rpt = c.codigo_rpt
                 ORDER BY c.idmnt_rpt DESC';
        return $this->db->fetchAll($sql);
    }

    /**
     * Obtiene una configuración por id.
     *
     * @param int $id
     * @return array|null
     */
    public function findById($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchRow(
            'SELECT * FROM e_monitor11 WHERE idmnt_rpt = $1',
            [$id]
        );
    }

    /**
     * Inserta una nueva configuración.
     *
     * @param array $data ['codigo_rpt','fregen_rpt','diagen_rpt','horgen_rpt','cod_usuari']
     * @return int idmnt_rpt insertado
     */
    public function create(array $data)
    {
        $sql = "INSERT INTO e_monitor11
                 (idmnt_rpt, codigo_rpt, fregen_rpt, diagen_rpt, horgen_rpt,
                  fecreg_rpt, codest_rpt, cod_usuari)
                VALUES
                 (nextval('seq_e_monitor11_idmnt_rpt'), \$1, \$2, \$3, \$4,
                  now(), \$5, \$6)
                RETURNING idmnt_rpt";

        $r = $this->db->query($sql, [
            $data['codigo_rpt'],
            (int) $data['fregen_rpt'],
            $data['diagen_rpt'] !== '' ? $data['diagen_rpt'] : null,
            $data['horgen_rpt'],
            self::ESTADO_ACTIVO,
            $data['cod_usuari'],
        ]);
        $row = pg_fetch_assoc($r);
        return (int) $row['idmnt_rpt'];
    }

    /**
     * Actualiza una configuración existente.
     *
     * @param int   $id
     * @param array $data
     * @return bool
     */
    public function update($id, array $data)
    {
        $sql = 'UPDATE e_monitor11
                   SET codigo_rpt = $1,
                       fregen_rpt = $2,
                       diagen_rpt = $3,
                       horgen_rpt = $4
                 WHERE idmnt_rpt = $5';
        $this->db->query($sql, [
            $data['codigo_rpt'],
            (int) $data['fregen_rpt'],
            $data['diagen_rpt'] !== '' ? $data['diagen_rpt'] : null,
            $data['horgen_rpt'],
            (int) $id,
        ]);
        return true;
    }

    /**
     * Cambia el estado (1=activo, 2=inactivo).
     *
     * @param int $id
     * @param int $estado
     * @return bool
     */
    public function changeStatus($id, $estado)
    {
        $estado = (int) $estado;
        if (!in_array($estado, [self::ESTADO_ACTIVO, self::ESTADO_INACTIVO], true)) {
            throw new InvalidArgumentException('Estado inválido.');
        }
        $this->db->query(
            'UPDATE e_monitor11 SET codest_rpt = $1 WHERE idmnt_rpt = $2',
            [$estado, (int) $id]
        );
        return true;
    }

    // -------------------------------------------------------------------
    // Validaciones de dominio (compartidas frontend/backend conceptual)
    // -------------------------------------------------------------------

    /**
     * Valida los datos provenientes del formulario.
     *
     * @param array $input
     * @return array Lista de errores (vacía si todo OK).
     */
    public static function validate(array $input)
    {
        $errors = [];

        $codigo = isset($input['codigo_rpt']) ? trim($input['codigo_rpt']) : '';
        if ($codigo === '') {
            $errors[] = 'Debe seleccionar un reporte.';
        }

        $freq = isset($input['fregen_rpt']) ? (int) $input['fregen_rpt'] : 0;
        if (!in_array($freq, [1, 2, 3, 4], true)) {
            $errors[] = 'Frecuencia inválida.';
        }

        $hora = isset($input['horgen_rpt']) ? trim($input['horgen_rpt']) : '';
        if (!preg_match('/^\d{2}:\d{2}$/', $hora)) {
            $errors[] = 'Hora inválida.';
        } else {
            list($hh, $mm) = explode(':', $hora);
            $hh = (int) $hh;
            $mm = (int) $mm;
            if ($hh < 6 || $hh > 12 || ($hh === 12 && $mm > 0) || $mm < 0 || $mm > 59) {
                $errors[] = 'La hora debe estar entre 06:00 y 12:00.';
            }
        }

        $dias = isset($input['diagen_rpt']) ? trim($input['diagen_rpt']) : '';

        if ($freq === self::FREQ_DIARIA) {
            if ($dias === '') {
                $errors[] = 'Debe seleccionar al menos un día.';
            } else {
                $items = array_filter(array_map('trim', explode(';', $dias)));
                foreach ($items as $d) {
                    if (!in_array($d, self::$DIAS_VALIDOS, true)) {
                        $errors[] = 'Códigos de días inválidos.';
                        break;
                    }
                }
                // Domingo no se permite en frecuencia diaria automática.
                if (in_array('D', $items, true)) {
                    $errors[] = 'No se permite configurar el domingo.';
                }
            }
        } elseif ($freq === self::FREQ_SEMANAL) {
            if ($dias === '' || !in_array($dias, self::$DIAS_VALIDOS, true)) {
                $errors[] = 'Debe seleccionar un día válido para frecuencia semanal.';
            }
            if ($dias === 'D') {
                $errors[] = 'No se permite configurar el domingo.';
            }
        } elseif ($freq === self::FREQ_QUINCENAL || $freq === self::FREQ_MENSUAL) {
            // No se permiten días en estas frecuencias.
            // Se ignora cualquier valor recibido.
        }

        return $errors;
    }

    /**
     * Normaliza el campo diagen_rpt según la frecuencia.
     *
     * @param int    $freq
     * @param string $dias
     * @return string
     */
    public static function normalizeDays($freq, $dias)
    {
        $freq = (int) $freq;
        $dias = trim((string) $dias);
        if ($freq === self::FREQ_QUINCENAL || $freq === self::FREQ_MENSUAL) {
            return '';
        }
        if ($freq === self::FREQ_SEMANAL) {
            return $dias; // un solo día
        }
        // Diaria: limpiar y reordenar
        $items = array_filter(array_map('trim', explode(';', $dias)));
        $items = array_values(array_unique($items));
        $orden = self::$DIAS_VALIDOS;
        usort($items, function ($a, $b) use ($orden) {
            return array_search($a, $orden, true) - array_search($b, $orden, true);
        });
        return implode(';', $items);
    }

    /**
     * Etiqueta legible para frecuencia.
     */
    public static function labelFrecuencia($f)
    {
        $map = [1 => 'Diaria', 2 => 'Semanal', 3 => 'Quincenal', 4 => 'Mensual'];
        return isset($map[$f]) ? $map[$f] : '';
    }

    /**
     * Etiqueta legible para estado.
     */
    public static function labelEstado($e)
    {
        return ((int) $e === self::ESTADO_ACTIVO) ? 'Activo' : 'Inactivo';
    }

    /**
     * Convierte L;M;X... a "Lunes, Martes, ..."
     */
    public static function diasLegibles($dias)
    {
        $map = [
            'L' => 'Lunes', 'M' => 'Martes', 'X' => 'Miércoles', 'J' => 'Jueves',
            'V' => 'Viernes', 'S' => 'Sábado', 'D' => 'Domingo'
        ];
        $items = array_filter(array_map('trim', explode(';', (string) $dias)));
        $out = [];
        foreach ($items as $d) {
            if (isset($map[$d])) {
                $out[] = $map[$d];
            }
        }
        return implode(', ', $out);
    }
}
