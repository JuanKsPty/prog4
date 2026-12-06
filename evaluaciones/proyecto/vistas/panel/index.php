<?php
// CU-18 Consultar reportes (RF-19, RF-20). Los pedidos cancelados no suman en nada.
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_DUENO]);

const PERIODOS = ['hoy', '7', '30', 'rango'];

$hoy = new DateTimeImmutable('today');
$periodo = in_array($_GET['periodo'] ?? '', PERIODOS, true) ? $_GET['periodo'] : 'hoy';
$aviso = '';

function leer_fecha(string $campo): ?DateTimeImmutable
{
    $valor = (string) ($_GET[$campo] ?? '');
    $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
    return $fecha && $fecha->format('Y-m-d') === $valor ? $fecha : null;
}

[$desde, $hasta] = match ($periodo) {
    '7' => [$hoy->modify('-6 days'), $hoy],
    '30' => [$hoy->modify('-29 days'), $hoy],
    'rango' => [leer_fecha('desde') ?? $hoy->modify('-6 days'), leer_fecha('hasta') ?? $hoy],
    default => [$hoy, $hoy],
};
if ($desde > $hasta) {
    [$desde, $hasta] = [$hasta, $desde];
}
if ($desde->diff($hasta)->days > 366) {
    $desde = $hasta->modify('-366 days');
    $aviso = t('panel.rango_maximo');
}
$p_desde = $desde->format('Y-m-d');
$p_hasta = $hasta->format('Y-m-d');
$rango = [$p_desde, $p_hasta];
// Condición de fechas sobre creado_en, con el alias de la tabla si hace falta
function filtro_fecha(string $alias = ''): string
{
    $c = $alias === '' ? 'creado_en' : $alias . '.creado_en';
    return "$c >= ? AND $c < ? + INTERVAL 1 DAY";
}
$filtro_fecha = filtro_fecha();

// RF-19: indicadores con el procedimiento almacenado
$kpi = consultar_uno('CALL sp_reporte_ventas(?, ?)', $rango);
$canjeadas = (int) consultar_uno(
    "SELECT COALESCE(SUM(d.cantidad), 0) AS n FROM detalle_pedido d JOIN pedido p ON p.id_pedido = d.id_pedido
     WHERE d.es_canje = 1 AND p.estado <> 'cancelado' AND " . filtro_fecha('p') . "",
    $rango
)['n'];
$cancelados = (int) consultar_uno("SELECT COUNT(*) AS n FROM pedido WHERE estado = 'cancelado' AND $filtro_fecha", $rango)['n'];

// Ventas por día (o por hora si el periodo es un solo día)
$un_dia = $p_desde === $p_hasta;
$serie = [];
if ($un_dia) {
    for ($h = 6; $h <= 21; $h++) {
        $serie[sprintf('%02d:00', $h)] = ['ventas' => 0.0, 'pedidos' => 0];
    }
    $filas = consultar(
        "SELECT DATE_FORMAT(creado_en, '%H:00') AS clave, SUM(total) AS ventas, COUNT(*) AS pedidos
         FROM v_pedido_total WHERE estado <> 'cancelado' AND $filtro_fecha GROUP BY clave ORDER BY clave",
        $rango
    );
} else {
    for ($d = $desde; $d <= $hasta; $d = $d->modify('+1 day')) {
        $serie[$d->format('Y-m-d')] = ['ventas' => 0.0, 'pedidos' => 0];
    }
    $filas = consultar(
        "SELECT DATE(creado_en) AS clave, SUM(total) AS ventas, COUNT(*) AS pedidos
         FROM v_pedido_total WHERE estado <> 'cancelado' AND $filtro_fecha GROUP BY clave ORDER BY clave",
        $rango
    );
}
foreach ($filas as $f) {
    $serie[$f['clave']] = ['ventas' => round((float) $f['ventas'], 2), 'pedidos' => (int) $f['pedidos']];
}
$etiquetas = array_map(fn ($k) => $un_dia ? $k : DateTimeImmutable::createFromFormat('Y-m-d', $k)->format('d/m'), array_keys($serie));

