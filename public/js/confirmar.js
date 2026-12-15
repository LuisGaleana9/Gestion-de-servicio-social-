// Pide confirmación antes de enviar formularios marcados con data-confirm.
// Sustituye a los onsubmit="return confirm(...)" inline, que la CSP bloquea.
document.addEventListener('submit', function (event) {
    const form = event.target;
    const mensaje = form.dataset ? form.dataset.confirm : null;

    if (mensaje && !window.confirm(mensaje)) {
        event.preventDefault();
    }
});
