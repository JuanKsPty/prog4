// Recuerda si el menú lateral quedó oculto (escritorio) en la cookie menu_oculto,
// que header.php lee para pintar la página ya con el menú en ese estado
(function () {
  'use strict';
  const casilla = document.getElementById('menu-oculto');
  if (!casilla) return;
  casilla.addEventListener('change', () => {
    document.cookie = 'menu_oculto=' + (casilla.checked ? '1' : '0') +
      '; path=' + (casilla.dataset.ruta || '/') + '; max-age=31536000; SameSite=Lax';
  });
})();
