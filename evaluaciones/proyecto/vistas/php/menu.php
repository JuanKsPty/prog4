<?php
// Menú lateral: cada rol ve solo sus secciones (el servidor valida el rol en cada página)

$secciones_menu = [
    'menu' => ['vistas/cliente/menu.php', [ROL_CLIENTE], '<path d="M5 8h12v5a6 6 0 0 1-6 6h0a6 6 0 0 1-6-6V8Z"/><path d="M17 9h1.5a2.5 2.5 0 0 1 0 5H17"/><path d="M8 3v2M11 3v2M14 3v2"/>'],
    'mis_pedidos' => ['vistas/cliente/mis-pedidos.php', [ROL_CLIENTE], '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9 8h6M9 12h6"/>'],
    'mis_puntos' => ['vistas/cliente/mis-puntos.php', [ROL_CLIENTE], '<circle cx="12" cy="12" r="8"/><path d="m12 7.5 1.4 2.9 3.1.4-2.3 2.2.6 3.1-2.8-1.5-2.8 1.5.6-3.1-2.3-2.2 3.1-.4L12 7.5Z"/>'],
    'panel' => ['vistas/panel/index.php', [ROL_DUENO], '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>'],
    'nueva_venta' => ['vistas/caja/nueva-venta.php', [ROL_CAJERO, ROL_DUENO], '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M12 8v8M8 12h8"/>'],
    'cola' => ['vistas/barra/cola.php', [ROL_CAJERO, ROL_BARISTA, ROL_DUENO], '<path d="M4 6h16M4 12h16M4 18h10"/>'],
    'pedidos' => ['vistas/pedidos/index.php', [ROL_CAJERO, ROL_BARISTA, ROL_DUENO], '<path d="M5 8h14l-1 12H6L5 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>'],
    'productos' => ['vistas/productos/index.php', [ROL_ENCARGADO, ROL_DUENO], '<path d="M3 12V4h8l10 10-8 8L3 12Z"/><circle cx="7.5" cy="8.5" r="1.5"/>'],
    'inventario' => ['vistas/inventario/index.php', [ROL_BARISTA, ROL_ENCARGADO, ROL_DUENO], '<path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="M3 7v10l9 4 9-4V7M12 11v10"/>'],
    'recompensas' => ['vistas/recompensas/index.php', [ROL_DUENO], '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v8h14v-8M12 8v12M12 8c-2-4-6-4-6-1s6 1 6 1Zm0 0c2-4 6-4 6-1s-6 1-6 1Z"/>'],
    'usuarios' => ['vistas/usuarios/index.php', [ROL_DUENO], '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6.5 6.5 0 0 1 3.5 6"/>'],
];
// Mi perfil no va en la lista: se abre con el engranaje del usuario, al pie del menú
$en_perfil = ($seccion ?? '') === 'perfil';
$iniciales = mb_strtoupper(mb_substr($USUARIO['nombre'], 0, 1) . mb_substr($USUARIO['apellido'], 0, 1));
?>
<nav class="menu" id="menu" aria-label="<?= e(t('menu.titulo')) ?>">
  <ul>
    <?php foreach ($secciones_menu as $clave => [$ruta, $roles, $icono]): ?>
      <?php if (!tiene_rol($roles)) continue; ?>
      <li>
        <a href="<?= e(url($ruta)) ?>" class="<?= ($seccion ?? '') === $clave ? 'activo' : '' ?>"
           title="<?= e(t('menu.' . $clave)) ?>" <?= ($seccion ?? '') === $clave ? 'aria-current="page"' : '' ?>>
          <svg class="icono" viewBox="0 0 24 24" aria-hidden="true"><?= $icono ?></svg>
          <span><?= e(t('menu.' . $clave)) ?></span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
  <div class="menu-usuario<?= $en_perfil ? ' activo' : '' ?>">
    <span class="menu-usuario-avatar" aria-hidden="true"><?= e($iniciales) ?></span>
    <div class="menu-usuario-datos">
      <span class="menu-usuario-nombre"><?= e($USUARIO['nombre'] . ' ' . $USUARIO['apellido']) ?></span>
      <span class="menu-usuario-rol"><?= e(nombre_rol($USUARIO['rol'])) ?></span>
    </div>
    <a href="<?= e(url('vistas/perfil/index.php')) ?>" class="menu-usuario-ajustes<?= $en_perfil ? ' activo' : '' ?>"
       title="<?= e(t('menu.perfil')) ?>" aria-label="<?= e(t('menu.perfil')) ?>" <?= $en_perfil ? 'aria-current="page"' : '' ?>>
      <svg class="icono" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1.08-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
    </a>
  </div>
</nav>
