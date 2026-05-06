<?php
/**
 * Clase Database
 * --------------
 * Encapsula la conexión a PostgreSQL usando funciones nativas
 * (pg_connect, pg_query_params). Se usa como singleton.
 */

class Database
{
    /** @var Database|null */
    private static $instance = null;

    /** @var resource|false */
    private $connection;

    /** @var array */
    private $config;

    /** @var bool indica si se trabaja en modo mockup (sin BD real) */
    private $mockup = false;

    /**
     * Constructor privado: usar Database::getInstance().
     */
    private function __construct(array $config)
    {
        $this->config = $config;

        $dsn = sprintf(
            "host=%s port=%s dbname=%s user=%s password=%s",
            $config['host'],
            $config['port'],
            $config['dbname'],
            $config['user'],
            $config['password']
        );

        // Suprimimos el warning para gestionar el error nosotros mismos.
        $this->connection = @pg_connect($dsn);

        if ($this->connection === false) {
            if (!empty($config['allow_mockup'])) {
                $this->mockup = true;
                error_log('[Database] Conexión PostgreSQL no disponible. Modo mockup activo.');
            } else {
                throw new RuntimeException('No se pudo conectar a la base de datos.');
            }
        }
    }

    /**
     * Devuelve la instancia única de la conexión.
     *
     * @return Database
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            $config = require __DIR__ . '/../config/database.php';
            self::$instance = new self($config);
        }
        return self::$instance;
    }

    /**
     * @return bool
     */
    public function isMockup()
    {
        return $this->mockup;
    }

    /**
     * Ejecuta una consulta parametrizada.
     *
     * @param string $sql
     * @param array  $params
     * @return resource|false
     * @throws RuntimeException
     */
    public function query($sql, array $params = [])
    {
        if ($this->mockup) {
            throw new RuntimeException('Operación no soportada en modo mockup.');
        }

        $result = @pg_query_params($this->connection, $sql, $params);
        if ($result === false) {
            $msg = pg_last_error($this->connection);
            error_log('[Database] Error SQL: ' . $msg . ' | SQL: ' . $sql);
            throw new RuntimeException('Error al ejecutar la consulta.');
        }
        return $result;
    }

    /**
     * Devuelve todas las filas como arreglo asociativo.
     *
     * @param string $sql
     * @param array  $params
     * @return array
     */
    public function fetchAll($sql, array $params = [])
    {
        $r = $this->query($sql, $params);
        $rows = pg_fetch_all($r);
        return $rows === false ? [] : $rows;
    }

    /**
     * Devuelve la primera fila o null.
     *
     * @param string $sql
     * @param array  $params
     * @return array|null
     */
    public function fetchRow($sql, array $params = [])
    {
        $r = $this->query($sql, $params);
        $row = pg_fetch_assoc($r);
        return $row === false ? null : $row;
    }

    /**
     * Devuelve un solo escalar (primera columna de la primera fila).
     *
     * @param string $sql
     * @param array  $params
     * @return mixed|null
     */
    public function fetchScalar($sql, array $params = [])
    {
        $row = $this->fetchRow($sql, $params);
        if ($row === null) {
            return null;
        }
        return reset($row);
    }

    /**
     * Devuelve la conexión nativa (uso interno).
     *
     * @return resource|false
     */
    public function getConnection()
    {
        return $this->connection;
    }

    public function __destruct()
    {
        if ($this->connection && !$this->mockup) {
            @pg_close($this->connection);
        }
    }
}
