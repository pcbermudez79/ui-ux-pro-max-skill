<?php
/**
 * Formulario de creación/edición de configuración de reportes.
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../classes/ReportConfig.php';

$rc        = new ReportConfig();
$reports   = $rc->listAvailableReports();

$id        = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$cfg       = null;
$titulo    = 'Nueva configuración';
$diasArr   = [];
$diaSemana = '';

if ($id > 0) {
    $cfg = $rc->findById($id);
    if ($cfg !== null) {
        $titulo = 'Editar configuración #' . (int) $cfg['idmnt_rpt'];
        if ((int) $cfg['fregen_rpt'] === ReportConfig::FREQ_DIARIA) {
            $diasArr = array_filter(array_map('trim', explode(';', (string) $cfg['diagen_rpt'])));
        } elseif ((int) $cfg['fregen_rpt'] === ReportConfig::FREQ_SEMANAL) {
            $diaSemana = trim((string) $cfg['diagen_rpt']);
        }
    }
}

$errors = isset($_SESSION['form_errors']) ? $_SESSION['form_errors'] : [];
$old    = isset($_SESSION['form_old'])    ? $_SESSION['form_old']    : [];
unset($_SESSION['form_errors'], $_SESSION['form_old']);

// Helpers de valores por defecto (priorizan POST recargado > BD > vacío)
$valCodigo = $old['codigo_rpt']  ?? ($cfg['codigo_rpt']  ?? '');
$valFreq   = $old['fregen_rpt']  ?? ($cfg['fregen_rpt']  ?? '');
$valHora   = $old['horgen_rpt']  ?? ($cfg['horgen_rpt']  ?? '');
if (isset($old['diagen_rpt'])) {
    if ((int) $valFreq === ReportConfig::FREQ_DIARIA) {
        $diasArr = array_filter(array_map('trim', explode(';', (string) $old['diagen_rpt'])));
    } elseif ((int) $valFreq === ReportConfig::FREQ_SEMANAL) {
        $diaSemana = $old['diagen_rpt'];
    }
}

$diasOpt = [
    'L' => 'Lunes', 'M' => 'Martes', 'X' => 'Miércoles', 'J' => 'Jueves',
    'V' => 'Viernes', 'S' => 'Sábado', 'D' => 'Domingo',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($titulo); ?></title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
<div class="container">
    <div class="page-header">
        <h2><?php echo htmlspecialchars($titulo); ?>
            <a href="index.php" class="btn btn-default pull-right">
                <span class="glyphicon glyphicon-arrow-left"></span> Volver
            </a>
        </h2>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <strong>Revisa los siguientes errores:</strong>
            <ul class="list-unstyled" style="margin-bottom:0;">
                <?php foreach ($errors as $e): ?>
                    <li>&bull; <?php echo htmlspecialchars($e); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form id="formConfig" method="post" action="save_config.php" class="form-horizontal" novalidate>
        <input type="hidden" name="idmnt_rpt" value="<?php echo (int) $id; ?>">

        <div class="form-group">
            <label class="col-sm-3 control-label" for="codigo_rpt">Reporte <span class="text-danger">*</span></label>
            <div class="col-sm-6">
                <select id="codigo_rpt" name="codigo_rpt" class="form-control" required>
                    <option value="">-- Seleccione --</option>
                    <?php foreach ($reports as $r): ?>
                        <option value="<?php echo htmlspecialchars($r['codigo_rpt']); ?>"
                            <?php echo ($valCodigo === $r['codigo_rpt']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($r['codigo_rpt'] . ' — ' . $r['nombre_rpt']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="col-sm-3 control-label" for="fregen_rpt">Frecuencia <span class="text-danger">*</span></label>
            <div class="col-sm-4">
                <select id="fregen_rpt" name="fregen_rpt" class="form-control" required>
                    <option value="">-- Seleccione --</option>
                    <option value="1" <?php echo ((string) $valFreq === '1') ? 'selected' : ''; ?>>Diaria</option>
                    <option value="2" <?php echo ((string) $valFreq === '2') ? 'selected' : ''; ?>>Semanal</option>
                    <option value="3" <?php echo ((string) $valFreq === '3') ? 'selected' : ''; ?>>Quincenal</option>
                    <option value="4" <?php echo ((string) $valFreq === '4') ? 'selected' : ''; ?>>Mensual</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="col-sm-3 control-label" for="horgen_rpt">Hora de generación <span class="text-danger">*</span></label>
            <div class="col-sm-3">
                <input type="time"
                       id="horgen_rpt"
                       name="horgen_rpt"
                       class="form-control"
                       min="06:00" max="12:00" step="60"
                       value="<?php echo htmlspecialchars($valHora); ?>"
                       required>
                <span class="help-block">Permitido entre 06:00 y 12:00 (Lun–Sáb).</span>
            </div>
        </div>

        <!-- Bloque DIARIA: checkboxes -->
        <div class="form-group" id="grpDiaria" style="display:none;">
            <label class="col-sm-3 control-label">Días</label>
            <div class="col-sm-6">
                <?php foreach ($diasOpt as $cod => $lbl): ?>
                    <label class="checkbox-inline">
                        <input type="checkbox"
                               name="dias_diaria[]"
                               value="<?php echo $cod; ?>"
                               <?php echo in_array($cod, $diasArr, true) ? 'checked' : ''; ?>
                               <?php echo $cod === 'D' ? 'disabled' : ''; ?>>
                        <?php echo $lbl; ?>
                    </label>
                <?php endforeach; ?>
                <p class="help-block">Domingo no se permite para configuración automática.</p>
            </div>
        </div>

        <!-- Bloque SEMANAL: select único -->
        <div class="form-group" id="grpSemanal" style="display:none;">
            <label class="col-sm-3 control-label" for="dia_semanal">Día de la semana</label>
            <div class="col-sm-3">
                <select id="dia_semanal" name="dia_semanal" class="form-control">
                    <option value="">-- Seleccione --</option>
                    <?php foreach ($diasOpt as $cod => $lbl): ?>
                        <?php if ($cod === 'D') continue; /* domingo no permitido */ ?>
                        <option value="<?php echo $cod; ?>"
                            <?php echo $diaSemana === $cod ? 'selected' : ''; ?>>
                            <?php echo $lbl; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group" id="grpInfoSinDias" style="display:none;">
            <div class="col-sm-offset-3 col-sm-6">
                <p class="text-muted">
                    <em>No es necesario seleccionar día. La frecuencia define automáticamente cuándo se ejecutará.</em>
                </p>
            </div>
        </div>

        <div class="form-group">
            <div class="col-sm-offset-3 col-sm-6">
                <button type="submit" class="btn btn-success">
                    <span class="glyphicon glyphicon-floppy-disk"></span> Guardar
                </button>
                <a href="index.php" class="btn btn-default">Cancelar</a>
            </div>
        </div>
    </form>
</div>

<script src="https://code.jquery.com/jquery-1.12.4.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
<script src="assets/js/report_config.js"></script>
</body>
</html>
