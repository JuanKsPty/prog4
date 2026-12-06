// Confirmación de acciones peligrosas (eliminar, cancelar pedido).
// Los formularios con data-confirmar abren #modal-confirmar en lugar de confirm():
// el mensaje y los dos botones vienen del formulario, y el foco empieza en
// "No", la opción segura. Sin JavaScript el formulario se envía igual y el
// servidor sigue validando todo.
(() => {
  const modal = document.getElementById('modal-confirmar');
  if (!modal || typeof modal.showModal !== 'function') return;

  const mensaje = modal.querySelector('[data-mensaje]');
  const aviso = modal.querySelector('[data-irreversible]');
  const si = modal.querySelector('[data-si]');
  const no = modal.querySelector('[data-no]');
  let pendiente = null;

  document.addEventListener('submit', (evento) => {
    const form = evento.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirmar) return;
    if (form.dataset.confirmado === '1') return;
    evento.preventDefault();
    pendiente = form;
    mensaje.textContent = form.dataset.confirmar;
    si.textContent = form.dataset.confirmarSi;
    no.textContent = form.dataset.confirmarNo;
    aviso.hidden = !('confirmarIrreversible' in form.dataset);
    modal.showModal();
    no.focus();
  });

  si.addEventListener('click', () => {
    if (!pendiente) return;
    const form = pendiente;
    pendiente = null;
    form.dataset.confirmado = '1';
    si.disabled = true;
    modal.close();
    // submit() no vuelve a disparar el evento submit, así que no se pregunta dos veces
    HTMLFormElement.prototype.submit.call(form);
  });

  no.addEventListener('click', () => modal.close());
  modal.addEventListener('close', () => {
    pendiente = null;
    si.disabled = false;
  });
  // Un clic en el fondo oscuro cierra la ventana sin hacer nada
  modal.addEventListener('click', (evento) => {
    if (evento.target === modal) modal.close();
  });
})();
