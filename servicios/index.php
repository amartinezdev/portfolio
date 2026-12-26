<?php
$titulo = 'Desarrollo web a medida en Murcia | Álvaro Martínez';
$descripcion = 'Desarrollador web freelance en Murcia: webs y aplicaciones a medida, mantenimiento y optimización para empresas y particulares de toda España.';
$ruta = '/servicios/';
$imagen = '/img/brand/og-terminal.png';

$servicios = [
    ['Diseño y desarrollo web a medida', 'Diseño y desarrollo de webs corporativas a medida, sin CMS ni plantillas: adaptadas a móvil, con tema claro y oscuro y SEO técnico desde el primer día.', 'Diseño y desarrollo web'],
    ['Aplicaciones web a medida', 'Aplicaciones y paneles de gestión a medida con usuarios, roles y permisos, base de datos propia, histórico auditable y API REST documentada.', 'Desarrollo de software a medida'],
    ['Mantenimiento y optimización web', 'Auditoría de rendimiento, SEO y accesibilidad, corrección de errores, actualizaciones y copias de seguridad sobre webs ya existentes.', 'Mantenimiento web'],
];
$datos = [
  '@context' => 'https://schema.org',
  '@graph' => array_map(static fn(array $servicio): array => [
    '@type' => 'Service',
    'name' => $servicio[0],
    'description' => $servicio[1],
    'serviceType' => $servicio[2],
    'provider' => ['@type' => 'Person', '@id' => 'https://alvaromartinez.dev/#person', 'name' => 'Álvaro Martínez', 'url' => 'https://alvaromartinez.dev/'],
    'areaServed' => [['@type' => 'City', 'name' => 'Murcia'], ['@type' => 'Country', 'name' => 'España']],
    'availableChannel' => ['@type' => 'ServiceChannel', 'serviceUrl' => 'https://alvaromartinez.dev/#contact'],
  ], $servicios),
];
require __DIR__ . '/../includes/cabecera.php';
?>
  <main class="page">
    <div class="container">
      <h1 class="page-title">servicios/</h1>
      <p class="page-lede">Desarrollador web freelance en Murcia, disponible para proyectos en toda España. Esto es lo que puedo hacer por tu negocio.</p>

      <div class="services-grid">
        <div class="service-item reveal">
          <article class="tarjeta service">
            <div class="service-head">
              <?= icono('ventana') ?>
              <h2 class="service-title">Diseño y desarrollo web a medida</h2>
              <p class="service-for">Para negocios que necesitan una web propia, rápida y que se encuentre en Google.</p>
            </div>
            <div class="service-detail">
              <ul class="timeline-list service-list">
                <li>Diseño y desarrollo <strong>a medida, sin CMS ni plantillas</strong>.</li>
                <li>Adaptada a móvil, con tema claro y oscuro.</li>
                <li><strong>SEO técnico</strong> desde el primer día: metadatos, datos estructurados y velocidad de carga.</li>
              </ul>
              <div class="project-tags service-tags">
                <span class="tag">HTML</span>
                <span class="tag">CSS</span>
                <span class="tag">JavaScript</span>
                <span class="tag">PHP</span>
              </div>
              <a href="/?asunto=Presupuesto%20%C2%B7%20Web%20a%20medida#contact" class="cmd-link service-cta">pedir presupuesto</a>
            </div>
          </article>
        </div>

        <div class="service-item reveal">
          <article class="tarjeta service">
            <div class="service-head">
              <?= icono('datos') ?>
              <h2 class="service-title">Aplicaciones web a medida</h2>
              <p class="service-for">Para quien lleva su negocio en hojas de cálculo y necesita algo que no se descuadre.</p>
            </div>
            <div class="service-detail">
              <ul class="timeline-list service-list">
                <li>Panel de gestión con <strong>usuarios, roles y permisos</strong>.</li>
                <li>Base de datos propia e histórico auditable de cada movimiento.</li>
                <li><strong>API REST documentada</strong>, con tests y desplegada en tu servidor.</li>
              </ul>
              <div class="project-tags service-tags">
                <span class="tag">Java</span>
                <span class="tag">Spring Boot</span>
                <span class="tag">Angular</span>
                <span class="tag">PostgreSQL</span>
              </div>
              <a href="/?asunto=Presupuesto%20%C2%B7%20Aplicaci%C3%B3n%20a%20medida#contact" class="cmd-link service-cta">pedir presupuesto</a>
            </div>
          </article>
        </div>

        <div class="service-item reveal">
          <article class="tarjeta service">
            <div class="service-head">
              <?= icono('llave') ?>
              <h2 class="service-title">Mantenimiento y optimización web</h2>
              <p class="service-for">Para webs que ya existen: si va lenta, no aparece en Google o hay algo roto.</p>
            </div>
            <div class="service-detail">
              <ul class="timeline-list service-list">
                <li>Auditoría de <strong>rendimiento, SEO y accesibilidad</strong>.</li>
                <li>Corrección de errores y cambios sobre lo que ya tienes.</li>
                <li>Actualizaciones, copias de seguridad e informe de cada intervención.</li>
              </ul>
              <div class="project-tags service-tags">
                <span class="tag">Auditoría</span>
                <span class="tag">SEO</span>
                <span class="tag">Rendimiento</span>
              </div>
              <a href="/?asunto=Presupuesto%20%C2%B7%20Mantenimiento%20y%20optimizaci%C3%B3n#contact" class="cmd-link service-cta">pedir presupuesto</a>
            </div>
          </article>
        </div>
      </div>

      <p class="page-note">Dos ejemplos: <a href="/proyectos/mondejar-turpin/">la web del despacho Mondéjar &amp; Turpín</a> y <a href="/proyectos/stock3d/">Stock3D</a>, ambos para clientes reales.</p>
    </div>
  </main>

<?php require __DIR__ . '/../includes/pie.php'; ?>
