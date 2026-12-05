<?php
// Elimina un usuario (solo POST) con sp_eliminar_usuario, que protege a admin
// y a quien hace la solicitud. Sus ventas se conservan con el usuario en NULL.
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_DUENO]);
solo_post();

$id = (int) ($_POST['id_usuario'] ?? 0);
$objetivo = consultar_uno('SELECT username FROM usuario WHERE id_usuario = ?', [$id]);
if (!$objetivo) {
    flash('error', t('usuarios.no_existe'));
} else {
    try {
        consultar('CALL sp_eliminar_usuario(?, ?)', [$id, id_usuario_actual()]);
        flash('exito', t('usuarios.eliminado', ['usuario' => $objetivo['username']]));
    } catch (mysqli_sql_exception $e) {
        flash('error', mensaje_error_bd($e));
    }
}
redirigir(ruta_volver('vistas/usuarios/index.php'));
