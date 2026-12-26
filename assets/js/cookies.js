/*
  Permiso para Google Analytics.

  Nada de Google se carga hasta que el visitante acepta. Su respuesta se
  guarda un año en localStorage y se puede cambiar desde /privacidad/ con
  el botón [data-cookies].

  Solo miden visitas las páginas que cargan este script con data-analitica.
*/
(function () {
  var ANALYTICS = "G-5GK9N4DJD2";
  var TAG_MANAGER = "GTM-TGNZRFLL";
  var CLAVE = "cookies";
  var UN_ANIO = 365 * 24 * 60 * 60 * 1000;

  var mide = document.currentScript.hasAttribute("data-analitica");
  var aviso = null;

  function leer() {
    try {
      var guardado = JSON.parse(localStorage.getItem(CLAVE));
      if (guardado && Date.now() - guardado.fecha < UN_ANIO) return guardado.valor;
    } catch (e) {}
    return null;
  }

  function guardar(valor) {
    try {
      localStorage.setItem(CLAVE, JSON.stringify({ valor: valor, fecha: Date.now() }));
    } catch (e) {}
  }

  function cargar(url) {
    var script = document.createElement("script");
    script.async = true;
    script.src = url;
    document.head.appendChild(script);
  }

  function activarAnalytics() {
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () {
      window.dataLayer.push(arguments);
    };
    window.gtag("js", new Date());
    window.gtag("config", ANALYTICS);
    window.dataLayer.push({ "gtm.start": Date.now(), event: "gtm.js" });
    cargar("https://www.googletagmanager.com/gtag/js?id=" + ANALYTICS);
    cargar("https://www.googletagmanager.com/gtm.js?id=" + TAG_MANAGER);
  }

  // Las de quien aceptó y cambia de idea, o de antes de que hubiera aviso.
  // Google las pone en el dominio raíz, así que se borran también ahí.
  function borrarCookies() {
    var dominios = ["", "; domain=" + location.hostname, "; domain=." + location.hostname.replace(/^www\./, "")];
    document.cookie.split(";").forEach(function (cookie) {
      var nombre = cookie.split("=")[0].trim();
      if (!/^_ga(_|$)/.test(nombre)) return;
      dominios.forEach(function (dominio) {
        document.cookie = nombre + "=; Max-Age=0; path=/" + dominio;
      });
    });
  }

  function responder(valor) {
    guardar(valor);
    aviso.remove();
    aviso = null;
    if (valor === "no") borrarCookies();
    else if (mide) activarAnalytics();
    mostrarEleccion();
  }

  function preguntar() {
    if (aviso) return;
    aviso = document.createElement("section");
    aviso.className = "aviso-cookies";
    aviso.setAttribute("aria-label", "Aviso de cookies");
    aviso.innerHTML =
      "<p>¿Me dejas contar tu visita con Google Analytics? Usa cookies. " +
      '<a href="/privacidad/#cookies">Más información</a></p>' +
      '<div><button type="button" class="btn boton" data-valor="no">rechazar</button>' +
      '<button type="button" class="btn boton" data-valor="si">aceptar</button></div>';
    aviso.addEventListener("click", function (evento) {
      var boton = evento.target.closest("[data-valor]");
      if (boton) responder(boton.dataset.valor);
    });
    document.body.appendChild(aviso);
  }

  // En /privacidad/: qué ha elegido y el botón para cambiarlo
  function mostrarEleccion() {
    var estado = document.querySelector("[data-cookies-estado]");
    if (!estado) return;
    estado.textContent = { si: "Ahora mismo las tienes aceptadas.", no: "Ahora mismo las tienes rechazadas." }[leer()] || "Todavía no has elegido.";
  }

  var cambiar = document.querySelector("[data-cookies]");
  if (cambiar) {
    cambiar.hidden = false;
    cambiar.addEventListener("click", function () {
      preguntar();
      aviso.querySelector("button").focus();
    });
  }
  mostrarEleccion();

  var valor = leer();
  if (valor !== "si") borrarCookies();
  if (mide && valor === "si") activarAnalytics();
  if (mide && valor === null) preguntar();
})();
