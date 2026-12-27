<?php
$titulo = 'Knit3D: textura de punto para modelos 3D | Álvaro Martínez';
$descripcion = 'Knit3D convierte cualquier modelo STL o 3MF en uno de punto, listo para imprimir en 3D. Funciona en el navegador, sin subir tus archivos.';
$ruta = '/proyectos/knit3d/';
$imagen = '/img/projects/knit3d-1160.webp';
require __DIR__ . '/../../includes/cabecera.php';
?>
  <main class="page">
    <div class="container">
      <a class="cmd-link" href="/#projects">← proyectos</a>
      <h1 class="page-title">Knit3D</h1>
      <p class="page-lede">Convierte cualquier modelo 3D en uno de punto, como si estuviera tejido, y lo deja listo para imprimir.</p>
      <div class="project-tags">
        <span class="tag">JavaScript</span>
        <span class="tag">WebGL</span>
        <span class="tag">Web Workers</span>
      </div>
      <div class="hero-actions">
        <a class="btn boton" href="/knit3d/">ver demo</a>
      </div>

      <h2 class="page-subtitle">qué hace</h2>
      <div class="ficha">
        <div class="shots">
          <img src="/img/projects/knit3d-comparativa.webp" srcset="/img/projects/knit3d-comparativa-600.webp 600w, /img/projects/knit3d-comparativa.webp 1200w" sizes="(min-width: 992px) 520px, 94vw" alt="El osito de ejemplo de Knit3D: a la izquierda el modelo original, liso; a la derecha, tejido" width="1200" height="725" fetchpriority="high" />
          <img src="/img/projects/knit3d-herramienta.webp" srcset="/img/projects/knit3d-herramienta-600.webp 600w, /img/projects/knit3d-herramienta.webp 1200w" sizes="(min-width: 992px) 520px, 94vw" alt="Knit3D en el navegador, con el osito ya tejido y los ajustes del punto a la derecha" width="1200" height="725" loading="lazy" />
        </div>
        <ul class="tarjetas">
          <li class="tarjeta">
            <?= icono('carpeta') ?>
            <div>
              <h3>Abre tus modelos</h3>
              <p>Lee archivos STL y 3MF. Si solo quieres probar, trae un osito de ejemplo.</p>
            </div>
          </li>
          <li class="tarjeta">
            <?= icono('ajustes') ?>
            <div>
              <h3>Ajusta el tejido</h3>
              <p>Eliges el ancho del punto, el relieve, la dirección y el detalle de la malla.</p>
            </div>
          </li>
          <li class="tarjeta">
            <?= icono('pincel') ?>
            <div>
              <h3>Deja zonas lisas</h3>
              <p>Pintas sobre el modelo los ojos, logotipos o botones que no quieres tejer, con simetría si hace falta.</p>
            </div>
          </li>
          <li class="tarjeta">
            <?= icono('cubo') ?>
            <div>
              <h3>Respeta la forma</h3>
              <p>No tapa las ranuras y mantiene plana la base que se apoya en la cama de la impresora.</p>
            </div>
          </li>
          <li class="tarjeta">
            <?= icono('descarga') ?>
            <div>
              <h3>Compara y descarga</h3>
              <p>Cambias entre el original y el tejido en la vista 3D, y lo guardas en 3MF o STL.</p>
            </div>
          </li>
          <li class="tarjeta">
            <?= icono('candado') ?>
            <div>
              <h3>No sube nada</h3>
              <p>Todo el cálculo se hace en tu navegador: los archivos no salen de tu ordenador.</p>
            </div>
          </li>
        </ul>
      </div>
    </div>
  </main>

<?php require __DIR__ . '/../../includes/pie.php'; ?>
