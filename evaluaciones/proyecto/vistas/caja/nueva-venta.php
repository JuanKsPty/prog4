<?php
// CU-11 Registrar pedido en caja (tablet): productos, opciones, nombre del cliente y pago
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_CAJERO, ROL_DUENO]);
require __DIR__ . '/../php/pedidos.php';

$lineas_json = '[]';
$nombre_cliente = '';
$metodo_pago = 'efectivo';
$error = '';
$faltantes = [];

if (es_post()) {
    verificar_csrf();
    $lineas_json = (string) ($_POST['lineas'] ?? '[]');
    $nombre_cliente = texto_post('nombre_cliente', 40);
    $metodo_pago = in_array($_POST['metodo_pago'] ?? '', METODOS_CAJA, true) ? $_POST['metodo_pago'] : '';
    $entrada = json_decode($lineas_json, true);
    try {
        if (!is_array($entrada)) {
            throw new PedidoInvalido(t('pedido.error_vacio'));
        }
        $lineas = preparar_lineas($entrada, false);
        if ($nombre_cliente === '') {
            throw new PedidoInvalido(t('venta.error_nombre'));
        }
        if ($metodo_pago === '') {
            throw new PedidoInvalido(t('venta.error_metodo'));
        }
        // RF-12: avisa si algún insumo no alcanza; el cajero decide continuar
        $faltantes = ($_POST['confirmar'] ?? '') === '1' ? [] : faltantes_stock($lineas);
        if (!$faltantes) {
            $id = crear_pedido([
                'origen' => 'caja',
                'id_cajero' => id_usuario_actual(),
                'nombre_cliente' => $nombre_cliente,
                'metodo_pago' => $metodo_pago,
                'id_usuario' => id_usuario_actual(),
            ], $lineas);
            redirigir('vistas/caja/nueva-venta.php?ok=' . $id);
        }
    } catch (PedidoInvalido $e) {
        $error = $e->getMessage();
    } catch (mysqli_sql_exception $e) {
        $error = mensaje_error_bd($e);
    }
}

// Pedido recién registrado: se muestra su número para decírselo al cliente
$registrado = null;
if (isset($_GET['ok'])) {
    $registrado = consultar_uno(
        'SELECT p.id_pedido, p.nombre_cliente, p.estado, t.total
         FROM pedido p JOIN v_pedido_total t ON t.id_pedido = p.id_pedido
         WHERE p.id_pedido = ? AND p.origen = ?',
        [(int) $_GET['ok'], 'caja']
    );
}

$catalogo = catalogo();
$textos_js = [
    'agregar' => t('venta.agregar'), 'actualizar' => t('venta.actualizar'), 'quitar' => t('venta.quitar'),
    'vacio' => t('venta.carrito_vacio'), 'obligatorio' => t('venta.obligatorio'), 'varias' => t('venta.varias'),
    'nota' => t('venta.nota'), 'nota_ayuda' => t('venta.nota_ayuda'), 'cantidad' => t('comun.cantidad'),
    'menos' => t('venta.menos'), 'mas' => t('venta.mas'), 'editar' => t('comun.editar'),
    'falta_grupo' => t('venta.falta_grupo'), 'incluida' => t('cliente.incluida'),
];

