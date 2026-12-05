// Carrito con total en vivo. Lo usan Nueva venta (modo "caja", el carrito vive
// en la página) y el Menú del cliente (modo "cliente", el panel de opciones es
// un formulario que se envía a carrito.php). El servidor vuelve a validar todo.
(function () {
  'use strict';

  const raiz = document.querySelector('[data-modo]');
  const datos = document.getElementById('catalogo');
  if (!raiz || !datos) return;

  const modo = raiz.dataset.modo;
  const catalogo = JSON.parse(datos.textContent);
  const textos = JSON.parse(document.getElementById('textos').textContent);
  const productos = catalogo.productos;
  const grupos = catalogo.grupos;

  const dinero = (n) => 'B/. ' + (Math.round(n * 100) / 100).toFixed(2);
  const crear = (etiqueta, clase, texto) => {
    const el = document.createElement(etiqueta);
    if (clase) el.className = clase;
    if (texto !== undefined) el.textContent = texto;
    return el;
  };
  const buscarOpcion = (id) => {
    for (const g of Object.values(grupos)) {
      for (const o of g.opciones) if (Number(o.id_opcion) === Number(id)) return o;
    }
    return null;
  };

  // Precio de una línea: en un canje la base va en 0 y las opciones incluidas también
  function precioLinea(linea) {
    const p = productos[linea.id_producto];
    if (!p) return 0;
    let unitario = linea.canje ? 0 : Number(p.precio);
    for (const id of linea.opciones) {
      const o = buscarOpcion(id);
      if (o) unitario += linea.canje && Number(o.incluida_en_canje) ? 0 : Number(o.precio_extra);
    }
    return unitario * linea.cantidad;
  }

  // ---------------------------------------------------------- Pestañas de categoría

  const pestanas = raiz.querySelectorAll('[data-categoria][role="tab"]');
  const tarjetas = raiz.querySelectorAll('[data-producto]');
  function mostrarCategoria(id) {
    pestanas.forEach((b) => {
      const activa = b.dataset.categoria === id;
      b.classList.toggle('activo', activa);
      b.setAttribute('aria-selected', activa ? 'true' : 'false');
    });
    tarjetas.forEach((t) => { t.hidden = id !== 'todas' && t.dataset.categoria !== id; });
  }
  pestanas.forEach((b) => b.addEventListener('click', () => mostrarCategoria(b.dataset.categoria)));
  if (pestanas.length) mostrarCategoria(pestanas[0].dataset.categoria);

  // ---------------------------------------------------------- Panel de opciones

  const modal = document.getElementById('modal-opciones');
  const formOpciones = document.getElementById('form-opciones');
  const contGrupos = document.getElementById('modal-grupos');
  const salidaCantidad = document.getElementById('modal-cantidad');
  const botonAgregar = document.getElementById('modal-agregar');
  let actual = null; // { id_producto, cantidad, canje, indice }

  function lineaDelModal() {
    const opciones = [...contGrupos.querySelectorAll('input[data-opcion]:checked')]
      .map((i) => Number(i.value)).filter(Boolean);
    const nota = contGrupos.querySelector('[name="nota"]');
    return {
      id_producto: actual.id_producto,
      cantidad: actual.cantidad,
      opciones,
      nota: nota ? nota.value.trim() : '',
      canje: actual.canje,
    };
  }

  function refrescarModal() {
    salidaCantidad.textContent = actual.cantidad;
    const campoCantidad = formOpciones.querySelector('[name="cantidad"]');
    if (campoCantidad) campoCantidad.value = actual.cantidad;
    const texto = actual.indice === null ? textos.agregar : textos.actualizar;
    botonAgregar.textContent = texto + ' · ' + dinero(precioLinea(lineaDelModal()));
  }

  function abrirModal(idProducto, linea, indice, canje) {
    const p = productos[idProducto];
    actual = { id_producto: Number(idProducto), cantidad: linea ? linea.cantidad : 1, canje: !!canje, indice: indice ?? null };
    document.getElementById('modal-titulo').textContent = p.nombre;
    contGrupos.replaceChildren();

    if (modo === 'cliente') {
      formOpciones.querySelector('[name="id_producto"]').value = idProducto;
      formOpciones.querySelector('[name="canje"]').value = canje ? '1' : '0';
    }

    for (const idGrupo of p.grupos) {
      const g = grupos[idGrupo];
      if (!g || !g.opciones.length) continue;
      const fs = crear('fieldset', 'grupo-opciones');
      const leyenda = crear('legend', 'etiqueta-campo', g.nombre);
      if (g.seleccion === 'varias') leyenda.append(crear('small', '', ' · ' + textos.varias));
      else if (Number(g.obligatorio)) leyenda.append(crear('small', '', ' · ' + textos.obligatorio));
      fs.append(leyenda);
      const lista = crear('div', 'opciones-toque');
      g.opciones.forEach((o, i) => {
        const etiqueta = crear('label', 'opcion-toque');
        const input = document.createElement('input');
        input.type = g.seleccion === 'una' ? 'radio' : 'checkbox';
        input.name = g.seleccion === 'una' ? 'opciones[g' + idGrupo + ']' : 'opciones[]';
        input.value = o.id_opcion;
        input.dataset.opcion = '1';
        if (linea) input.checked = linea.opciones.includes(Number(o.id_opcion));
        else input.checked = g.seleccion === 'una' && Number(g.obligatorio) && i === 0;
        if (g.seleccion === 'una' && Number(g.obligatorio)) input.required = true;
        const texto = crear('span', '', o.nombre);
        const gratis = actual.canje && Number(o.incluida_en_canje);
        const extra = Number(o.precio_extra);
        if (gratis) texto.append(crear('small', '', ' · ' + textos.incluida));
        else if (extra > 0) texto.append(crear('small', '', ' +' + dinero(extra)));
        etiqueta.append(input, texto);
        lista.append(etiqueta);
      });
      fs.append(lista);
      contGrupos.append(fs);
    }

    const campoNota = crear('div', 'campo');
    const idNota = 'nota-linea';
    const labelNota = crear('label', '', textos.nota);
    labelNota.htmlFor = idNota;
    const inputNota = document.createElement('input');
    inputNota.type = 'text';
    inputNota.id = idNota;
    inputNota.name = 'nota';
    inputNota.maxLength = 120;
    inputNota.placeholder = textos.nota_ayuda;
    inputNota.value = linea ? linea.nota : '';
    campoNota.append(labelNota, inputNota);
    contGrupos.append(campoNota);

    // Un canje es siempre de una sola bebida
    formOpciones.querySelector('.cantidad-control').hidden = actual.canje;
    refrescarModal();
    modal.showModal();
  }

  contGrupos.addEventListener('change', refrescarModal);
  formOpciones.querySelectorAll('[data-cantidad]').forEach((b) => b.addEventListener('click', () => {
    actual.cantidad = Math.min(50, Math.max(1, actual.cantidad + Number(b.dataset.cantidad)));
    refrescarModal();
  }));
  modal.querySelectorAll('[data-cerrar]').forEach((b) => b.addEventListener('click', () => modal.close()));
  modal.addEventListener('click', (ev) => { if (ev.target === modal) modal.close(); });

  // ---------------------------------------------------------- Modo cliente

  if (modo === 'cliente') {
    raiz.querySelectorAll('[data-abrir]').forEach((b) => b.addEventListener('click', () => {
      abrirModal(b.dataset.abrir, null, null, b.dataset.canje === '1');
    }));
    return;
  }

  // ---------------------------------------------------------- Modo caja

  const formVenta = document.getElementById('form-venta');
  const campoLineas = document.getElementById('lineas');
  const listaCarrito = document.getElementById('lineas-carrito');
  const totalCarrito = document.getElementById('total-carrito');
  let carrito = [];
  try {
    carrito = JSON.parse(campoLineas.value || '[]').filter((l) => productos[l.id_producto]);
    carrito.forEach((l) => { l.opciones = (l.opciones || []).map(Number); l.cantidad = Number(l.cantidad) || 1; });
  } catch (e) { carrito = []; }

  function guardar() {
    campoLineas.value = JSON.stringify(carrito);
    listaCarrito.replaceChildren();
    if (!carrito.length) listaCarrito.append(crear('li', 'carrito-vacio', textos.vacio));
    carrito.forEach((linea, i) => {
      const p = productos[linea.id_producto];
      const li = crear('li', 'linea-carrito');
      const info = crear('button', 'linea-info');
      info.type = 'button';
      info.title = textos.editar;
      info.append(crear('strong', '', linea.cantidad + ' × ' + p.nombre));
      const opciones = linea.opciones.map((id) => (buscarOpcion(id) || {}).nombre).filter(Boolean).join(', ');
      if (opciones) info.append(crear('span', 'linea-opciones', opciones));
      if (linea.nota) info.append(crear('span', 'linea-nota', '“' + linea.nota + '”'));
      info.addEventListener('click', () => abrirModal(linea.id_producto, linea, i, false));
      const precio = crear('span', 'linea-precio', dinero(precioLinea(linea)));
      const quitar = crear('button', 'boton boton-texto linea-quitar', '✕');
      quitar.type = 'button';
      quitar.setAttribute('aria-label', textos.quitar + ' ' + p.nombre);
      quitar.addEventListener('click', () => { carrito.splice(i, 1); guardar(); });
      li.append(info, precio, quitar);
      listaCarrito.append(li);
    });
    totalCarrito.textContent = dinero(carrito.reduce((s, l) => s + precioLinea(l), 0));
  }

  tarjetas.forEach((b) => b.addEventListener('click', () => {
    const p = productos[b.dataset.producto];
    const conOpciones = p.grupos.some((g) => grupos[g] && grupos[g].opciones.length);
    if (!conOpciones) {
      // Sin opciones (repostería): se agrega directo o suma uno a la línea igual
      const igual = carrito.find((l) => l.id_producto === Number(p.id_producto) && !l.opciones.length && !l.nota);
      if (igual) igual.cantidad = Math.min(50, igual.cantidad + 1);
      else carrito.push({ id_producto: Number(p.id_producto), cantidad: 1, opciones: [], nota: '', canje: false });
      guardar();
      return;
    }
    abrirModal(b.dataset.producto, null, null, false);
  }));

  formOpciones.addEventListener('submit', (ev) => {
    ev.preventDefault();
    const linea = lineaDelModal();
    if (actual.indice === null) carrito.push(linea);
    else carrito[actual.indice] = linea;
    modal.close();
    guardar();
  });

  formVenta.addEventListener('submit', (ev) => {
    if (!carrito.length) {
      ev.preventDefault();
      listaCarrito.querySelector('.carrito-vacio')?.classList.add('resaltar');
      return;
    }
    const nombre = document.getElementById('nombre_cliente');
    if (!nombre.value.trim()) {
      ev.preventDefault();
      nombre.focus();
    }
  });

  guardar();
})();
