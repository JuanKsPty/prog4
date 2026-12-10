<?php
// Cierre común de todas las páginas
$con_sesion = isset($USUARIO);
?>
<?php if ($con_sesion): ?>
  </main>
</div>
<?php // Ventana de confirmación de acciones peligrosas (assets/js/confirmar.js) ?>
<dialog class="modal modal-confirmar" id="modal-confirmar" aria-labelledby="confirmar-titulo" aria-describedby="confirmar-mensaje">
  <div class="modal-cuerpo">
    <h2 id="confirmar-titulo"><?= e(t('confirmar.titulo')) ?></h2>
    <p id="confirmar-mensaje" class="sin-margen" data-mensaje></p>
    <p class="aviso aviso-alerta sin-margen" data-irreversible hidden><?= e(t('confirmar.irreversible')) ?></p>
    <div class="modal-confirmar-botones">
      <button type="button" class="boton" data-no></button>
      <button type="button" class="boton boton-peligro-lleno" data-si></button>
    </div>
  </div>
</dialog>
<script src="<?= e(url('assets/js/confirmar.js')) ?>"></script>
<script src="<?= e(url('assets/js/menu-acciones.js')) ?>"></script>
<script src="<?= e(url('assets/js/menu.js')) ?>"></script>
<?php else: ?>
</main>
<?php endif; ?>
<?php foreach ($scripts ?? [] as $script): ?>
  <script src="<?= e(url($script)) ?>"></script>
<?php endforeach; ?>
<?= $extra_pie ?? '' ?>
</body>
</html>
