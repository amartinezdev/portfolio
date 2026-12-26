<?php
$titulo = 'Restaurante: pedidos y mesas con PHP y MySQL | Álvaro Martínez';
$descripcion = 'Aplicación web en PHP y MySQL para gestionar los pedidos de un restaurante, con accesos para cliente, camarero y encargado.';
$ruta = '/proyectos/restaurante/';
$imagen = '/img/projects/restaurante-acceso.webp';
require __DIR__ . '/../../includes/cabecera.php';
?>
  <main class="page">
    <div class="container">
      <a class="cmd-link" href="/#projects">← proyectos</a>
      <h1 class="page-title">Restaurante</h1>
      <p class="page-lede">Aplicación para llevar los pedidos de un restaurante de principio a fin, con un acceso distinto para el cliente, el camarero y el encargado.</p>
      <div class="project-tags">
        <span class="tag">PHP</span>
        <span class="tag">MySQL</span>
        <span class="tag">Bootstrap</span>
        <span class="tag">Docker</span>
      </div>
      <div class="hero-actions">
        <a class="btn boton" href="https://alvaromartinez.dev/restaurante" target="_blank" rel="noopener noreferrer">ver demo</a>
        <a class="btn boton" href="https://github.com/amartinezdev/restaurante" target="_blank" rel="noopener noreferrer">ver código</a>
      </div>

      <img class="page-image" src="/img/projects/restaurante-acceso.webp" srcset="/img/projects/restaurante-acceso-600.webp 600w, /img/projects/restaurante-acceso.webp 1200w" sizes="(min-width: 1140px) 1100px, 94vw" alt="Pantalla de acceso de la aplicación Restaurante, con los usuarios de prueba de la demo" width="1200" height="725" fetchpriority="high" />

      <h2 class="page-subtitle">qué hace</h2>
      <ul class="tarjetas tarjetas-3">
        <li class="tarjeta">
          <?= icono('cubiertos') ?>
          <div>
            <h3>Pide desde la mesa</h3>
            <p>El cliente elige mesa y comensales, ve solo los platos con stock y añade notas a cada uno.</p>
          </div>
        </li>
        <li class="tarjeta">
          <?= icono('mas') ?>
          <div>
            <h3>Suma rondas</h3>
            <p>Se pueden añadir productos a un pedido ya empezado y quitar los que aún no han ido a cocina.</p>
          </div>
        </li>
        <li class="tarjeta">
          <?= icono('lista') ?>
          <div>
            <h3>Organiza la sala</h3>
            <p>El camarero ve las mesas activas, marca lo que ha servido y cobra.</p>
          </div>
        </li>
        <li class="tarjeta">
          <?= icono('impresora') ?>
          <div>
            <h3>Imprime y factura</h3>
            <p>Saca la comanda de cocina y la cuenta en una impresora de tickets, y la factura en PDF.</p>
          </div>
        </li>
        <li class="tarjeta">
          <?= icono('caja') ?>
          <div>
            <h3>Controla el stock</h3>
            <p>Lo descuenta al confirmar cada pedido y comprueba que haya suficiente.</p>
          </div>
        </li>
        <li class="tarjeta">
          <?= icono('grafica') ?>
          <div>
            <h3>Informa al encargado</h3>
            <p>Gestiona carta y personal, y consulta ingresos, comensales y mesas atendidas por periodo.</p>
          </div>
        </li>
      </ul>

      <div class="shots">
        <figure>
          <img src="/img/projects/restaurante-productos.webp" srcset="/img/projects/restaurante-productos-600.webp 600w, /img/projects/restaurante-productos.webp 1200w" sizes="(min-width: 1140px) 1100px, 94vw" alt="Gestión de productos desde el acceso del encargado" width="1200" height="725" loading="lazy" />
          <figcaption>Gestión de productos desde el acceso del encargado</figcaption>
        </figure>
      </div>
    </div>
  </main>

<?php require __DIR__ . '/../../includes/pie.php'; ?>
