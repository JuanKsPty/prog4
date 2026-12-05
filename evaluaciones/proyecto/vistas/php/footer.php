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
<?php foreach ($scripts ?? [] as $script): ?>
  <script src="<?= e(url($script)) ?>"></script>
<?php endforeach; ?>
<?= $extra_pie ?? '' ?>
</body>
</html>
