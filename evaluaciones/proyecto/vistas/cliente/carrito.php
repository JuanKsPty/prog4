<?php
// CU-20 Pedir desde la app: carrito, entrega, pago simulado y canje (CU-21)
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_CLIENTE]);
require __DIR__ . '/../php/pedidos.php';

// El carrito vive en la sesión: [{id_producto, cantidad, opciones[], nota, canje}]
$carrito = $_SESSION['carrito'] ?? [];
$id_cliente = id_usuario_actual();
$entrega = ['tipo_entrega' => 'mostrador', 'placa' => '', 'color' => '', 'metodo_pago' => ''];
$errores = [];

function guardar_carrito(array $carrito): void
{
    $_SESSION['carrito'] = array_values($carrito);
}

if (es_post()) {
    verificar_csrf();
    $accion = $_POST['accion'] ?? '';
    $indice = (int) ($_POST['indice'] ?? -1);

    if ($accion === 'agregar') {
        $linea = [
            'id_producto' => (int) ($_POST['id_producto'] ?? 0),
            'cantidad' => (int) ($_POST['cantidad'] ?? 1),
            'opciones' => array_values(array_filter(array_map('intval', array_values((array) ($_POST['opciones'] ?? []))))),
            'nota' => texto_post('nota', 120),
            'canje' => ($_POST['canje'] ?? '0') === '1',
        ];
        try {
            if ($linea['canje'] && saldo_puntos($id_cliente) < PUNTOS_CANJE) {
                throw new PedidoInvalido(t('cliente.error_puntos', ['puntos' => PUNTOS_CANJE, 'saldo' => saldo_puntos($id_cliente)]));
            }
            // Se valida el carrito completo: opciones, obligatorios y un solo canje
            $validas = preparar_lineas([...$carrito, $linea], true);
            guardar_carrito([...$carrito, $linea]);
            flash('exito', t('cliente.agregado', ['producto' => end($validas)['nombre']]));
        } catch (PedidoInvalido $e) {
            flash('error', $e->getMessage());
        }
        redirigir('vistas/cliente/menu.php');
    }

    if ($accion === 'quitar' && isset($carrito[$indice])) {
        unset($carrito[$indice]);
        guardar_carrito($carrito);
        redirigir('vistas/cliente/carrito.php');
    }

    if ($accion === 'cantidad' && isset($carrito[$indice]) && empty($carrito[$indice]['canje'])) {
        $carrito[$indice]['cantidad'] = max(1, min(50, (int) $carrito[$indice]['cantidad'] + ((int) ($_POST['cambio'] ?? 0) < 0 ? -1 : 1)));
        guardar_carrito($carrito);
        redirigir('vistas/cliente/carrito.php');
    }

    if ($accion === 'confirmar') {
        $entrega = [
            'tipo_entrega' => ($_POST['tipo_entrega'] ?? '') === 'carro' ? 'carro' : 'mostrador',
            'placa' => texto_post('placa', 12),
            'color' => texto_post('color', 30),
            'metodo_pago' => in_array($_POST['metodo_pago'] ?? '', METODOS_APP, true) ? $_POST['metodo_pago'] : '',
        ];
        if ($entrega['tipo_entrega'] === 'carro') {
            if ($entrega['placa'] === '') {
                $errores['placa'] = t('usuario.error_obligatorio');
            }
            if ($entrega['color'] === '') {
                $errores['color'] = t('usuario.error_obligatorio');
            }
        }
        if ($entrega['metodo_pago'] === '') {
            $errores['metodo_pago'] = t('venta.error_metodo');
        }
        try {
            $lineas = preparar_lineas($carrito, true);
            // La app no deja pedir lo que no alcanza: el cliente no ve el inventario
            $faltan = faltantes_stock($lineas);
            if ($faltan) {
                throw new PedidoInvalido(t('cliente.error_stock', ['insumos' => implode(', ', array_column($faltan, 'nombre'))]));
            }
            if (!$errores) {
                $usuario = usuario_actual();
                $id_pedido = crear_pedido([
                    'origen' => 'app',
                    'id_cajero' => null,
                    'id_cliente' => $id_cliente,
                    'nombre_cliente' => mb_substr(trim($usuario['nombre'] . ' ' . mb_substr($usuario['apellido'], 0, 1) . '.'), 0, 40),
                    'tipo_entrega' => $entrega['tipo_entrega'],
                    'datos_carro' => $entrega['tipo_entrega'] === 'carro' ? armar_datos_carro($entrega['placa'], $entrega['color']) : null,
                    'metodo_pago' => $entrega['metodo_pago'],
                    'id_usuario' => $id_cliente,
                ], $lineas);
                unset($_SESSION['carrito']);
                flash('exito', t('cliente.pedido_creado', ['numero' => $id_pedido]));
                redirigir('vistas/cliente/seguir.php?id=' . $id_pedido);
            }
        } catch (PedidoInvalido $e) {
            $errores['general'] = $e->getMessage();
        } catch (mysqli_sql_exception $e) {
            if (!str_contains($e->getMessage(), 'Puntos insuficientes')) {
                throw $e;
            }
            // CU-21 3a: el saldo ya no alcanza; la línea vuelve a precio normal
            foreach ($carrito as &$l) {
                $l['canje'] = false;
            }
            unset($l);
            guardar_carrito($carrito);
            $errores['general'] = t('cliente.error_canje_revertido', ['puntos' => PUNTOS_CANJE]);
        }
    }
}

