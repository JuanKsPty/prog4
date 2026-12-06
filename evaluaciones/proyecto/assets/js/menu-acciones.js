// Menú de acciones de tres puntos (⋮) en las tablas: <details class="menu-acciones">.
// Funciona sin JavaScript (details abre y cierra solo); esto agrega lo demás:
// un solo menú abierto a la vez, cerrar con Esc o con un clic afuera, y
// colocar la lista sobre la página para que la tabla con scroll no la corte.
(() => {
  const menus = document.querySelectorAll('details.menu-acciones');
  if (!menus.length) return;

  const colocar = (menu) => {
    const lista = menu.querySelector('.menu-acciones-lista');
    const boton = menu.querySelector('summary').getBoundingClientRect();
    lista.style.position = 'fixed';
    lista.style.left = 'auto';
    lista.style.right = Math.max(8, window.innerWidth - boton.right) + 'px';
    // Si no cabe hacia abajo, se abre hacia arriba
    const alto = lista.offsetHeight;
    const abajo = boton.bottom + 4;
    lista.style.top = (abajo + alto > window.innerHeight - 8 ? Math.max(8, boton.top - alto - 4) : abajo) + 'px';
  };

  const cerrarTodos = (excepto) => {
    menus.forEach((m) => { if (m !== excepto) m.open = false; });
  };

  menus.forEach((menu) => {
    menu.addEventListener('toggle', () => {
      if (!menu.open) return;
      cerrarTodos(menu);
      colocar(menu);
      const primero = menu.querySelector('.menu-acciones-lista a, .menu-acciones-lista button');
      if (primero) primero.focus();
    });
  });

  document.addEventListener('click', (evento) => {
    if (!evento.target.closest('details.menu-acciones')) cerrarTodos(null);
  });
  document.addEventListener('keydown', (evento) => {
    if (evento.key !== 'Escape') return;
    const abierto = document.querySelector('details.menu-acciones[open]');
    if (abierto) {
      abierto.open = false;
      abierto.querySelector('summary').focus();
    }
  });
  // La lista va fija en pantalla: al desplazarse se cierra en vez de quedar flotando
  window.addEventListener('scroll', () => cerrarTodos(null), { passive: true });
  window.addEventListener('resize', () => cerrarTodos(null));
  document.querySelectorAll('.tabla-envoltura').forEach((t) => t.addEventListener('scroll', () => cerrarTodos(null), { passive: true }));
})();
