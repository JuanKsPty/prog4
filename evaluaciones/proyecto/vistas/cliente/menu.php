<?php
// CU-20 Menú del cliente: catálogo con fotos, opciones, canje con puntos y carrito
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_CLIENTE]);
require __DIR__ . '/../php/pedidos.php';

$catalogo = catalogo();
$saldo = saldo_puntos(id_usuario_actual());
$carrito = $_SESSION['carrito'] ?? [];
$hay_canje = in_array(true, array_map(fn ($l) => !empty($l['canje']), $carrito), true);
$puede_canjear = $saldo >= PUNTOS_CANJE && !$hay_canje;
$unidades = array_sum(array_map(fn ($l) => (int) $l['cantidad'], $carrito));
$activo = consultar_uno(
    "SELECT id_pedido, estado FROM pedido WHERE id_cliente = ? AND estado IN ('recibido', 'en_preparacion', 'listo')
     ORDER BY creado_en DESC LIMIT 1",
    [id_usuario_actual()]
);

$textos_js = [
    'agregar' => t('venta.agregar'), 'actualizar' => t('venta.actualizar'), 'quitar' => t('venta.quitar'),
    'vacio' => t('venta.carrito_vacio'), 'obligatorio' => t('venta.obligatorio'), 'varias' => t('venta.varias'),
    'nota' => t('cliente.nota'), 'nota_ayuda' => t('venta.nota_ayuda'), 'cantidad' => t('comun.cantidad'),
    'menos' => t('venta.menos'), 'mas' => t('venta.mas'), 'editar' => t('comun.editar'),
    'falta_grupo' => t('venta.falta_grupo'), 'incluida' => t('cliente.incluida'),
];

$titulo = t('menu.menu');
$seccion = 'menu';
$scripts = ['assets/js/carrito.js'];
require __DIR__ . '/../php/header.php';
?>
<script type="application/json" id="catalogo"><?= json_encode($catalogo, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="textos"><?= json_encode($textos_js, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

<div class="menu-cliente" data-modo="cliente">
  <div class="encabezado-pagina">
    <div>
      <h1><?= e(t('cliente.hola', ['nombre' => usuario_actual()['nombre']])) ?></h1>
      <p><?= e(t('cliente.menu_ayuda')) ?></p>
    </div>
    <a class="boton boton-principal boton-carrito" href="<?= e(url('vistas/cliente/carrito.php')) ?>">
      <?= e(t('cliente.ver_carrito')) ?> <span class="contador"><?= e($unidades) ?></span>
    </a>
  </div>

  <?php if ($activo): ?>
    <a class="aviso aviso-info enlace-aviso" href="<?= e(url('vistas/cliente/seguir.php?id=' . $activo['id_pedido'])) ?>">
      <span><?= e(t('cliente.pedido_activo', ['numero' => $activo['id_pedido']])) ?> <?= etiqueta_estado($activo['estado']) ?></span>
      <span class="enlace-aviso-accion"><?= e(t('cliente.ver_estado')) ?> →</span>
    </a>
  <?php endif; ?>

  <a class="tarjeta-puntos" href="<?= e(url('vistas/cliente/mis-puntos.php')) ?>">
    <span class="tarjeta-puntos-texto">
      <strong><?= e(t('cliente.tus_puntos', ['puntos' => $saldo])) ?></strong>
      <span><?= e($saldo >= PUNTOS_CANJE ? t('cliente.puedes_canjear') : t('cliente.faltan', ['n' => PUNTOS_CANJE - $saldo])) ?></span>
    </span>
    <span class="sellos sellos-chicos" aria-hidden="true">
      <?php for ($i = 1; $i <= PUNTOS_CANJE; $i++): ?><span class="sello<?= $i <= $saldo ? ' lleno' : '' ?>"></span><?php endfor; ?>
    </span>
  </a>

  <div class="pestanas pestanas-grandes" role="tablist">
    <?php foreach ($catalogo['categorias'] as $i => $categoria): ?>
      <button type="button" role="tab" class="<?= $i === 0 ? 'activo' : '' ?>" data-categoria="<?= e($categoria['id_categoria']) ?>"
              aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= e($categoria['nombre']) ?></button>
    <?php endforeach; ?>
  </div>

  <div class="productos-cliente">
    <?php foreach ($catalogo['productos'] as $p): ?>
      <article class="producto-cliente" data-producto="<?= e($p['id_producto']) ?>" data-categoria="<?= e($p['id_categoria']) ?>">
        <?= imagen_producto($p['imagen'], $p['nombre']) ?>
        <div class="producto-cliente-cuerpo">
          <h2><?= e($p['nombre']) ?></h2>
          <?php if ($p['descripcion']): ?><p class="suave"><?= e($p['descripcion']) ?></p><?php endif; ?>
          <div class="producto-cliente-pie">
            <strong class="precio"><?= e(dinero($p['precio'])) ?></strong>
            <button type="button" class="boton boton-principal" data-abrir="<?= e($p['id_producto']) ?>"><?= e(t('venta.agregar')) ?></button>
          </div>
          <?php // Una sola acción principal por tarjeta: el canje es secundario y solo aparece si se puede usar ?>
          <?php if ($p['canjeable'] && $puede_canjear): ?>
            <button type="button" class="boton boton-canje boton-ancho" data-abrir="<?= e($p['id_producto']) ?>" data-canje="1"
                    title="<?= e(t('cliente.canjear', ['puntos' => PUNTOS_CANJE])) ?>">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 4 2.3 4.7 5.2.8-3.8 3.7.9 5.2-4.6-2.4-4.6 2.4.9-5.2-3.8-3.7 5.2-.8L12 4Z"/></svg>
              <?= e(t('cliente.canjear_corto')) ?>
            </button>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php if (!$puede_canjear): ?>
    <p class="suave"><small><?= e($hay_canje ? t('cliente.ya_hay_canje') : t('cliente.canje_bloqueado', ['puntos' => PUNTOS_CANJE])) ?></small></p>
  <?php endif; ?>
</div>

<dialog class="modal" id="modal-opciones" aria-labelledby="modal-titulo">
  <form method="post" action="<?= e(url('vistas/cliente/carrito.php')) ?>" class="modal-cuerpo" id="form-opciones">
    <?= csrf_campo() ?>
    <input type="hidden" name="accion" value="agregar">
    <input type="hidden" name="id_producto" value="">
    <input type="hidden" name="canje" value="0">
    <input type="hidden" name="cantidad" value="1">
    <header class="modal-encabezado">
      <h2 id="modal-titulo"></h2>
      <button type="button" class="boton boton-texto" data-cerrar aria-label="<?= e(t('comun.cerrar')) ?>">✕</button>
    </header>
    <div id="modal-grupos"></div>
    <div class="modal-pie">
      <div class="cantidad-control" role="group" aria-label="<?= e(t('comun.cantidad')) ?>">
        <button type="button" class="boton" data-cantidad="-1" aria-label="<?= e(t('venta.menos')) ?>">−</button>
        <output id="modal-cantidad">1</output>
        <button type="button" class="boton" data-cantidad="1" aria-label="<?= e(t('venta.mas')) ?>">+</button>
      </div>
      <button type="submit" class="boton boton-principal boton-grande" id="modal-agregar"></button>
    </div>
  </form>
</dialog>
<?php require __DIR__ . '/../php/footer.php'; ?>