// Vista: se recalculan precios con el catálogo vigente
$lineas = [];
$aviso_carrito = '';
if ($carrito) {
    try {
        $lineas = preparar_lineas($carrito, true);
    } catch (PedidoInvalido $e) {
        // Algo del carrito dejó de estar disponible: se vacía con aviso
        unset($_SESSION['carrito']);
        $carrito = [];
        $aviso_carrito = $e->getMessage() . ' ' . t('cliente.carrito_reiniciado');
    }
}
$total = total_lineas($lineas);
$saldo = saldo_puntos($id_cliente);

$titulo = t('cliente.carrito');
$seccion = 'menu';
require __DIR__ . '/../php/header.php';
?>
<div class="encabezado-pagina">
  <div>
    <h1><?= e(t('cliente.carrito')) ?></h1>
    <p><?= e(t('cliente.carrito_ayuda')) ?></p>
  </div>
  <a class="boton boton-texto" href="<?= e(url('vistas/cliente/menu.php')) ?>">← <?= e(t('cliente.seguir_comprando')) ?></a>
</div>

<?php if ($aviso_carrito): ?><div class="aviso aviso-alerta" role="alert"><?= e($aviso_carrito) ?></div><?php endif; ?>
<?php if (!empty($errores['general'])): ?><div class="aviso aviso-error" role="alert"><?= e($errores['general']) ?></div><?php endif; ?>

<?php if (!$lineas): ?>
  <section class="tarjeta vacio">
    <?= imagen_vacia() ?>
    <p><?= e(t('cliente.carrito_vacio')) ?></p>
    <a class="boton boton-principal" href="<?= e(url('vistas/cliente/menu.php')) ?>"><?= e(t('cliente.ver_menu')) ?></a>
  </section>
