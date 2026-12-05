<?php
// Cierre común de todas las páginas
$con_sesion = isset($USUARIO);
?>
<?php if ($con_sesion): ?>
  </main>
</div>
<?php else: ?>
</main>
<?php endif; ?>
<footer class="pie">
  <span>Bajareque · <?= e(t('pie.texto')) ?> · <?= date('Y') ?></span>
</footer>
<?php foreach ($scripts ?? [] as $script): ?>
  <script src="<?= e(url($script)) ?>"></script>
<?php endforeach; ?>
<?= $extra_pie ?? '' ?>
</body>
</html>
