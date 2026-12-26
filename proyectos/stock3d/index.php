<?php
$titulo = 'Stock3D: control de stock de filamento 3D | Álvaro Martínez';
$descripcion = 'Stock3D es una aplicación full stack para controlar el inventario de filamento de impresión 3D: rollos, consumo, ventas e histórico.';
$ruta = '/proyectos/stock3d/';
$imagen = '/img/projects/stock3d-panel.webp';
require __DIR__ . '/../../includes/cabecera.php';
?>
  <main class="page">
    <div class="container">
      <a class="cmd-link" href="/#projects">← proyectos</a>
      <h1 class="page-title">Stock3D</h1>
      <p class="page-lede">Aplicación para un cliente que imprime en 3D: sabe en todo momento qué rollos tiene, cuánto material le queda y qué ha vendido.</p>
      <div class="project-tags">
        <span class="tag">Spring Boot</span>
        <span class="tag">Angular</span>
        <span class="tag">PostgreSQL</span>
        <span class="tag">Docker</span>
      </div>
      <div class="hero-actions">
        <a class="btn boton" href="https://github.com/amartinezdev/stock3d-app" target="_blank" rel="noopener noreferrer">ver código</a>
      </div>

      <img class="page-image" src="/img/projects/stock3d-panel.webp" srcset="/img/projects/stock3d-panel-600.webp 600w, /img/projects/stock3d-panel.webp 1200w" sizes="(min-width: 1140px) 1100px, 94vw" alt="Panel principal de Stock3D, con los rollos cerrados, el material en uso y el consumo de los últimos 14 días" width="1200" height="725" fetchpriority="high" />

      <h2 class="page-subtitle">qué hace</h2>
      <ul class="tarjetas tarjetas-3">
        <li class="tarjeta">
          <?= icono('rollo') ?>
          <div>
            <h3>Controla los rollos</h3>
            <p>Registra las entradas de rollos cerrados y, al abrir uno, lleva la cuenta de los gramos que quedan.</p>
          </div>
        </li>
        <li class="tarjeta">
          <?= icono('campana') ?>
          <div>
            <h3>Avisa de lo que se acaba</h3>
            <p>El panel muestra el material con menos gramos, el valor del inventario y el consumo de los últimos 14 días.</p>
          </div>
        </li>
        <li class="tarjeta">
          <?= icono('etiqueta') ?>
          <div>
            <h3>Registra las ventas</h3>
            <p>Vende rollos enteros al precio que decidas y suma los ingresos.</p>
          </div>
        </li>
        <li class="tarjeta">
          <?= icono('reloj') ?>
          <div>
            <h3>Guarda el histórico</h3>
            <p>Cada entrada, consumo y venta queda registrada con su fecha, y se puede filtrar por tipo.</p>
          </div>
        </li>
        <li class="tarjeta">
          <?= icono('escudo') ?>
          <div>
            <h3>Evita errores</h3>
            <p>No deja abrir un rollo que no tienes, gastar más gramos de los que quedan ni vender más de lo que hay.</p>
          </div>
        </li>
        <li class="tarjeta">
          <?= icono('usuario') ?>
          <div>
            <h3>Separa las cuentas</h3>
            <p>Cada usuario ve solo su inventario, y solo el administrador puede cambiar el catálogo.</p>
          </div>
        </li>
      </ul>

      <div class="shots">
        <figure>
          <img src="/img/projects/stock3d-en-uso.webp" srcset="/img/projects/stock3d-en-uso-600.webp 600w, /img/projects/stock3d-en-uso.webp 1200w" sizes="(min-width: 1140px) 1100px, 94vw" alt="Material en uso, con los gramos que quedan de cada rollo" width="1200" height="433" loading="lazy" />
          <figcaption>Material en uso, con los gramos que quedan de cada rollo</figcaption>
        </figure>
        <figure>
          <img src="/img/projects/stock3d-movimientos.webp" srcset="/img/projects/stock3d-movimientos-600.webp 600w, /img/projects/stock3d-movimientos.webp 1200w" sizes="(min-width: 1140px) 1100px, 94vw" alt="Histórico de entradas, consumos y ventas" width="1200" height="725" loading="lazy" />
          <figcaption>Histórico de entradas, consumos y ventas</figcaption>
        </figure>
      </div>
    </div>
  </main>

<?php require __DIR__ . '/../../includes/pie.php'; ?>