// RF-20: top 5, origen, método de pago y cajero
$top = consultar(
    "SELECT pr.nombre, SUM(d.cantidad) AS unidades,
            SUM(d.cantidad * (d.precio_unitario + COALESCE(x.precio_extra, 0))) AS ventas
     FROM detalle_pedido d
     JOIN pedido p ON p.id_pedido = d.id_pedido
     JOIN producto pr ON pr.id_producto = d.id_producto
     LEFT JOIN v_detalle_extra x ON x.id_detalle = d.id_detalle
     WHERE p.estado <> 'cancelado' AND " . filtro_fecha('p') . "
     GROUP BY pr.id_producto, pr.nombre ORDER BY unidades DESC, ventas DESC LIMIT 5",
    $rango
);
$por_origen = consultar(
    "SELECT origen AS clave, COUNT(*) AS pedidos, SUM(total) AS ventas FROM v_pedido_total
     WHERE estado <> 'cancelado' AND $filtro_fecha GROUP BY origen ORDER BY ventas DESC",
    $rango
);
$por_metodo = consultar(
    "SELECT metodo_pago AS clave, COUNT(*) AS pedidos, SUM(total) AS ventas FROM v_pedido_total
     WHERE estado <> 'cancelado' AND $filtro_fecha GROUP BY metodo_pago ORDER BY ventas DESC",
    $rango
);
$por_cajero = consultar(
    "SELECT CONCAT(u.nombre, ' ', u.apellido) AS clave, COUNT(*) AS pedidos, SUM(v.total) AS ventas
     FROM v_pedido_total v LEFT JOIN usuario u ON u.id_usuario = v.id_cajero
     WHERE v.estado <> 'cancelado' AND v.origen = 'caja' AND " . filtro_fecha('v') . "
     GROUP BY v.id_cajero, clave ORDER BY ventas DESC",
    $rango
);

// Tabla con barra de proporción (un solo color; la etiqueta da la identidad)
function tabla_reparto(array $filas, string $titulo_clave, callable $nombre): string
{
    if (!$filas) {
        return '<p class="vacio">' . e(t('panel.sin_ventas')) . '</p>';
    }
    $total = array_sum(array_column($filas, 'ventas')) ?: 1;
    $html = '<table class="tabla tabla-reparto"><thead><tr><th>' . e($titulo_clave) . '</th><th class="numero" style="width:6rem">'
        . e(t('panel.pedidos')) . '</th><th class="numero" style="width:7.5rem">' . e(t('panel.ventas')) . '</th></tr></thead><tbody>';
    foreach ($filas as $f) {
        $parte = round((float) $f['ventas'] / $total * 100);
        $html .= '<tr><td><span>' . e($nombre($f['clave'])) . '</span>'
            . '<span class="barra-reparto" aria-hidden="true"><span style="width:' . e($parte) . '%"></span></span></td>'
            . '<td class="numero">' . e(numero($f['pedidos'])) . '</td>'
            . '<td class="numero">' . e(dinero($f['ventas'])) . '<small class="suave parte">' . e($parte) . '%</small></td></tr>';
    }
    return $html . '</tbody></table>';
}

$grafica = [
    'etiquetas' => $etiquetas,
    'ventas' => array_column(array_values($serie), 'ventas'),
    'pedidos' => array_column(array_values($serie), 'pedidos'),
    'textos' => ['ventas' => t('panel.ventas'), 'pedidos' => t('panel.pedidos')],
];

$titulo = t('menu.panel');
$seccion = 'panel';
$extra_head = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>';
$scripts = ['assets/js/panel.js'];
require __DIR__ . '/../php/header.php';
?>
<h1 class="titulo-resumen"><?= e(t('panel.resumen')) ?></h1>

<form method="get" class="filtros-panel" aria-label="<?= e(t('panel.periodo')) ?>">
  <div class="pestanas" role="group">
    <?php foreach (['hoy', '7', '30'] as $p): ?>
      <a href="<?= e(url('vistas/panel/index.php?periodo=' . $p)) ?>" class="<?= $periodo === $p ? 'activo' : '' ?>" <?= $periodo === $p ? 'aria-current="page"' : '' ?>><?= e(t('panel.periodo_' . $p)) ?></a>
    <?php endforeach; ?>
  </div>
  <input type="hidden" name="periodo" value="rango">
  <div class="rango-fechas">
    <label class="campo-fecha"><span><?= e(t('filtro.desde')) ?></span>
      <input type="date" name="desde" value="<?= e($p_desde) ?>" max="<?= e($hoy->format('Y-m-d')) ?>"></label>
    <label class="campo-fecha"><span><?= e(t('filtro.hasta')) ?></span>
      <input type="date" name="hasta" value="<?= e($p_hasta) ?>" max="<?= e($hoy->format('Y-m-d')) ?>"></label>
    <button type="submit" class="boton <?= $periodo === 'rango' ? 'boton-principal' : '' ?>"><?= e(t('panel.ver_rango')) ?></button>
  </div>
</form>

<?php if ($aviso): ?><div class="aviso aviso-alerta"><?= e($aviso) ?></div><?php endif; ?>

