<?php
$titulo = 'Cine: gestión de cartelera con Laravel | Álvaro Martínez';
$descripcion = 'Aplicación web en Laravel para gestionar la cartelera de un cine: catálogo público, panel de administración, promociones y avisos por Telegram.';
$ruta = '/proyectos/cine/';
$imagen = '/img/projects/cine-catalogo.webp';
require __DIR__ . '/../../includes/cabecera.php';
?>
  <main class="page">
    <div class="container">
      <a class="cmd-link" href="/#projects">← proyectos</a>
      <h1 class="page-title">Cine</h1>
      <p class="page-lede">Aplicación para gestionar la cartelera de un cine: el público consulta las películas y el administrador mantiene todo al día desde su panel.</p>
      <div class="project-tags">
        <span class="tag">Laravel</span>
        <span class="tag">MySQL</span>
        <span class="tag">Tailwind CSS</span>
      </div>
      <div class="hero-actions">
        <a class="btn boton" href="https://alvaromartinez.dev/cine" target="_blank" rel="noopener noreferrer">ver demo</a>
        <a class="btn boton" href="https://github.com/amartinezdev/cine" target="_blank" rel="noopener noreferrer">ver código</a>
      </div>

      <h2 class="page-subtitle">qué hace</h2>
      <div class="ficha">
        <div class="shots">
          <img src="/img/projects/cine-catalogo.webp" srcset="/img/projects/cine-catalogo-600.webp 600w, /img/projects/cine-catalogo.webp 1200w" sizes="(min-width: 992px) 520px, 94vw" alt="Catálogo público de la aplicación Cine, con buscador y películas agrupadas por género" width="1200" height="798" fetchpriority="high" />
          <img src="/img/projects/cine-ficha.webp" srcset="/img/projects/cine-ficha-600.webp 600w, /img/projects/cine-ficha.webp 1200w" sizes="(min-width: 992px) 520px, 94vw" alt="Ficha de una película en la aplicación Cine, con duración, puntuación, precio y sinopsis" width="1200" height="725" loading="lazy" />
        </div>
        <ul class="tarjetas">
          <li class="tarjeta">
            <?= icono('pelicula') ?>
            <div>
              <h3>Muestra la cartelera</h3>
              <p>Catálogo abierto a todo el mundo, con las películas agrupadas por género y una ficha para cada una.</p>
            </div>
          </li>
          <li class="tarjeta">
            <?= icono('lupa') ?>
            <div>
              <h3>Busca y filtra</h3>
              <p>Encuentra películas por título o por género.</p>
            </div>
          </li>
          <li class="tarjeta">
            <?= icono('lista') ?>
            <div>
              <h3>Gestiona las películas</h3>
              <p>El administrador crea, edita y borra películas y géneros, y sube los carteles.</p>
            </div>
          </li>
          <li class="tarjeta">
            <?= icono('etiqueta') ?>
            <div>
              <h3>Lanza promociones</h3>
              <p>Cada promoción tiene fecha de inicio y de fin, y sale como aviso en la web mientras está activa. Al caducar se desactiva sola.</p>
            </div>
          </li>
          <li class="tarjeta">
            <?= icono('avion') ?>
            <div>
              <h3>Avisa por Telegram</h3>
              <p>Al publicar una promoción, manda el aviso a un canal de Telegram automáticamente.</p>
            </div>
          </li>
          <li class="tarjeta">
            <?= icono('usuario') ?>
            <div>
              <h3>Controla el acceso</h3>
              <p>Registro, verificación del correo y recuperación de contraseña, con permisos distintos para usuarios y administradores.</p>
            </div>
          </li>
        </ul>
      </div>
    </div>
  </main>

<?php require __DIR__ . '/../../includes/pie.php'; ?>
