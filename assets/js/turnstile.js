/*
  Captcha del formulario de contacto (Cloudflare Turnstile).

  Se pinta a mano, y no con la clase cf-turnstile, porque su tema
  automático sigue al del sistema operativo y aquí manda el botón
  de cambiar tema: al pulsarlo hay que volver a pintarlo.
*/
window.iniciarTurnstile = function () {
  const contenedor = document.getElementById("turnstile");
  if (!contenedor) return;

  const raiz = document.documentElement;
  let widget;

  function pintar() {
    if (widget) turnstile.remove(widget);
    widget = turnstile.render(contenedor, {
      sitekey: contenedor.dataset.sitekey,
      theme: raiz.getAttribute("data-bs-theme") === "light" ? "light" : "dark",
      // El ancho flexible no baja de 300px y en móvil se saldría del formulario
      size: contenedor.clientWidth < 300 ? "compact" : "flexible",
      language: "es",
    });
  }

  pintar();
  new MutationObserver(pintar).observe(raiz, { attributeFilter: ["data-bs-theme"] });
};
