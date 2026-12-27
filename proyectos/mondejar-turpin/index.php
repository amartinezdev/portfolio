<?php
$titulo = 'Web de Mondéjar & Turpín Abogados | Álvaro Martínez';
$descripcion = 'Web corporativa a medida para un despacho de abogados de Murcia, sin CMS ni plantillas, con formulario de contacto y SEO técnico.';
$ruta = '/proyectos/mondejar-turpin/';
$imagen = '/img/projects/mondejar-turpin-web.webp';
require __DIR__ . '/../../includes/cabecera.php';
?>
  <main class="page">
    <div class="container">
      <a class="cmd-link" href="/#projects">← proyectos</a>
      <h1 class="page-title">Mondéjar &amp; Turpín</h1>
      <p class="page-lede">Web corporativa de un despacho de abogados de Murcia, hecha a medida y hoy en producción.</p>
      <div class="project-tags">
        <span class="tag">HTML</span>
        <span class="tag">CSS</span>
        <span class="tag">JavaScript</span>
        <span class="tag">PHP</span>
        <span class="tag">SEO</span>
      </div>
      <div class="hero-actions">
        <a class="btn boton" href="https://mondejaryturpin.com" target="_blank" rel="noopener noreferrer">ver web</a>
      </div>

      <h2 class="page-subtitle">qué hace</h2>
      <div class="ficha">
        <div class="shots">
          <img src="/img/projects/mondejar-turpin-web.webp" srcset="/img/projects/mondejar-turpin-web-600.webp 600w, /img/projects/mondejar-turpin-web.webp 1200w" sizes="(min-width: 992px) 520px, 94vw" alt="Portada de la web de Mondéjar y Turpín Abogados" width="1200" height="725" fetchpriority="high" />
          <img src="/img/projects/mondejar-turpin-especialidades.webp" srcset="/img/projects/mondejar-turpin-especialidades-600.webp 600w, /img/projects/mondejar-turpin-especialidades.webp 1200w" sizes="(min-width: 992px) 520px, 94vw" alt="Especialidades del despacho en la web de Mondéjar y Turpín Abogados" width="1200" height="725" loading="lazy" />
        </div>
        <ul class="tarjetas">
          <li class="tarjeta">
            <?= icono('edificio') ?>
            <div>
              <h3>Presenta el despacho</h3>
              <p>Explica sus especialidades, cómo trabajan y resuelve las preguntas frecuentes.</p>
            </div>
          </li>
          <li class="tarjeta">
            <?= icono('sobre') ?>
            <div>
              <h3>Recibe consultas</h3>
              <p>El formulario valida los datos y envía cada consulta al correo del despacho.</p>
            </div>
          </li>
          <li class="tarjeta">
            <?= icono('pantallas') ?>
            <div>
              <h3>Se adapta</h3>
              <p>Funciona en móvil y escritorio, con tema claro y oscuro.</p>
            </div>
          </li>
          <li class="tarjeta">
            <?= icono('lupa') ?>
            <div>
              <h3>Se encuentra</h3>
              <p>Lleva SEO técnico con datos estructurados para que Google entienda la página.</p>
            </div>
          </li>
          <li class="tarjeta">
            <?= icono('candado') ?>
            <div>
              <h3>Cuida la privacidad</h3>
              <p>Las tipografías se sirven desde la propia web y el mapa solo se carga si el visitante lo pide.</p>
            </div>
          </li>
          <li class="tarjeta">
            <?= icono('rayo') ?>
            <div>
              <h3>Va ligera</h3>
              <p>Sin CMS, plantillas ni librerías: solo el código que necesita.</p>
            </div>
          </li>
        </ul>
      </div>
    </div>
  </main>

<?php require __DIR__ . '/../../includes/pie.php'; ?>