<?php else: ?>
<div class="carrito-cliente">
  <section class="tarjeta">
    <h2><?= e(t('cliente.tu_pedido')) ?></h2>
    <ul class="lineas-cliente">
      <?php foreach ($lineas as $i => $l): ?>
        <li class="linea-cliente">
          <div class="linea-cliente-info">
            <strong><?= e($l['cantidad']) ?>× <?= e($l['nombre']) ?></strong>
            <?php if ($l['es_canje']): ?><span class="etiqueta etiqueta-matcha"><?= e(t('cliente.canje_etiqueta', ['puntos' => PUNTOS_CANJE])) ?></span><?php endif; ?>
            <?php if ($l['opciones']): ?><small class="suave"><?= e(texto_opciones($l)) ?></small><?php endif; ?>
            <?php if ($l['nota'] !== ''): ?><small class="suave">“<?= e($l['nota']) ?>”</small><?php endif; ?>
          </div>
          <div class="linea-cliente-acciones">
            <?php if (!$l['es_canje']): ?>
              <form method="post" class="cantidad-control cantidad-chica">
                <?= csrf_campo() ?>
                <input type="hidden" name="accion" value="cantidad">
                <input type="hidden" name="indice" value="<?= e($i) ?>">
                <button type="submit" name="cambio" value="-1" class="boton" aria-label="<?= e(t('venta.menos')) ?>" <?= $l['cantidad'] <= 1 ? 'disabled' : '' ?>>−</button>
                <output><?= e($l['cantidad']) ?></output>
                <button type="submit" name="cambio" value="1" class="boton" aria-label="<?= e(t('venta.mas')) ?>">+</button>
              </form>
            <?php endif; ?>
            <strong class="precio"><?= e(dinero($l['subtotal'])) ?></strong>
            <form method="post">
              <?= csrf_campo() ?>
              <input type="hidden" name="accion" value="quitar">
              <input type="hidden" name="indice" value="<?= e($i) ?>">
              <button type="submit" class="boton boton-texto boton-chico"><?= e(t('venta.quitar')) ?></button>
            </form>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="total-carrito">
      <span><?= e(t('comun.total')) ?></span>
      <strong><?= e(dinero($total)) ?></strong>
    </div>
    <p class="suave sin-margen"><small><?= e(t('cliente.puntos_ganar', ['cuantos' => n_puntos(array_sum(array_map(fn ($l) => $l['requiere_preparacion'] && !$l['es_canje'] ? $l['cantidad'] : 0, $lineas)))])) ?></small></p>
  </section>

  <section class="tarjeta">
    <form method="post" class="formulario" id="form-confirmar">
      <?= csrf_campo() ?>
      <input type="hidden" name="accion" value="confirmar">
      <fieldset class="campo sin-borde">
        <legend class="etiqueta-campo"><?= e(t('cliente.entrega')) ?></legend>
        <div class="opciones-toque">
          <?php foreach (['mostrador', 'carro'] as $tipo): ?>
            <label class="opcion-toque">
              <input type="radio" name="tipo_entrega" value="<?= e($tipo) ?>" <?= $entrega['tipo_entrega'] === $tipo ? 'checked' : '' ?>>
              <span><?= e(t('entrega.' . $tipo)) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <div class="formulario-fila datos-carro" data-si-carro>
        <?= campo_texto('placa', t('cliente.placa'), $entrega['placa'], $errores, 'text', ['maxlength' => '12', 'autocapitalize' => 'characters', 'placeholder' => t('cliente.placa_ayuda')]) ?>
        <?= campo_texto('color', t('cliente.color'), $entrega['color'], $errores, 'text', ['maxlength' => '30', 'placeholder' => t('cliente.color_ayuda')]) ?>
      </div>
      <fieldset class="campo sin-borde">
        <legend class="etiqueta-campo"><?= e(t('venta.metodo')) ?></legend>
        <div class="metodos metodos-2">
          <?php foreach (METODOS_APP as $m): ?>
            <label class="opcion-toque">
              <input type="radio" name="metodo_pago" value="<?= e($m) ?>" <?= $entrega['metodo_pago'] === $m ? 'checked' : '' ?> required>
              <span><?= e(t('pago.' . $m)) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
        <?php if (!empty($errores['metodo_pago'])): ?><span class="error-campo"><?= e($errores['metodo_pago']) ?></span><?php endif; ?>
        <span class="ayuda"><?= e(t('cliente.pago_simulado')) ?></span>
      </fieldset>
      <button type="submit" class="boton boton-principal boton-grande boton-ancho"><?= e(t('cliente.pagar', ['total' => dinero($total)])) ?></button>
    </form>
  </section>
</div>
<p class="suave"><small><?= e(t('cliente.tus_puntos', ['puntos' => $saldo])) ?></small></p>
<?php endif; ?>
<?php
// Mostrar placa y color solo si la entrega es al carro (sin JS se ven siempre)
$extra_pie = <<<'HTML'
<script>
(() => {
  const form = document.getElementById('form-confirmar');
  if (!form) return;
  const bloque = form.querySelector('[data-si-carro]');
  const campos = bloque.querySelectorAll('input');
  const pintar = () => {
    const carro = form.querySelector('[name="tipo_entrega"]:checked')?.value === 'carro';
    bloque.hidden = !carro;
    campos.forEach((c) => { c.required = carro; });
  };
  form.addEventListener('change', pintar);
  pintar();
})();
</script>
HTML;
require __DIR__ . '/../php/footer.php';
