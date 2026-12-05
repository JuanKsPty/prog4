<?php
// Portada de las páginas de acceso (login y registro): 16:9 en escritorio, 4:5 en celular
?>
<div class="acceso-foto">
  <picture>
    <source media="(min-width: 900px)" srcset="<?= e(url('assets/img/ui/acceso.webp')) ?>" width="1600" height="900">
    <img src="<?= e(url('assets/img/ui/acceso-celular.webp')) ?>" alt="" width="800" height="1000" fetchpriority="high">
  </picture>
</div>
<div class="acceso-mensaje">
  <p class="acceso-titular"><?= e(t('acceso.titular')) ?></p>
  <ul class="acceso-beneficios">
    <li><?= e(t('acceso.beneficio_pedir')) ?></li>
    <li><?= e(t('acceso.beneficio_puntos')) ?></li>
    <li><?= e(t('acceso.beneficio_canje', ['puntos' => PUNTOS_CANJE])) ?></li>
  </ul>
  <p class="acceso-lugar">Bajareque · <?= e(t('pie.texto')) ?></p>
</div>
