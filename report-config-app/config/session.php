<?php
/**
 * Inicialización y validación de la sesión de usuario.
 * Toda página o endpoint que requiera autenticación debe incluir
 * este archivo antes de cualquier salida.
 */

if (session_status() === PHP_SESSION_NONE) {
    // Configuración de cookies de sesión más segura.
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    session_start();
}

/*
 * En entornos productivos $_SESSION["tcod_usuari"] debe poblarse desde
 * el flujo de login. Para fines de desarrollo se permite definir un
 * usuario por defecto si no existe sesión.
 */
if (!isset($_SESSION['tcod_usuari']) || $_SESSION['tcod_usuari'] === '') {
    // Cambiar/eliminar esta línea cuando exista el módulo de login real.
    $_SESSION['tcod_usuari'] = 'ADMIN';
}

/**
 * Devuelve el código de usuario actual.
 * Lanza excepción si la sesión no es válida.
 *
 * @return string
 * @throws RuntimeException
 */
function current_user_code()
{
    if (!isset($_SESSION['tcod_usuari']) || trim($_SESSION['tcod_usuari']) === '') {
        throw new RuntimeException('Sesión inválida o expirada.');
    }
    return $_SESSION['tcod_usuari'];
}
