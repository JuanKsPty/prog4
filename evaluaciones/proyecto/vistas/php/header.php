<?php
// Barra superior: logo, sección, selector ES/EN y Salir (el usuario va al pie del menú).
// Variables que puede fijar la página: $titulo, $seccion, $tablet (Nueva venta), $extra_head
$con_sesion = isset($USUARIO);
$tablet = $tablet ?? false;
$titulo = $titulo ?? '';
$clases_body = [$con_sesion ? 'con-sesion' : 'publica'];
if ($tablet) {
    $clases_body[] = 'modo-tablet';
}
$ruta_actual = ltrim(substr($_SERVER['SCRIPT_NAME'] ?? '', strlen(URL_BASE)), '/');
$consulta = $_SERVER['QUERY_STRING'] ?? '';
?>
<!DOCTYPE html>
<html lang="<?= e(idioma_actual()) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo !== '' ? $titulo . ' · Bajareque' : 'Bajareque') ?></title>
  <?php if (is_file(RAIZ . '/assets/img/logo/favicon.svg')): ?>
    <link rel="icon" href="<?= e(url('assets/img/logo/favicon.svg')) ?>" type="image/svg+xml">
  <?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/layout.css')) ?>">
  <?php if ($tablet): ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/tablet.css')) ?>">
  <?php endif; ?>
  <?= $extra_head ?? '' ?>
</head>
<body class="<?= e(implode(' ', $clases_body)) ?>">
<?php if ($con_sesion): ?>
  <input type="checkbox" id="menu-abierto" class="menu-abierto" aria-hidden="true" tabindex="-1">
  <?php // En escritorio el menú lateral se puede ocultar; la cookie lo recuerda entre páginas (assets/js/menu.js) ?>
  <input type="checkbox" id="menu-oculto" class="menu-oculto" aria-hidden="true" tabindex="-1"
         data-ruta="<?= e(URL_BASE) ?>" <?= ($_COOKIE['menu_oculto'] ?? '') === '1' ? 'checked' : '' ?>>
<?php endif; ?>
<header class="barra">
  <?php if ($con_sesion): ?>
    <label for="menu-abierto" class="barra-boton boton-menu" title="<?= e(t('menu.abrir')) ?>">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
      <span class="solo-lector"><?= e(t('menu.abrir')) ?></span>
    </label>
    <label for="menu-oculto" class="barra-boton boton-ocultar" title="<?= e(t('menu.ocultar')) ?>">
      <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/></svg>
      <span class="solo-lector"><?= e(t('menu.ocultar')) ?></span>
    </label>
  <?php endif; ?>
  <a class="marca" href="<?= e(url()) ?>"><?= logo_simbolo('oscuro', 28) ?><span>bajareque</span></a>
  <?php if ($titulo !== ''): ?>
    <span class="barra-seccion"><?= e($titulo) ?></span>
  <?php endif; ?>
  <div class="barra-derecha">
    <form class="idiomas" method="post" action="<?= e(url('vistas/php/idioma_post.php')) ?>">
      <?= csrf_campo() ?>
      <input type="hidden" name="volver" value="<?= e($ruta_actual . ($consulta !== '' && !es_post() ? '?' . $consulta : '')) ?>">
      <?php foreach (IDIOMAS as $idioma): ?>
        <button type="submit" name="idioma" value="<?= e($idioma) ?>" class="<?= idioma_actual() === $idioma ? 'activo' : '' ?>"
                lang="<?= e($idioma) ?>" title="<?= e(t('idioma.' . $idioma)) ?>" <?= idioma_actual() === $idioma ? 'aria-pressed="true"' : 'aria-pressed="false"' ?>>
          <?= e(strtoupper($idioma)) ?>
        </button>
      <?php endforeach; ?>
    </form>
    <?php if ($con_sesion): ?>
      <form method="post" action="<?= e(url('vistas/php/salir.php')) ?>">
        <?= csrf_campo() ?>
        <button type="submit" class="barra-boton boton-salir" title="<?= e(t('menu.salir')) ?>">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/></svg>
          <span class="texto-salir"><?= e(t('menu.salir')) ?></span>
        </button>
      </form>
    <?php endif; ?>
  </div>
</header>
<?php if ($con_sesion): ?>
<div class="contenedor">
  <?php require __DIR__ . '/menu.php'; ?>
  <label for="menu-abierto" class="menu-fondo" aria-hidden="true"></label>
  <main class="contenido" id="contenido">
<?php else: ?>
<main class="contenido-publico" id="contenido">
<?php endif; ?>
<?php foreach (flash_tomar() as $aviso): ?>
  <div class="aviso aviso-<?= e($aviso['tipo']) ?>" role="<?= $aviso['tipo'] === 'error' ? 'alert' : 'status' ?>"><?= e($aviso['mensaje']) ?></div>
<?php endforeach; ?>
