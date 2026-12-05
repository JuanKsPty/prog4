// Consulta api/ cada 10 s: la Cola de preparación (vistas/php/api_cola.php) y Seguir pedido
// (vistas/php/api_estado_pedido.php). Todo el texto llega del servidor ya traducido.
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

  // ---------------------------------------------------------- Cola de preparación

  const cola = document.getElementById('cola');
  if (cola) {
    const textos = leerTextos();
    const puedeCambiar = cola.dataset.puedeCambiar === '1';
    const hora = document.getElementById('cola-hora');
    const enlaceListos = document.getElementById('cola-listos');

    const formulario = (pedido, nuevo, texto, clase) => {
      const form = crear('form');
      form.method = 'post';
      form.action = cola.dataset.accion;
      for (const [nombre, valor] of [['csrf', cola.dataset.csrf], ['id_pedido', pedido.id], ['estado', nuevo], ['volver', 'vistas/cola.php']]) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = nombre;
        input.value = valor;
        form.append(input);
      }
      const boton = crear('button', 'boton boton-grande ' + clase, texto);
      boton.type = 'submit';
      form.append(boton);
      return form;
    };

    const tarjeta = (p) => {
      const art = crear('article', 'tarjeta-pedido ' + p.estado);
      art.setAttribute('aria-label', '#' + p.id + ' ' + p.cliente);
      const cabeza = crear('div', 'tarjeta-pedido-cabeza');
      const izquierda = crear('div');
      izquierda.append(crear('div', 'tarjeta-pedido-numero', '#' + p.id), crear('div', 'tarjeta-pedido-cliente', p.cliente));
      const meta = crear('div', 'tarjeta-pedido-meta');
      meta.append(crear('span', 'estado estado-' + p.estado, p.estado_texto));
      if (p.origen === 'app') meta.append(crear('span', 'etiqueta etiqueta-app', textos.app));
      meta.append(crear('span', 'espera' + (p.minutos >= 10 ? ' tarde' : ''), textos.minutos.replace('{n}', p.minutos)));
      cabeza.append(izquierda, meta);
      art.append(cabeza);
      if (p.carro) art.append(crear('div', 'carro', textos.carro.replace('{carro}', p.carro)));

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

      if (puedeCambiar) {
        const acciones = crear('div', 'tarjeta-pedido-acciones');
        if (p.estado === 'recibido') acciones.append(formulario(p, 'en_preparacion', textos.empezar, 'boton-principal'));
        if (p.estado === 'en_preparacion') acciones.append(formulario(p, 'listo', textos.listo, 'boton-secundario'));
        art.append(acciones);
      }
      return art;
    };

    const pintar = (datos) => {
      cola.replaceChildren();
      if (!datos.pedidos.length) cola.append(crear('p', 'vacio cola-vacia', textos.vacia));
      datos.pedidos.forEach((p) => cola.append(tarjeta(p)));
      if (enlaceListos) enlaceListos.textContent = textos.listos.replace('{n}', datos.listos);
      if (hora) hora.textContent = textos.actualizado.replace('{hora}', datos.hora);
    };

    const actualizar = async () => {
      try {
        pintar(await pedir(cola.dataset.api));
      } catch (e) {
        if (hora && e.message !== 'sesion') hora.textContent = textos.error;
      }
    };
    actualizar();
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
