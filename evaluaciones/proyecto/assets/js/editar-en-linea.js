// Edición en línea (rol en Usuarios, mínimo y costo en Inventario): el lápiz
// muestra el campo y se vuelve un gancho que guarda. Esc o un clic afuera
// dejan el valor como estaba.
(() => {
  const formularios = document.querySelectorAll('form.editar-en-linea');
  if (!formularios.length) return;
  document.documentElement.classList.add('js');

  const campos = (form) => [...form.querySelectorAll('.editar-campo input, .editar-campo select')];
  const cambio = (form) => campos(form).some((c) => c.value !== c.dataset.original);

  const cerrar = (form) => {
    if (!form.classList.contains('editando')) return;
    campos(form).forEach((c) => { c.value = c.dataset.original; });
    form.classList.remove('editando');
    const boton = form.querySelector('.editar-boton');
    boton.setAttribute('aria-label', boton.dataset.etiquetaEditar);
  };

  formularios.forEach((form) => {
    const boton = form.querySelector('.editar-boton');
    campos(form).forEach((c) => { c.dataset.original = c.value; });
    boton.dataset.etiquetaEditar = boton.getAttribute('aria-label');

    boton.addEventListener('click', (evento) => {
      if (form.classList.contains('editando')) {
        // Sin cambios no hace falta ir al servidor
        if (!cambio(form)) {
          evento.preventDefault();
          cerrar(form);
          boton.focus();
        }
        return;
      }
      evento.preventDefault();
      formularios.forEach((otro) => { if (otro !== form) cerrar(otro); });
      form.classList.add('editando');
      boton.setAttribute('aria-label', boton.dataset.etiquetaGuardar);
      const primero = campos(form)[0];
      primero.focus();
      if (primero.select) primero.select();
    });

    form.addEventListener('keydown', (evento) => {
      if (evento.key === 'Escape') { cerrar(form); boton.focus(); }
    });
  });

  document.addEventListener('click', (evento) => {
    formularios.forEach((form) => { if (!form.contains(evento.target)) cerrar(form); });
  });
})();
