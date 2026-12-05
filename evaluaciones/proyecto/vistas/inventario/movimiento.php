<?php
// CU-09 Registrar movimiento de inventario: Entrada (compra), Ajuste (conteo físico) o Merma
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_ENCARGADO, ROL_DUENO]);

const TIPOS_MANUALES = ['entrada', 'ajuste', 'merma'];

$insumos = consultar('SELECT id_insumo, nombre, unidad, stock_actual FROM insumo ORDER BY nombre');
$datos = ['id_insumo' => (int) ($_GET['id'] ?? 0), 'tipo' => 'entrada', 'cantidad' => '', 'nota' => ''];
$error = '';

if (es_post()) {
    verificar_csrf();
    $datos = [
        'id_insumo' => (int) ($_POST['id_insumo'] ?? 0),
        'tipo' => in_array($_POST['tipo'] ?? '', TIPOS_MANUALES, true) ? $_POST['tipo'] : '',
        'cantidad' => decimal_post('cantidad'),
        'nota' => texto_post('nota', 120),
    ];
    $db = db();
    $db->begin_transaction();
    try {
        $insumo = consultar_uno('SELECT id_insumo, nombre, unidad, stock_actual FROM insumo WHERE id_insumo = ? FOR UPDATE', [$datos['id_insumo']]);
        $stock = (float) ($insumo['stock_actual'] ?? 0);
        $valor = $datos['cantidad'];
        // El movimiento se guarda con signo: entrada suma, merma resta y el
        // ajuste es la diferencia entre el conteo físico y el stock del sistema
        $movimiento = match ($datos['tipo']) {
            'entrada' => $valor,
            'merma' => $valor === null ? null : -$valor,
            'ajuste' => $valor === null ? null : $valor - $stock,
            default => null,
        };
        $error = match (true) {
            !$insumo => t('receta.error_insumo'),
            $datos['tipo'] === '' => t('inventario.error_tipo'),
            $valor === null || $valor < 0 || $valor > 9999999 => t('inventario.error_cantidad'),
            $datos['tipo'] !== 'ajuste' && $valor <= 0 => t('inventario.error_cantidad'),
            $datos['tipo'] === 'merma' && $valor > $stock => t('inventario.error_merma', ['stock' => cantidad($stock) . ' ' . unidad($insumo['unidad'])]),
            $datos['tipo'] === 'ajuste' && abs($movimiento) < 0.005 => t('inventario.error_ajuste_igual'),
            default => '',
        };
        if ($error === '') {
            ejecutar(
                'INSERT INTO movimiento_inventario (id_insumo, id_usuario, tipo, cantidad, nota) VALUES (?, ?, ?, ?, ?)',
                [$datos['id_insumo'], id_usuario_actual(), $datos['tipo'], round($movimiento, 2), $datos['nota'] !== '' ? $datos['nota'] : null]
            );
            ejecutar('UPDATE insumo SET stock_actual = stock_actual + ? WHERE id_insumo = ?', [round($movimiento, 2), $datos['id_insumo']]);
            $db->commit();
            flash('exito', t('inventario.registrado', [
                'tipo' => t('movimiento.' . $datos['tipo']),
                'insumo' => $insumo['nombre'],
                'stock' => cantidad($stock + $movimiento) . ' ' . unidad($insumo['unidad']),
            ]));
            redirigir('vistas/inventario/index.php');
        }
        $db->rollback();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

$titulo = t('inventario.registrar');
$seccion = 'inventario';
require __DIR__ . '/../php/header.php';
?>
<div class="encabezado-pagina">
  <div>
    <h1><?= e(t('inventario.registrar')) ?></h1>
    <p><?= e(t('inventario.registrar_ayuda')) ?></p>
  </div>
  <a class="boton boton-texto" href="<?= e(url('vistas/inventario/index.php')) ?>">← <?= e(t('menu.inventario')) ?></a>
</div>

<section class="tarjeta" style="max-width:640px">
  <?php if ($error): ?><div class="aviso aviso-error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="formulario">
    <?= csrf_campo() ?>
    <div class="campo">
      <label for="id_insumo"><?= e(t('inventario.insumo')) ?></label>
      <select id="id_insumo" name="id_insumo" required>
        <?php foreach ($insumos as $i): ?>
          <option value="<?= e($i['id_insumo']) ?>" <?= $datos['id_insumo'] === (int) $i['id_insumo'] ? 'selected' : '' ?>>
            <?= e($i['nombre'] . ' · ' . t('inventario.hay', ['stock' => cantidad($i['stock_actual']) . ' ' . unidad($i['unidad'])])) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <fieldset class="campo" style="border:0;padding:0;margin:0">
      <legend class="etiqueta-campo"><?= e(t('inventario.tipo')) ?></legend>
      <div class="opciones-toque">
        <?php foreach (TIPOS_MANUALES as $tipo): ?>
          <label class="opcion-toque">
            <input type="radio" name="tipo" value="<?= e($tipo) ?>" <?= $datos['tipo'] === $tipo ? 'checked' : '' ?> required>
            <span><?= e(t('movimiento.' . $tipo)) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <span class="ayuda"><?= e(t('inventario.tipos_ayuda')) ?></span>
    </fieldset>
    <div class="campo">
      <label for="cantidad"><?= e(t('comun.cantidad')) ?></label>
      <input type="number" id="cantidad" name="cantidad" min="0" step="0.01" required inputmode="decimal" value="<?= e($datos['cantidad'] ?? '') ?>">
    </div>
    <div class="campo">
      <label for="nota"><?= e(t('comun.nota')) ?> (<?= e(t('comun.opcional')) ?>)</label>
      <input type="text" id="nota" name="nota" maxlength="120" value="<?= e($datos['nota']) ?>" placeholder="<?= e(t('inventario.nota_ayuda')) ?>">
    </div>
    <div class="acciones-formulario">
      <button type="submit" class="boton boton-principal"><?= e(t('comun.guardar')) ?></button>
      <a class="boton boton-texto" href="<?= e(url('vistas/inventario/index.php')) ?>"><?= e(t('comun.cancelar')) ?></a>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../php/footer.php'; ?>
