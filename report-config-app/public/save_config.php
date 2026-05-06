<?php
/**
 * Guarda (insert/update) una configuración de reporte.
 * Realiza validación backend completa.
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../classes/ReportConfig.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

try {
    $usuario = current_user_code();
} catch (RuntimeException $e) {
    header('Location: index.php?msg=' . urlencode('Sesión inválida.') . '&type=danger');
    exit;
}

// Recolección
$idmnt   = isset($_POST['idmnt_rpt']) ? (int) $_POST['idmnt_rpt'] : 0;
$codigo  = isset($_POST['codigo_rpt']) ? trim($_POST['codigo_rpt']) : '';
$freq    = isset($_POST['fregen_rpt']) ? (int) $_POST['fregen_rpt'] : 0;
$hora    = isset($_POST['horgen_rpt']) ? trim($_POST['horgen_rpt']) : '';

// Construcción de diagen_rpt según frecuencia
$dias = '';
if ($freq === ReportConfig::FREQ_DIARIA) {
    $sel = isset($_POST['dias_diaria']) && is_array($_POST['dias_diaria']) ? $_POST['dias_diaria'] : [];
    $sel = array_filter(array_map('trim', $sel));
    // sanitizar a códigos válidos (excluyendo D)
    $sel = array_values(array_intersect($sel, ['L', 'M', 'X', 'J', 'V', 'S']));
    $dias = ReportConfig::normalizeDays(ReportConfig::FREQ_DIARIA, implode(';', $sel));
} elseif ($freq === ReportConfig::FREQ_SEMANAL) {
    $dia = isset($_POST['dia_semanal']) ? trim($_POST['dia_semanal']) : '';
    $dias = ReportConfig::normalizeDays(ReportConfig::FREQ_SEMANAL, $dia);
} else {
    $dias = '';
}

$input = [
    'codigo_rpt' => $codigo,
    'fregen_rpt' => $freq,
    'diagen_rpt' => $dias,
    'horgen_rpt' => $hora,
];

$errors = ReportConfig::validate($input);

if (!empty($errors)) {
    // Reenviar al formulario con mensajes y datos
    $_SESSION['form_errors'] = $errors;
    $_SESSION['form_old']    = $input;
    $back = 'form_config.php' . ($idmnt > 0 ? '?id=' . $idmnt : '');
    header('Location: ' . $back);
    exit;
}

try {
    $rc = new ReportConfig();

    if ($idmnt > 0) {
        $rc->update($idmnt, $input);
        $msg = 'Configuración actualizada correctamente.';
    } else {
        $input['cod_usuari'] = $usuario;
        $newId = $rc->create($input);
        $msg = 'Configuración creada (ID ' . $newId . ').';
    }

    header('Location: index.php?msg=' . urlencode($msg) . '&type=success');
    exit;
} catch (Throwable $e) {
    error_log('[save_config] ' . $e->getMessage());
    header('Location: index.php?msg=' . urlencode('Ocurrió un error al guardar.') . '&type=danger');
    exit;
}