<?php
// Cada indicador: ícono + nombre arriba, la cifra al medio y una nota abajo.
// La fila de la nota siempre ocupa su lugar, así todas las cifras quedan a la misma altura.
$iconos_kpi = [
    'ventas' => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6.5 12h.01M17.5 12h.01"/>',
    'pedidos' => '<path d="M6 8h12l-1 12H7L6 8Z"/><path d="M9 8a3 3 0 0 1 6 0"/>',
    'ticket' => '<path d="M4 7h16v3a2 2 0 0 0 0 4v3H4v-3a2 2 0 0 0 0-4V7Z"/><path d="M14 8v1.5M14 11.25v1.5M14 14.5V16"/>',
    'costo' => '<path d="M12 3 4 7v10l8 4 8-4V7l-8-4Z"/><path d="m4 7 8 4 8-4M12 11v10"/>',
    'ganancia' => '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
    'canjeadas' => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z"/>',
];
$kpi_tarjeta = function (string $clave, string $nombre, string $cifra, string $nota = '', string $clase = '') use ($iconos_kpi): string {
    return '<div class="indicador' . ($clase !== '' ? ' ' . $clase : '') . '">'
        . '<div class="indicador-cabeza"><span class="indicador-icono" aria-hidden="true"><svg viewBox="0 0 24 24">' . $iconos_kpi[$clave] . '</svg></span>'
        . '<span>' . e($nombre) . '</span></div>'
        . '<strong>' . e($cifra) . '</strong>'
        . '<div class="indicador-nota">' . $nota . '</div></div>';
};
$ganancia = (float) $kpi['ganancia'];
?>
<div class="indicadores indicadores-panel">
  <?= $kpi_tarjeta('ventas', t('panel.ventas'), dinero($kpi['ventas']), '', 'indicador-destacado') ?>
  <?= $kpi_tarjeta('pedidos', t('panel.pedidos'), numero($kpi['pedidos'])) ?>
  <?= $kpi_tarjeta('ticket', t('panel.ticket'), dinero($kpi['ticket_promedio'])) ?>
  <?= $kpi_tarjeta('costo', t('panel.costo'), dinero($kpi['costo'])) ?>
  <?= $kpi_tarjeta('ganancia', t('panel.ganancia'), dinero($kpi['ganancia']), '', $ganancia < 0 ? 'indicador-negativo' : 'indicador-positivo') ?>
  <?= $kpi_tarjeta('canjeadas', t('panel.canjeadas'), numero($canjeadas)) ?>
</div>

<section class="tarjeta">
  <h2><?= e($un_dia ? t('panel.ventas_hora') : t('panel.ventas_dia')) ?></h2>
  <div class="grafica">
    <canvas id="grafica-ventas" role="img" aria-label="<?= e($un_dia ? t('panel.ventas_hora') : t('panel.ventas_dia')) ?>"></canvas>
  </div>
  <script type="application/json" id="datos-grafica"><?= json_encode($grafica, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
  <details class="mt-1">
    <summary><?= e(t('panel.ver_tabla')) ?></summary>
    <div class="tabla-envoltura">
      <table class="tabla">
        <thead><tr><th><?= e($un_dia ? t('panel.hora') : t('comun.fecha')) ?></th><th class="numero" style="width:6rem"><?= e(t('panel.pedidos')) ?></th><th class="numero" style="width:7.5rem"><?= e(t('panel.ventas')) ?></th></tr></thead>
        <tbody>
          <?php foreach (array_values($serie) as $i => $s): ?>
            <tr><td><?= e($etiquetas[$i]) ?></td><td class="numero"><?= e(numero($s['pedidos'])) ?></td><td class="numero"><?= e(dinero($s['ventas'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </details>
</section>

<div class="rejilla rejilla-2 mt-1">
  <section class="tarjeta">
    <h2><?= e(t('panel.top')) ?></h2>
    <?php if (!$top): ?>
      <p class="vacio"><?= e(t('panel.sin_ventas')) ?></p>
    <?php else: ?>
      <?php $max = max(array_column($top, 'unidades')) ?: 1; ?>
      <table class="tabla tabla-reparto">
        <thead><tr><th><?= e(t('productos.producto')) ?></th><th class="numero" style="width:6rem"><?= e(t('panel.unidades')) ?></th><th class="numero" style="width:7.5rem"><?= e(t('panel.ventas')) ?></th></tr></thead>
        <tbody>
          <?php foreach ($top as $i => $p): ?>
            <tr>
              <td><span><?= e(($i + 1) . '. ' . $p['nombre']) ?></span><span class="barra-reparto" aria-hidden="true"><span style="width:<?= e(round($p['unidades'] / $max * 100)) ?>%"></span></span></td>
              <td class="numero"><?= e(numero($p['unidades'])) ?></td>
              <td class="numero"><?= e(dinero($p['ventas'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>
  <section class="tarjeta">
    <h2><?= e(t('panel.origen')) ?></h2>
    <?= tabla_reparto($por_origen, t('panel.canal'), fn ($k) => t('origen.' . $k)) ?>
    <h2 class="mt-1"><?= e(t('panel.metodo')) ?></h2>
    <?= tabla_reparto($por_metodo, t('venta.metodo'), fn ($k) => t('pago.' . $k)) ?>
  </section>
  <section class="tarjeta">
    <h2><?= e(t('panel.por_cajero')) ?></h2>
    <?= tabla_reparto($por_cajero, t('panel.cajero'), fn ($k) => $k ?? t('usuarios.usuario_eliminado')) ?>
  </section>
</div>
<?php require __DIR__ . '/../php/footer.php'; ?>
