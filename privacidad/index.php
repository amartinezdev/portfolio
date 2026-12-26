<?php
$titulo = 'Política de privacidad | Álvaro Martínez';
$descripcion = 'Qué datos recoge esta web cuando la visitas o me escribes por el formulario, para qué los uso y cómo pedirme que los borre.';
$ruta = '/privacidad/';
$imagen = '/img/brand/og-terminal.png';
require __DIR__ . '/../includes/cabecera.php';
?>
  <main class="page">
    <div class="container page-text">
      <h1 class="page-title">privacidad/</h1>
      <p class="page-lede">Si me escribes, uso tus datos solo para responderte. No los vendo ni los uso para publicidad.</p>

      <h2 class="page-subtitle">quién trata tus datos</h2>
      <p>Álvaro Martínez, desde Murcia (España). Para cualquier duda sobre tus datos, escríbeme a <a href="mailto:alvaromartinezdev@gmail.com">alvaromartinezdev@gmail.com</a>.</p>

      <h2 class="page-subtitle">el formulario de contacto</h2>
      <ul>
        <li><strong>Qué recojo:</strong> tu nombre, apellidos, correo, el asunto y el mensaje. Todos los campos son necesarios para poder responderte.</li>
        <li><strong>Para qué:</strong> para contestarte y, si me lo pides, prepararte un presupuesto.</li>
        <li><strong>Con qué base legal:</strong> tu consentimiento al enviar el mensaje o, si pides un presupuesto, los pasos previos a un posible contrato.</li>
        <li><strong>Dónde acaban:</strong> me llegan por correo. La web no los guarda en ninguna base de datos.</li>
        <li><strong>Cuánto tiempo:</strong> el necesario para atender tu consulta y lo que surja de ella. Puedes pedirme que los borre antes.</li>
      </ul>

      <h2 class="page-subtitle">quién más interviene</h2>
      <ul>
        <li><strong>El alojamiento de la web:</strong> envía el correo y registra datos técnicos de las visitas, como la dirección IP.</li>
        <li><strong>Google:</strong> recibo los mensajes en Gmail, y, solo si lo aceptas, Google Analytics y Tag Manager cuentan las visitas de la portada. La herramienta Knit3D también carga de Google sus tipografías.</li>
        <li><strong>Cloudflare:</strong> su captcha (Turnstile) analiza datos técnicos de tu navegador para distinguir personas de bots. Lo uso por mi interés legítimo en evitar el spam.</li>
        <li><strong>jsDelivr:</strong> sirve parte del código de la página, así que recibe tu dirección IP al cargarla.</li>
      </ul>
      <p>Algunos de estos servicios pueden tratar datos fuera de la Unión Europea. Google y Cloudflare están adheridos al Marco de Privacidad de Datos entre la UE y Estados Unidos.</p>

      <h2 class="page-subtitle" id="cookies">cookies y almacenamiento</h2>
      <ul>
        <li><strong>PHPSESSID:</strong> hace funcionar el formulario y limita los envíos repetidos. Se borra al cerrar el navegador.</li>
        <li><strong>_ga y _ga_…:</strong> son de Google Analytics y sirven para contar visitas. Solo se usan si das tu consentimiento y duran hasta dos años.</li>
        <li><strong>theme:</strong> recuerda si prefieres el tema claro o el oscuro. Se queda en tu navegador y no se envía a nadie.</li>
        <li><strong>cookies:</strong> recuerda durante un año si aceptaste o rechazaste Google Analytics. También se queda en tu navegador.</li>
      </ul>
      <p>Puedes cambiar de idea cuando quieras. Si las rechazas, se borran las de Google Analytics. <span data-cookies-estado></span></p>
      <button type="button" class="btn boton" data-cookies hidden>cambiar mi elección</button>

      <h2 class="page-subtitle">tus derechos</h2>
      <p>Puedes pedirme que te diga qué datos tuyos tengo, que los corrija, que los borre o que te los entregue. También puedes oponerte a su uso, limitarlo o retirar tu consentimiento cuando quieras. Basta con un correo a <a href="mailto:alvaromartinezdev@gmail.com">alvaromartinezdev@gmail.com</a>.</p>
      <p>Si crees que no he tratado bien tus datos, puedes reclamar ante la <a href="https://www.aepd.es/" target="_blank" rel="noopener noreferrer">Agencia Española de Protección de Datos</a>.</p>

      <p class="page-note">Última actualización: 26 de diciembre de 2026.</p>
    </div>
  </main>
  <script src="/assets/js/cookies.js?v=20270101c" defer></script>
<?php require __DIR__ . '/../includes/pie.php'; ?>