$titulo = t('menu.nueva_venta');
$seccion = 'nueva_venta';
$tablet = true;
$scripts = ['assets/js/carrito.js'];
require __DIR__ . '/../php/header.php';
?>
<script type="application/json" id="catalogo"><?= json_encode($catalogo, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="textos"><?= json_encode($textos_js, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

<?php if ($registrado): ?>
  <div class="aviso aviso-exito numero-pedido" role="status">
    <span><?= e(t('venta.registrado')) ?></span>
    <strong>#<?= e($registrado['id_pedido']) ?></strong>
    <span><?= e($registrado['nombre_cliente']) ?> · <?= e(dinero($registrado['total'])) ?> · <?= etiqueta_estado($registrado['estado']) ?></span>
  </div>
<?php endif; ?>
<?php if ($error): ?>
  <div class="aviso aviso-error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<div class="venta" data-modo="caja">
  <section class="venta-productos" aria-label="<?= e(t('venta.productos')) ?>">
    <div class="pestanas pestanas-grandes" role="tablist">
      <?php foreach ($catalogo['categorias'] as $i => $categoria): ?>
        <button type="button" role="tab" class="<?= $i === 0 ? 'activo' : '' ?>" data-categoria="<?= e($categoria['id_categoria']) ?>"
                aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= e($categoria['nombre']) ?></button>
      <?php endforeach; ?>
    </div>
    <div class="botones-productos">
      <?php foreach ($catalogo['productos'] as $producto): ?>
        <button type="button" class="boton-producto" data-producto="<?= e($producto['id_producto']) ?>"
                data-categoria="<?= e($producto['id_categoria']) ?>">
          <span class="boton-producto-nombre"><?= e($producto['nombre']) ?></span>
          <span class="boton-producto-precio"><?= e(dinero($producto['precio'])) ?></span>
        </button>
      <?php endforeach; ?>
    </div>
  </section>

  <form method="post" class="venta-carrito tarjeta" id="form-venta">
    <?= csrf_campo() ?>
    <input type="hidden" name="lineas" id="lineas" value="<?= e($lineas_json) ?>">
    <h2><?= e(t('venta.pedido')) ?></h2>
    <ul class="lineas-carrito" id="lineas-carrito" aria-live="polite"></ul>

    <?php if ($faltantes): ?>
      <div class="aviso aviso-alerta" role="alert">
        <?= e(t('venta.stock_titulo')) ?>
        <ul>
          <?php foreach ($faltantes as $f): ?>
            <li><?= e(t('venta.stock_linea', [
                'insumo' => $f['nombre'],
                'quedan' => cantidad($f['stock']) . ' ' . unidad($f['unidad']),
                'usa' => cantidad($f['usa']) . ' ' . unidad($f['unidad']),
            ])) ?></li>
          <?php endforeach; ?>
        </ul>
        <p class="sin-margen mt-1"><?= e(t('venta.stock_pregunta')) ?></p>
      </div>
    <?php endif; ?>

    <div class="campo">
      <label for="nombre_cliente"><?= e(t('venta.nombre_cliente')) ?></label>
      <input type="text" id="nombre_cliente" name="nombre_cliente" value="<?= e($nombre_cliente) ?>" maxlength="40" required autocomplete="off"
             placeholder="<?= e(t('venta.nombre_ayuda')) ?>">
    </div>
    <fieldset class="metodos">
      <legend class="etiqueta-campo"><?= e(t('venta.metodo')) ?></legend>
      <?php foreach (METODOS_CAJA as $metodo): ?>
        <label class="opcion-toque">
          <input type="radio" name="metodo_pago" value="<?= e($metodo) ?>" <?= $metodo_pago === $metodo ? 'checked' : '' ?>>
          <span><?= e(t('pago.' . $metodo)) ?></span>
        </label>
      <?php endforeach; ?>
    </fieldset>
    <div class="total-carrito">
      <span><?= e(t('comun.total')) ?></span>
      <strong id="total-carrito">B/. 0.00</strong>
    </div>
    <?php if ($faltantes): ?>
      <button type="submit" class="boton boton-principal boton-grande" name="confirmar" value="1"><?= e(t('venta.continuar')) ?></button>
    <?php else: ?>
      <button type="submit" class="boton boton-principal boton-grande" id="boton-cobrar"><?= e(t('venta.cobrar')) ?></button>
    <?php endif; ?>
  </form>
</div>

<dialog class="modal" id="modal-opciones" aria-labelledby="modal-titulo">
  <form method="dialog" class="modal-cuerpo" id="form-opciones">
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
