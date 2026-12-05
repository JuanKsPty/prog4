<?php
// CU-14 y CU-15 Cola de preparación (tablet): se refresca sola cada 10 s desde vistas/api/cola.php
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_CAJERO, ROL_BARISTA, ROL_DUENO]);

// El Cajero solo mira la cola; Barista y Dueño cambian el estado
$puede_cambiar = tiene_rol([ROL_BARISTA, ROL_DUENO]);
$textos_js = [
    'empezar' => t('cola.empezar'), 'listo' => t('cola.marcar_listo'), 'app' => t('cola.app'),
    'carro' => t('cola.carro'), 'minutos' => t('cola.minutos'), 'vacia' => t('cola.vacia'),
    'reventa' => t('cola.reventa'), 'canje' => t('cola.canje'), 'error' => t('cola.error_red'),
    'listos' => t('cola.listos'), 'actualizado' => t('cola.actualizado'),
];

$titulo = t('menu.cola');
$seccion = 'cola';
$tablet = true;
$scripts = ['assets/js/refresco.js'];
require __DIR__ . '/../php/header.php';
?>
<script type="application/json" id="textos"><?= json_encode($textos_js, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

<div class="cola-encabezado">
  <h1><?= e(t('menu.cola')) ?></h1>
  <div class="cola-resumen">
    <a class="boton boton-chico" href="<?= e(url('vistas/pedidos/index.php')) ?>" id="cola-listos"><?= e(t('cola.listos', ['n' => '…'])) ?></a>
    <span class="cola-actualizado" id="cola-hora" aria-live="polite"></span>
  </div>
</div>

<div class="cola" id="cola"
     data-api="<?= e(url('vistas/api/cola.php')) ?>"
     data-accion="<?= e(url('vistas/pedidos/cambiar_estado_post.php')) ?>"
     data-csrf="<?= e(csrf_token()) ?>"
     data-puede-cambiar="<?= $puede_cambiar ? '1' : '0' ?>">
  <p class="vacio cola-vacia"><?= e(t('cola.cargando')) ?></p>
</div>
<?php require __DIR__ . '/../php/footer.php'; ?>
