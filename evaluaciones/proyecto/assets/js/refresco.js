// Consulta api/ cada 10 s: el tablero de Pedidos (vistas/api/tablero.php) y Seguir pedido
// (vistas/api/estado-pedido.php). Todo el texto llega del servidor ya traducido.
(function () {
  'use strict';

  const INTERVALO = 10000;
  const crear = (etiqueta, clase, texto) => {
    const el = document.createElement(etiqueta);
    if (clase) el.className = clase;
    if (texto !== undefined) el.textContent = texto;
    return el;
  };
  const leerTextos = () => {
    const el = document.getElementById('textos');
    return el ? JSON.parse(el.textContent) : {};
  };

  async function pedir(url) {
    const respuesta = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store', credentials: 'same-origin' });
    if (respuesta.status === 401) { window.location.reload(); throw new Error('sesion'); }
    if (!respuesta.ok) throw new Error('HTTP ' + respuesta.status);
    return respuesta.json();
  }

  // ---------------------------------------------------------- Tablero de Pedidos

  const tablero = document.getElementById('tablero');
  if (tablero) {
    const textos = leerTextos();
    const d = tablero.dataset;
    const puedePreparar = d.puedePreparar === '1';
    const puedeCancelar = d.puedeCancelar === '1';
    const hora = document.getElementById('tablero-hora');
    const columnas = {};
    tablero.querySelectorAll('[data-columna]').forEach((col) => {
      columnas[col.dataset.columna] = { tarjetas: col.querySelector('[data-tarjetas]'), cuenta: col.querySelector('[data-cuenta]') };
    });

    // Cada botón es un formulario POST, igual que sin JavaScript; el servidor valida el rol y la transición
    const formulario = (accion, campos, texto, clase) => {
      const form = crear('form');
      form.method = 'post';
      form.action = accion;
      for (const [nombre, valor] of [['csrf', d.csrf], ['volver', d.volver], ...campos]) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = nombre;
        input.value = valor;
        form.append(input);
      }
      const boton = crear('button', 'boton ' + clase, texto);
      boton.type = 'submit';
      form.append(boton);
      return form;
    };
    const cambiar = (p, nuevo, texto, clase) =>
      formulario(d.cambiar, [['id_pedido', p.id], ['estado', nuevo]], texto, 'boton-grande ' + clase);

    const tarjeta = (p) => {
      const art = crear('article', 'tarjeta-pedido ' + p.estado);
      art.setAttribute('aria-label', '#' + p.id + ' ' + p.cliente);
      const cabeza = crear('div', 'tarjeta-pedido-cabeza');
      const izquierda = crear('div');
      izquierda.append(crear('div', 'tarjeta-pedido-numero', '#' + p.id), crear('div', 'tarjeta-pedido-cliente', p.cliente));
      const meta = crear('div', 'tarjeta-pedido-meta');
      if (p.origen === 'app') meta.append(crear('span', 'etiqueta etiqueta-app', textos.app));
      meta.append(crear('span', 'espera' + (p.minutos >= 10 ? ' tarde' : ''), textos.minutos.replace('{n}', p.minutos)));
      cabeza.append(izquierda, meta);
      art.append(cabeza);
      if (p.carro) art.append(crear('div', 'carro', textos.carro.replace('{carro}', p.carro)));
      else if (p.estado === 'listo') art.append(crear('div', 'carro carro-mostrador', textos.mostrador));

      const lista = crear('ul', 'tarjeta-pedido-lineas');
      for (const l of p.lineas) {
        const li = crear('li');
        li.append(crear('strong', '', l.cantidad + ' × ' + l.producto));
        if (l.canje) li.append(' ', crear('span', 'etiqueta', textos.canje));
        if (l.opciones) li.append(crear('span', 'linea-opciones', l.opciones));
        if (l.nota) li.append(crear('span', 'linea-nota', '“' + l.nota + '”'));
        lista.append(li);
      }
      art.append(lista);
      if (p.reventa > 0) art.append(crear('p', 'reventa', textos.reventa.replace('{n}', p.reventa)));

      const acciones = crear('div', 'tarjeta-pedido-acciones');
      if (p.estado === 'recibido' && puedePreparar) acciones.append(cambiar(p, 'en_preparacion', textos.empezar, 'boton-principal'));
      if (p.estado === 'en_preparacion' && puedePreparar) acciones.append(cambiar(p, 'listo', textos.listo, 'boton-secundario'));
      if (p.estado === 'listo') {
        acciones.append(crear('p', 'tarjeta-pedido-total', textos.total + ': ' + p.total + ' · ' + p.pago));
        acciones.append(cambiar(p, 'entregado', textos.entregar, 'boton-secundario'));
      }
      if (p.estado === 'recibido' && puedeCancelar) {
        // Lo confirma la ventana de assets/js/confirmar.js, como en el historial
        const cancelar = formulario(d.cancelar, [['id_pedido', p.id]], textos.cancelar, 'boton-chico boton-texto boton-cancelar');
        cancelar.dataset.confirmar = textos.confirmar_cancelar.replace('{numero}', p.id);
        cancelar.dataset.confirmarSi = textos.si_cancelar;
        cancelar.dataset.confirmarNo = textos.no_cancelar;
        cancelar.dataset.confirmarIrreversible = '';
        acciones.append(cancelar);
      }
      if (acciones.childElementCount) art.append(acciones);
      return art;
    };

    const pintar = (datos) => {
      for (const [estado, col] of Object.entries(columnas)) {
        const pedidos = datos.pedidos.filter((p) => p.estado === estado);
        col.tarjetas.replaceChildren(...pedidos.map(tarjeta));
        if (!pedidos.length) col.tarjetas.append(crear('p', 'vacio tablero-vacia', textos.vacia));
        col.cuenta.textContent = pedidos.length;
      }
      if (hora) hora.textContent = textos.actualizado.replace('{hora}', datos.hora);
    };

    const actualizar = async () => {
      try {
        pintar(await pedir(d.api));
      } catch (e) {
        if (hora && e.message !== 'sesion') hora.textContent = textos.error;
      }
    };
    // Primero los datos que trae la página (sin esperar al servidor) y luego cada 10 s
    const iniciales = document.getElementById('tablero-datos');
    if (iniciales) pintar(JSON.parse(iniciales.textContent));
    else actualizar();
    setInterval(actualizar, INTERVALO);
  }

  // ---------------------------------------------------------- Seguir pedido (cliente)

  const seguimiento = document.querySelector('[data-seguimiento]');
  if (seguimiento) {
    const FINALES = ['entregado', 'cancelado'];
    let temporizador = null;

    const pintar = (datos) => {
      seguimiento.dataset.estado = datos.estado;
      seguimiento.querySelectorAll('[data-campo]').forEach((el) => {
        if (datos[el.dataset.campo] !== undefined) el.textContent = datos[el.dataset.campo];
      });
      const insignia = seguimiento.querySelector('[data-insignia]');
      if (insignia) {
        const grande = insignia.classList.contains('estado-grande');
        insignia.className = 'estado estado-' + datos.estado + (grande ? ' estado-grande' : '');
      }
      seguimiento.querySelectorAll('[data-paso]').forEach((li) => {
        const paso = Number(li.dataset.paso);
        li.classList.toggle('hecho', paso < datos.paso);
        li.classList.toggle('actual', paso === datos.paso);
      });
      seguimiento.querySelectorAll('[data-si-estado]').forEach((el) => {
        el.hidden = !el.dataset.siEstado.split(' ').includes(datos.estado);
      });
      if (FINALES.includes(datos.estado) && temporizador) {
        clearInterval(temporizador);
        temporizador = null;
      }
    };

    const actualizar = async () => {
      try { pintar(await pedir(seguimiento.dataset.api)); } catch (e) { /* se reintenta en 10 s */ }
    };
    if (!FINALES.includes(seguimiento.dataset.estado)) temporizador = setInterval(actualizar, INTERVALO);
  }
})();
