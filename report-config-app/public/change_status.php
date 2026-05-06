<?php
/**
 * Cambia el estado de una configuración (1=activo, 2=inactivo).
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../classes/ReportConfig.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

try {
    current_user_code();
} catch (RuntimeException $e) {
    header('Location: index.php?msg=' . urlencode('Sesión inválida.') . '&type=danger');
    exit;
}

$id     = isset($_POST['id'])     ? (int) $_POST['id']     : 0;
$estado = isset($_POST['estado']) ? (int) $_POST['estado'] : 0;

if ($id <= 0 || !in_array($estado, [ReportConfig::ESTADO_ACTIVO, ReportConfig::ESTADO_INACTIVO], true)) {
    header('Location: index.php?msg=' . urlencode('Datos inválidos.') . '&type=danger');
    exit;
}

try {
    $rc = new ReportConfig();
    $rc->changeStatus($id, $estado);
    $msg = ($estado === ReportConfig::ESTADO_ACTIVO)
        ? 'Configuración activada.'
        : 'Configuración inactivada.';
    header('Location: index.php?msg=' . urlencode($msg) . '&type=success');
    exit;
} catch (Throwable $e) {
    error_log('[change_status] ' . $e->getMessage());
    header('Location: index.php?msg=' . urlencode('Error al cambiar el estado.') . '&type=danger');
    exit;
}
