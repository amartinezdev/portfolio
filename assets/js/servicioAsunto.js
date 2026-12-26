/*
  Los enlaces de /servicios llevan al formulario de la portada con el
  asunto en la dirección (/?asunto=...#contact): quien llega se encuentra
  medio formulario hecho, y cada mensaje dice de qué servicio viene.

  El formulario no está en el DOM cuando acaba de enviarse (ver el
  bloque PHP de #contact), así que puede no haber campo que rellenar.
*/
const campoAsunto = document.getElementById("asunto");
const asuntoPedido = new URLSearchParams(window.location.search).get("asunto");

if (campoAsunto && asuntoPedido && !campoAsunto.value) {
  campoAsunto.value = asuntoPedido.slice(0, 120);
}
