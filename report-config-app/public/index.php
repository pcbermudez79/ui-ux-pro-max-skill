<?php
/**
 * Pantalla principal: listado de configuraciones de reportes.
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../classes/ReportConfig.php';

$errorMsg = '';
$rows     = [];
$mockup   = false;

try {
    $rc     = new ReportConfig();
    $rows   = $rc->listAll();
    $mockup = Database::getInstance()->isMockup();
} catch (Throwable $e) {
    error_log('[index] ' . $e->getMessage());
    $errorMsg = 'No se pudo cargar el listado.';
}

$flash = isset($_GET['msg']) ? trim($_GET['msg']) : '';
$flashType = isset($_GET['type']) ? $_GET['type'] : 'success';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Configuración de Reportes</title>
    <!-- Bootstrap 3.8 (3.4 es la última 3.x oficial; mantenemos compatibilidad 3.x) -->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
<div class="container">
    <div class="page-header">
        <h2>Configuración Automática de Reportes
            <a href="form_config.php" class="btn btn-primary pull-right">
                <span class="glyphicon glyphicon-plus"></span> Nueva configuración
            </a>
        </h2>
    </div>

    <?php if ($mockup): ?>
        <div class="alert alert-warning">
            <strong>Modo demo:</strong> sin conexión a PostgreSQL. El listado no está disponible,
            pero el formulario opera con datos de ejemplo.
        </div>
    <?php endif; ?>

    <?php if ($errorMsg !== ''): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($errorMsg); ?></div>
    <?php endif; ?>

    <?php if ($flash !== ''): ?>
        <div class="alert alert-<?php echo htmlspecialchars($flashType); ?>">
            <?php echo htmlspecialchars($flash); ?>
        </div>
    <?php endif; ?>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Configuraciones registradas</strong></div>
        <div class="table-responsive">
            <table class="table table-striped table-hover table-condensed">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Reporte</th>
                        <th>Frecuencia</th>
                        <th>Días</th>
                        <th>Hora</th>
                        <th>Fecha registro</th>
                        <th>Usuario</th>
                        <th>Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="9" class="text-center text-muted">Sin registros.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?php echo (int) $r['idmnt_rpt']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($r['codigo_rpt']); ?></strong><br>
                                <small><?php echo htmlspecialchars($r['nombre_rpt'] ?: ''); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars(ReportConfig::labelFrecuencia((int) $r['fregen_rpt'])); ?></td>
                            <td><?php echo htmlspecialchars(ReportConfig::diasLegibles($r['diagen_rpt'])); ?></td>
                            <td><?php echo htmlspecialchars($r['horgen_rpt']); ?></td>
                            <td><?php echo htmlspecialchars($r['fecreg_rpt']); ?></td>
                            <td><?php echo htmlspecialchars($r['cod_usuari']); ?></td>
                            <td>
                                <?php if ((int) $r['codest_rpt'] === ReportConfig::ESTADO_ACTIVO): ?>
                                    <span class="label label-success">Activo</span>
                                <?php else: ?>
                                    <span class="label label-default">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <a class="btn btn-xs btn-info"
                                   href="form_config.php?id=<?php echo (int) $r['idmnt_rpt']; ?>"
                                   title="Editar">
                                    <span class="glyphicon glyphicon-pencil"></span>
                                </a>
                                <?php
                                $isActive = ((int) $r['codest_rpt'] === ReportConfig::ESTADO_ACTIVO);
                                $newSt    = $isActive ? ReportConfig::ESTADO_INACTIVO : ReportConfig::ESTADO_ACTIVO;
                                $btnClass = $isActive ? 'btn-warning' : 'btn-success';
                                $btnIcon  = $isActive ? 'pause'      : 'play';
                                $btnLabel = $isActive ? 'Inactivar'  : 'Activar';
                                ?>
                                <form method="post" action="change_status.php" class="form-inline form-status">
                                    <input type="hidden" name="id"     value="<?php echo (int) $r['idmnt_rpt']; ?>">
                                    <input type="hidden" name="estado" value="<?php echo (int) $newSt; ?>">
                                    <button type="submit"
                                            class="btn btn-xs <?php echo $btnClass; ?>"
                                            data-confirm="¿Confirma <?php echo strtolower($btnLabel); ?> esta configuración?">
                                        <span class="glyphicon glyphicon-<?php echo $btnIcon; ?>"></span>
                                        <?php echo $btnLabel; ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <p class="text-muted small">
        Usuario sesión: <code><?php echo htmlspecialchars($_SESSION['tcod_usuari']); ?></code>
    </p>
</div>

<script src="https://code.jquery.com/jquery-1.12.4.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
<script src="assets/js/report_config.js"></script>
</body>
</html>
