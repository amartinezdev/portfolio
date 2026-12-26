<?php
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Dotenv\Dotenv;

session_start();

$dotenv = Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->safeLoad();

function env(string $name, $default = null)
{
  $value = getenv($name);
  if ($value !== false) {
    return $value;
  }
  if (array_key_exists($name, $_ENV) && $_ENV[$name] !== null) {
    return $_ENV[$name];
  }
  if (array_key_exists($name, $_SERVER) && $_SERVER[$name] !== null) {
    return $_SERVER[$name];
  }
  return $default;
}

function recordSubmissionAttempt(): void
{
  if (!isset($_SESSION['contact_submission_timestamps']) || !is_array($_SESSION['contact_submission_timestamps'])) {
    $_SESSION['contact_submission_timestamps'] = [];
  }

  $timestamps = $_SESSION['contact_submission_timestamps'];
  $timestamps[] = time();
  $cutoff = time() - 600;
  $_SESSION['contact_submission_timestamps'] = array_values(array_filter($timestamps, static fn($timestamp) => $timestamp >= $cutoff));
}

function isRateLimited(int $maxAttempts = 3, int $windowSeconds = 600): bool
{
  if (!isset($_SESSION['contact_submission_timestamps']) || !is_array($_SESSION['contact_submission_timestamps'])) {
    return false;
  }

  $cutoff = time() - $windowSeconds;
  $recent = array_filter($_SESSION['contact_submission_timestamps'], static fn($timestamp) => $timestamp >= $cutoff);
  $_SESSION['contact_submission_timestamps'] = array_values($recent);

  return count($recent) >= $maxAttempts;
}

/*
  Comprueba con Cloudflare el token que genera el widget de Turnstile.
  Si Cloudflare no responde se rechaza el envío: mejor pedir que lo
  reintenten que dejar la puerta abierta a los bots.
*/
function isTurnstileValid(string $secret, string $token): bool
{
  if ($token === '') {
    return false;
  }

  $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
  curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query(['secret' => $secret, 'response' => $token]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 10,
  ]);
  $response = curl_exec($ch);

  if ($response === false) {
    error_log('Turnstile: ' . curl_error($ch));
    return false;
  }

  $result = json_decode($response, true);
  if (($result['success'] ?? false) !== true) {
    error_log('Turnstile rechazado: ' . implode(', ', $result['error-codes'] ?? ['respuesta no válida']));
    return false;
  }

  return true;
}

// Sin las dos claves en el .env el formulario funciona, pero sin captcha
$turnstileSiteKey = (string) env('TURNSTILE_SITE_KEY', '');
$turnstileSecretKey = (string) env('TURNSTILE_SECRET_KEY', '');
$turnstileActivo = $turnstileSiteKey !== '' && $turnstileSecretKey !== '';

$mensaje_enviado = false;
$error_mensaje = "";
// Lo escrito en el formulario (ya escapado), para no perderlo si hay un error
$nombre = $apellidos = $email = $asunto = $mensaje = "";

if (isset($_SESSION['mensaje_enviado'])) {
  $mensaje_enviado = $_SESSION['mensaje_enviado'];
  unset($_SESSION['mensaje_enviado']);
}
if (isset($_SESSION['error_mensaje'])) {
  $error_mensaje = $_SESSION['error_mensaje'];
  unset($_SESSION['error_mensaje']);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  // Honeypot anti-spam: campo oculto que solo rellenan los bots
  if (!empty($_POST['website'])) {
    header('Location: /#contact');
    exit;
  }

  recordSubmissionAttempt();

  // Recibir los datos del formulario
  $nombre = htmlspecialchars($_POST['nombre'] ?? '');
  $apellidos = htmlspecialchars($_POST['apellidos'] ?? '');
  $email = htmlspecialchars($_POST['email'] ?? '');
  $asunto = htmlspecialchars($_POST['asunto'] ?? '');
  $mensaje = htmlspecialchars($_POST['mensaje'] ?? '');

  // Validar que los campos requeridos no estén vacíos
  if (empty($nombre) || empty($apellidos) || empty($email) || empty($asunto) || empty($mensaje)) {
    $error_mensaje = "Todos los campos son obligatorios.";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error_mensaje = "El email no es válido.";
  } elseif (isRateLimited()) {
    $error_mensaje = "Has enviado demasiados mensajes en poco tiempo. Intenta de nuevo en 10 minutos.";
  } elseif ($turnstileActivo && !isTurnstileValid($turnstileSecretKey, (string) ($_POST['cf-turnstile-response'] ?? ''))) {
    $error_mensaje = "No se ha podido verificar el captcha. Inténtalo de nuevo.";
  } else {
    $smtpHost = env('SMTP_HOST', 'smtp.gmail.com');
    $smtpUser = env('SMTP_USERNAME');
    $smtpPass = env('SMTP_PASSWORD');
    $smtpPort = env('SMTP_PORT', 587);
    $smtpSecureStr = env('SMTP_SECURE', 'tls');
    switch ($smtpSecureStr) {
      case 'ssl':
        $smtpSecure = PHPMailer::ENCRYPTION_SMTPS;
        break;
      case 'tls':
      default:
        $smtpSecure = PHPMailer::ENCRYPTION_STARTTLS;
        break;
    }
    $mailTo = 'alvaromartinezdev@gmail.com';

    if (!$smtpUser || !$smtpPass) {
      $error_mensaje = "Configuración SMTP incompleta. Revisa tu archivo .env.";
    } else {
      $mail = new PHPMailer(true);

      try {
        // Configuración del servidor SMTP
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->isSMTP();
        $mail->Host = $smtpHost;
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUser;
        $mail->Password = $smtpPass;
        $mail->SMTPSecure = $smtpSecure;
        $mail->Port = $smtpPort;

        // Destinatarios
        $mail->setFrom($smtpUser, 'Contacto Web');
        $mail->addReplyTo($email, $nombre . ' ' . $apellidos);
        $mail->addAddress($mailTo, 'Álvaro Martínez');

        // Contenido
        $mail->isHTML(true);
        $mail->Subject = 'Portfolio - ' . htmlspecialchars_decode($asunto);
        $mail->Body = "
        <html>
        <head>
            <title>Nuevo mensaje de contacto</title>
        </head>
        <body>
            <p><strong>Nombre:</strong> $nombre $apellidos</p>
            <p><strong>Email:</strong> $email</p>
            <p><strong>Asunto:</strong> $asunto</p>
            <p><strong>Mensaje:</strong></p>
            <p>$mensaje</p>
        </body>
        </html>
        ";
        $mail->AltBody = "Nombre: $nombre $apellidos\nEmail: $email\nAsunto: $asunto\nMensaje: $mensaje";

        $mail->send();
        $_SESSION['mensaje_enviado'] = true;
        header('Location: /#contact');
        exit;
      } catch (Exception $e) {
        error_log('Formulario de contacto: ' . $e->getMessage());
        $error_mensaje = "No se ha podido enviar el mensaje. Inténtalo más tarde o escríbeme a $mailTo.";
      }
    }
  }
}
require_once __DIR__ . '/includes/iconos.php';
?>
<!doctype html>
<html lang="es" data-bs-theme="dark">

<head>
  <!-- Google tag (gtag.js) -->
  <script async src="https://www.googletagmanager.com/gtag/js?id=G-5GK9N4DJD2"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());

    gtag('config', 'G-5GK9N4DJD2');
  </script>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <!-- Google Tag Manager -->
  <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
  new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
  j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
  'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
  })(window,document,'script','dataLayer','GTM-TGNZRFLL');</script>
  <!-- End Google Tag Manager -->
  <title>Álvaro Martínez | Desarrollador Web Full Stack en Murcia</title>
  <meta name="description" content="Álvaro Martínez, desarrollador web Full Stack en Murcia. Proyectos reales con Java, Spring Boot, Angular y JavaScript, experiencia, CV y contacto." />
  <meta name="author" content="Álvaro Martínez" />
  <meta name="robots" content="index, follow" />
  <link rel="canonical" href="https://alvaromartinez.dev/" />

  <!-- Open Graph -->
  <meta property="og:type" content="profile" />
  <meta property="profile:first_name" content="Álvaro" />
  <meta property="profile:last_name" content="Martínez" />
  <meta property="og:site_name" content="Álvaro Martínez | Portfolio" />
  <meta property="og:url" content="https://alvaromartinez.dev/" />
  <meta property="og:title" content="Álvaro Martínez | Desarrollador Web Full Stack en Murcia" />
  <meta property="og:description" content="Desarrollador web Full Stack Junior en Murcia. Java, Spring Boot, React, Node.js, PHP, MySQL. Proyectos, certificados y contacto." />
  <meta property="og:image" content="https://alvaromartinez.dev/img/brand/og-terminal.png" />
  <meta property="og:image:type" content="image/png" />
  <meta property="og:image:width" content="1200" />
  <meta property="og:image:height" content="630" />
  <meta property="og:image:alt" content="Terminal del portfolio de Álvaro Martínez, desarrollador web Full Stack en Murcia" />
  <meta property="og:locale" content="es_ES" />

  <!-- Twitter Cards -->
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="Álvaro Martínez | Desarrollador Web Full Stack en Murcia" />
  <meta name="twitter:description" content="Desarrollador web Full Stack Junior en Murcia. Java, Spring Boot, React, Node.js, PHP, MySQL." />
  <meta name="twitter:image" content="https://alvaromartinez.dev/img/brand/og-terminal.png" />
  <meta name="twitter:image:alt" content="Terminal del portfolio de Álvaro Martínez, desarrollador web Full Stack en Murcia" />

  <meta name="theme-color" content="#0d0d0d" media="(prefers-color-scheme: dark)" />
  <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)" />
  <link rel="manifest" href="manifest.webmanifest" />

  <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin />
  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
    rel="stylesheet"
    integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
    crossorigin="anonymous" />
  <script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
    crossorigin="anonymous"
    defer></script>
  <link rel="icon" href="img/brand/am_bw.png" type="image/png" />
  <link rel="apple-touch-icon" href="img/brand/am_bw.png" />
  <!-- Poppins y JetBrains Mono se sirven en local (assets/fonts/, @font-face en styles.scss); ya no hace falta Google Fonts. -->
  <link rel="stylesheet" href="assets/css/style.css?v=20270101b" />
  <link rel="stylesheet" href="assets/css/styles.css?v=20270101b" />

  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "Person",
        "@id": "https://alvaromartinez.dev/#person",
        "name": "Álvaro Martínez",
        "alternateName": "alvaromartinezdev",
        "url": "https://alvaromartinez.dev/",
        "image": {
          "@type": "ImageObject",
          "@id": "https://alvaromartinez.dev/#personimage",
          "url": "https://alvaromartinez.dev/img/profile/alvaro-martinez.webp",
          "caption": "Álvaro Martínez, desarrollador web Full Stack en Murcia"
        },
        "description": "Desarrollador web Full Stack Junior en Murcia, especializado en Java, Spring Boot, JavaScript, React y Node.js. Portfolio con proyectos y experiencia.",
        "jobTitle": "Desarrollador Web Full Stack",
        "hasOccupation": {
          "@type": "Occupation",
          "name": "Desarrollador Web Full Stack",
          "occupationLocation": {
            "@type": "City",
            "name": "Murcia, España"
          }
        },
        "homeLocation": {
          "@type": "Place",
          "name": "Murcia, España"
        },
        "knowsAbout": [
          "Desarrollo web",
          "Desarrollo Full Stack",
          "Java",
          "Spring Boot",
          "JavaScript",
          "React",
          "Angular",
          "Node.js",
          "Express",
          "PHP",
          "Laravel",
          "REST APIs",
          "MySQL",
          "PostgreSQL",
          "SQLite",
          "Git",
          "Docker",
          "HTML",
          "CSS",
          "Responsive Web Design",
          "Desarrollo web freelance",
          "Diseño web a medida",
          "Mantenimiento web",
          "SEO técnico",
          "Agentes de IA",
          "Model Context Protocol (MCP)",
          "Claude Code",
          "Codex",
          "OpenCode",
          "OpenRouter",
          "Automatización con IA"
        ],
        "knowsLanguage": "es",
        "email": "mailto:alvaromartinezdev@gmail.com",
        "sameAs": [
          "https://github.com/amartinezdev",
          "https://www.linkedin.com/in/alvaromartinezdev"
        ],
        "hasCredential": [
          {
            "@type": "EducationalOccupationalCredential",
            "credentialCategory": "certificate",
            "name": "IA Generativa y su impacto en el negocio"
          },
          {
            "@type": "EducationalOccupationalCredential",
            "credentialCategory": "certificate",
            "name": "JavaScript · Udemy"
          },
          {
            "@type": "EducationalOccupationalCredential",
            "credentialCategory": "certificate",
            "name": "Full-Stack Engineer"
          },
          {
            "@type": "EducationalOccupationalCredential",
            "credentialCategory": "certificate",
            "name": "Data Engineer"
          },
          {
            "@type": "EducationalOccupationalCredential",
            "credentialCategory": "certificate",
            "name": "Claude Code in Action"
          }
        ],
        "mainEntityOfPage": {
          "@id": "https://alvaromartinez.dev/#webpage"
        }
      },
      {
        "@type": "WebSite",
        "@id": "https://alvaromartinez.dev/#website",
        "name": "Álvaro Martínez | Portfolio",
        "url": "https://alvaromartinez.dev/",
        "inLanguage": "es",
        "publisher": {
          "@id": "https://alvaromartinez.dev/#person"
        }
      },
      {
        "@type": "ProfilePage",
        "@id": "https://alvaromartinez.dev/#webpage",
        "url": "https://alvaromartinez.dev/",
        "name": "Álvaro Martínez | Desarrollador Web Full Stack en Murcia",
        "description": "Álvaro Martínez, desarrollador web Full Stack Junior en Murcia. Especializado en Java, Spring Boot, JavaScript, React, Node.js, PHP y MySQL.",
        "isPartOf": {
          "@id": "https://alvaromartinez.dev/#website"
        },
        "about": {
          "@id": "https://alvaromartinez.dev/#person"
        },
        "mainEntity": {
          "@id": "https://alvaromartinez.dev/#person"
        },
        "primaryImageOfPage": {
          "@id": "https://alvaromartinez.dev/#personimage"
        },
        "dateModified": "2026-12-26",
        "inLanguage": "es"
      }
    ]
  }
  </script>

  <script>
    (function () {
      var guardado = localStorage.getItem("theme");
      var prefiereClaro = window.matchMedia("(prefers-color-scheme: light)").matches;
      var tema = guardado || (prefiereClaro ? "light" : "dark");
      document.documentElement.setAttribute("data-bs-theme", tema);
    })();
  </script>
  <!-- Sin JS, nada dispara .is-visible (ni el IntersectionObserver de
       scrollReveal.js ni el timeout de heroReveal.js): esto evita que
       el contenido con .reveal (incluidos el nombre, el rol y el botón
       del hero) se quede permanentemente en opacity:0. -->
  <noscript>
    <style>
      .reveal {
        opacity: 1 !important;
        transform: none !important;
      }
    </style>
  </noscript>
</head>

<body class="vh-100">
  <!-- Google Tag Manager (noscript) -->
  <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-TGNZRFLL"
  height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
  <!-- End Google Tag Manager (noscript) -->
  <svg xmlns="http://www.w3.org/2000/svg" style="display: none">
    <symbol id="icon-github" viewBox="0 0 16 16">
      <path
        d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27s1.36.09 2 .27c1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.01 8.01 0 0 0 16 8c0-4.42-3.58-8-8-8" />
    </symbol>
    <symbol id="icon-linkedin" viewBox="0 0 16 16">
      <path
        d="M0 1.146C0 .513.526 0 1.175 0h13.65C15.474 0 16 .513 16 1.146v13.708c0 .633-.526 1.146-1.175 1.146H1.175C.526 16 0 15.487 0 14.854zm4.943 12.248V6.169H2.542v7.225zm-1.2-8.212c.837 0 1.358-.554 1.358-1.248-.015-.709-.52-1.248-1.342-1.248S2.4 3.226 2.4 3.934c0 .694.521 1.248 1.327 1.248zm4.908 8.212V9.359c0-.216.016-.432.08-.586.173-.431.568-.878 1.232-.878.869 0 1.216.662 1.216 1.634v3.865h2.401V9.25c0-2.22-1.184-3.252-2.764-3.252-1.274 0-1.845.7-2.165 1.193v.025h-.016l.016-.025V6.169h-2.4c.03.678 0 7.225 0 7.225z" />
    </symbol>
    <symbol id="icon-envelope" viewBox="0 0 16 16">
      <path
        d="M2 2A2 2 0 0 0 .05 3.555L8 8.414l7.95-4.859A2 2 0 0 0 14 2zm-2 9.8V4.698l5.803 3.546zm6.761-2.97-6.57 4.026A2 2 0 0 0 2 14h6.256A4.5 4.5 0 0 1 8 12.5a4.49 4.49 0 0 1 1.606-3.446l-.367-.225L8 9.586zM16 9.671V4.697l-5.803 3.546.338.208A4.5 4.5 0 0 1 12.5 8c1.414 0 2.675.652 3.5 1.671" />
      <path
        d="M15.834 12.244c0 1.168-.577 2.025-1.587 2.025-.503 0-1.002-.228-1.12-.648h-.043c-.118.416-.543.643-1.015.643-.77 0-1.259-.542-1.259-1.434v-.529c0-.844.481-1.4 1.26-1.4.585 0 .87.333.953.63h.03v-.568h.905v2.19c0 .272.18.42.411.42.315 0 .639-.415.639-1.39v-.118c0-1.277-.95-2.326-2.484-2.326h-.04c-1.582 0-2.64 1.067-2.64 2.724v.157c0 1.867 1.237 2.654 2.57 2.654h.045c.507 0 .935-.07 1.18-.18v.731c-.219.1-.643.175-1.237.175h-.044C10.438 16 9 14.82 9 12.646v-.214C9 10.36 10.421 9 12.485 9h.035c2.12 0 3.314 1.43 3.314 3.034zm-4.04.21v.227c0 .586.227.8.581.8.31 0 .564-.17.564-.743v-.367c0-.516-.275-.708-.572-.708-.346 0-.573.245-.573.791" />
    </symbol>
    <symbol id="icon-browser-chrome" viewBox="0 0 16 16">
      <path
        fill-rule="evenodd"
        d="M16 8a8 8 0 0 1-7.022 7.94l1.902-7.098a3 3 0 0 0 .05-1.492A3 3 0 0 0 10.237 6h5.511A8 8 0 0 1 16 8M0 8a8 8 0 0 0 7.927 8l1.426-5.321a3 3 0 0 1-.723.255 3 3 0 0 1-1.743-.147 3 3 0 0 1-1.043-.7L.633 4.876A8 8 0 0 0 0 8m5.004-.167L1.108 3.936A8.003 8.003 0 0 1 15.418 5H8.066a3 3 0 0 0-1.252.243 2.99 2.99 0 0 0-1.81 2.59M8 10a2 2 0 1 0 0-4 2 2 0 0 0 0 4" />
    </symbol>
    <symbol id="icon-download" viewBox="0 0 16 16">
      <path
        d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5" />
      <path
        d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708z" />
    </symbol>
    <symbol id="icon-arrow-up" viewBox="0 0 16 16">
      <path
        fill-rule="evenodd"
        d="M8 15a.5.5 0 0 0 .5-.5V2.707l3.146 3.147a.5.5 0 0 0 .708-.708l-4-4a.5.5 0 0 0-.708 0l-4 4a.5.5 0 1 0 .708.708L7.5 2.707V14.5a.5.5 0 0 0 .5.5" />
    </symbol>
  </svg>
  <nav class="navbar navbar-expand-lg bg-dark navbar-dark fixed-top">
    <a class="navbar-brand ms-4 mt-0 position-absolute" href="#inicio">
      <img src="img/brand/am_wb.png" alt="Álvaro Martínez logo" width="50" height="50" fetchpriority="high" />
    </a>
    <button
      class="navbar-toggler d-lg-none ms-auto me-3"
      type="button"
      data-bs-toggle="collapse"
      data-bs-target="#collapse"
      aria-controls="collapse"
      aria-expanded="false"
      aria-label="activar navegacion">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse mt-2" id="collapse">
      <ul class="navbar-nav mt-2 mt-lg-0 mx-auto gap-0 gap-lg-3 text-center">
        <li class="nav-item">
          <a class="nav-link" href="#inicio">inicio</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="#about">sobre_mi</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="#projects">proyectos</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="#skills">skills</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="#certificados">certificados</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="#contact">contacto</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="/servicios/">servicios</a>
        </li>
      </ul>
      <button class="btn position-absolute top-50 end-0 translate-middle-y me-4" id="cambiarTema" onclick="changeTheme()" aria-pressed="false" aria-label="Alternar tema" title="Alternar tema" type="button">
        <svg class="theme-icon moon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
          <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
        </svg>
        <svg class="theme-icon sun" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
          <path d="M8 4.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7z"/>
          <path d="M8 0a.5.5 0 0 1 .5.5V2a.5.5 0 0 1-1 0V.5A.5.5 0 0 1 8 0zm0 14a.5.5 0 0 1 .5.5V16a.5.5 0 0 1-1 0v-1.5A.5.5 0 0 1 8 14zM2.343 2.343a.5.5 0 0 1 .707 0L4.5 3.793a.5.5 0 1 1-.707.707L2.343 3.05a.5.5 0 0 1 0-.707zm9.95 9.95a.5.5 0 0 1 .707 0l1.45 1.45a.5.5 0 0 1-.707.707l-1.45-1.45a.5.5 0 0 1 0-.707zM0 8a.5.5 0 0 1 .5-.5H2a.5.5 0 0 1 0 1H.5A.5.5 0 0 1 0 8zm14 0a.5.5 0 0 1 .5-.5H16a.5.5 0 0 1 0 1h-1.5A.5.5 0 0 1 14 8zM2.343 13.657a.5.5 0 0 1 0-.707l1.45-1.45a.5.5 0 1 1 .707.707l-1.45 1.45a.5.5 0 0 1-.707 0zm9.95-9.95a.5.5 0 0 1 0-.707l1.45-1.45a.5.5 0 1 1 .707.707l-1.45 1.45a.5.5 0 0 1-.707 0z"/>
        </svg>
      </button>
    </div>
    <div></div>
  </nav>

  <!--  HEADER  -->
  <header class="hero-section" id="inicio">
    <canvas class="hero-canvas" aria-hidden="true"></canvas>
    <div class="container hero-content">
      <p class="hero-greeting reveal" data-reveal-step="1">👋 <span id="palabras">Hey!</span></p>
      <h1 class="hero-name reveal" data-reveal-step="2">Álvaro Martínez</h1>
      <h2 class="hero-role reveal" data-reveal-step="3">Desarrollador Web Full Stack en Murcia</h2>
      <div class="hero-actions reveal" data-reveal-step="4">
        <a class="btn boton" href="#projects">ver proyectos</a>
      </div>
    </div>
  </header>

  <!-- <div class="col-12 d-none d-lg-block" id="about"></div> -->

  <!-- <div class="w-100 altura d-block" ></div> -->

  <main>
  <div class="container" id="about">
    <!--  ABOUT  -->
    <section class="section-py">
      <div class="section-eyebrow reveal">
        <h2 class="section-title mb-0">sobre_mi/</h2>
      </div>
      <div class="row g-4 align-items-center mt-2 reveal">
        <div class="col-12 mb-4 mb-md-0 col-md-auto">
          <div class="about-photo">
            <img src="img/profile/alvaro-martinez.webp" alt="Álvaro Martínez, desarrollador web Full Stack en Murcia" width="280" height="330" />
          </div>
        </div>
        <div class="col-12 text-start col-md">
          <p class="lead">
Desarrollador web Full Stack Junior de Murcia, graduado en DAW. Trabajo con Java, Spring Boot, JavaScript, React, Node.js y SQL, desarrollando aplicaciones web completas desde la base de datos hasta la interfaz de usuario.
          </p>
          <div class="d-flex flex-wrap justify-content-center justify-content-md-start align-items-center gap-3 mt-4">
            <nav class="nav align-items-center gap-2">
              <a class="nav-link icono" href="https://github.com/amartinezdev/" target="_blank" rel="noopener noreferrer" title="GitHub" aria-label="GitHub">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" class="bi bi-github" fill="currentColor" aria-hidden="true">
                  <use href="#icon-github"></use>
                </svg>
              </a>
              <a class="nav-link icono" href="https://www.linkedin.com/in/alvaromartinezdev" target="_blank" rel="noopener noreferrer" title="LinkedIn" aria-label="LinkedIn">
                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" class="bi bi-linkedin" fill="currentColor" aria-hidden="true">
                  <use href="#icon-linkedin"></use>
                </svg>
              </a>
              <a class="nav-link icono" href="mailto:alvaromartinezdev@gmail.com" title="Correo electrónico" aria-label="Correo electrónico">
                <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" class="bi bi-envelope-at-fill" fill="currentColor" aria-hidden="true">
                  <use href="#icon-envelope"></use>
                </svg>
              </a>
            </nav>
            <a class="btn boton" href="docs/ALVARO_MARTINEZ_CV.pdf" download="ALVARO_MARTINEZ_CV.pdf">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-download" aria-hidden="true">
                <use href="#icon-download"></use>
              </svg>
              descargar cv
            </a>
          </div>
        </div>
      </div>

      <div class="timeline">
        <h3 class="timeline-title reveal">experiencia</h3>
        <div class="timeline-track">
          <span class="timeline-line" aria-hidden="true"></span>
          <span class="timeline-line-fill" aria-hidden="true"></span>
          <div class="timeline-item reveal">
            <span class="timeline-dot" aria-hidden="true"></span>
            <div class="timeline-content">
              <span class="timeline-date mono">09/2026 – Actualidad</span>
              <h4 class="timeline-role">Desarrollador de Software <span class="timeline-company">@ NTT DATA</span></h4>
              <div class="timeline-meta">
                <span class="tag">Murcia, España</span>
                <span class="tag">Cliente: BBVA</span>
              </div>
              <ul class="timeline-list">
                <li>Desarrollo herramientas de automatización con Python e IA que reducen tareas manuales y agilizan los flujos de trabajo del equipo.</li>
                <li>Integro modelos de IA generativa en procesos internos, construyendo soluciones a medida para casos de uso del cliente.</li>
                <li>Diseño y mantengo procesos de integración de datos entre sistemas, aplicando buenas prácticas de código, control de versiones con Git y revisión entre pares.</li>
                <li>Trabajo en equipo multidisciplinar bajo metodología ágil SCRUM, participando en el ciclo completo: análisis, desarrollo, pruebas y despliegue.</li>
              </ul>
            </div>
          </div>

          <div class="timeline-item reveal">
            <span class="timeline-dot" aria-hidden="true"></span>
            <div class="timeline-content">
              <span class="timeline-date mono">02/2026 – 06/2026</span>
              <h4 class="timeline-role">Desarrollador de Software <span class="timeline-company">@ NTT DATA</span></h4>
              <div class="timeline-meta">
                <span class="tag">Murcia, España</span>
                <span class="tag">Contrato de prácticas</span>
              </div>
              <ul class="timeline-list">
                <li>Desarrollé backend con Python y SQL para aplicaciones corporativas.</li>
                <li>Diseñé y mantuve consultas sobre bases de datos relacionales.</li>
                <li>Desarrollé nuevas funcionalidades y resolví incidencias siguiendo metodología ágil SCRUM.</li>
              </ul>
            </div>
          </div>

          <div class="timeline-item reveal">
            <span class="timeline-dot" aria-hidden="true"></span>
            <div class="timeline-content">
              <span class="timeline-date mono">03/2023 – 06/2024</span>
              <h4 class="timeline-role">Técnico Informático <span class="timeline-company">@ 4GL</span></h4>
              <div class="timeline-meta">
                <span class="tag">España</span>
              </div>
              <ul class="timeline-list">
                <li>Automaticé e integré software corporativo, mejorando los procesos internos.</li>
                <li>Aumenté la productividad interna en un 20% mediante la optimización de procesos.</li>
                <li>Diagnostiqué y resolví incidencias técnicas, documentando cada solución.</li>
              </ul>
            </div>
          </div>

          <div class="timeline-item reveal">
            <span class="timeline-dot" aria-hidden="true"></span>
            <div class="timeline-content">
              <span class="timeline-date mono">02/2019 – 03/2023</span>
              <h4 class="timeline-role">Empleado de Back Office <span class="timeline-company">@ ISGF</span></h4>
              <div class="timeline-meta">
                <span class="tag">España</span>
              </div>
              <ul class="timeline-list">
                <li>Ascendido a Back Office en menos de 8 meses por cumplimiento de objetivos.</li>
                <li>Coordiné un equipo como Líder de Equipo, con seguimiento de tareas mediante KPIs.</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>

  <!--  PROYECTOS  -->
  <div class="container" id="projects">
    <section class="section-py">
      <div class="section-eyebrow reveal">
        <h2 class="section-title mb-0">proyectos/</h2>
      </div>
      <p class="section-lede mb-4 reveal">Aplicaciones, webs y herramientas, de la base de datos a la interfaz.</p>

      <div class="project-list">
        <div class="tarjeta project-item reveal">
          <img
            src="img/projects/stock3d.webp"
            srcset="img/projects/stock3d-350.webp 350w, img/projects/stock3d.webp 700w"
            sizes="(min-width: 768px) 260px, (min-width: 480px) 420px, 90vw"
            class="project-image"
            alt="Captura del panel de Stock3D, aplicación de gestión de inventario de filamento 3D desarrollada con Spring Boot y Angular"
            width="700"
            height="525"
            loading="lazy" />
          <div class="project-body">
            <h3 class="project-title">Stock3D</h3>
            <div class="project-tags">
              <span class="tag">Spring Boot</span>
              <span class="tag">Angular</span>
              <span class="tag">PostgreSQL</span>
            </div>
            <p class="project-desc">Aplicación full stack hecha <strong>para un cliente real</strong> que imprime en 3D: controla los rollos cerrados, el material en uso, las ventas y un histórico auditable de cada movimiento. API REST con autenticación JWT y roles, <strong>52 tests</strong> en el backend y despliegue en contenedores con Docker.</p>
            <a href="/proyectos/stock3d/" class="cmd-link project-more" aria-label="Ver más sobre Stock3D">ver más...</a>
          </div>
        </div>

        <div class="tarjeta project-item reveal">
          <img
            src="img/projects/mondejar-turpin.webp"
            srcset="img/projects/mondejar-turpin-350.webp 350w, img/projects/mondejar-turpin.webp 700w"
            sizes="(min-width: 768px) 260px, (min-width: 480px) 420px, 90vw"
            class="project-image"
            alt="Captura de la web del despacho de abogados Mondéjar y Turpín, desarrollada a medida con HTML, CSS, JavaScript y PHP"
            width="700"
            height="525"
            loading="lazy" />
          <div class="project-body">
            <h3 class="project-title">Mondéjar &amp; Turpín</h3>
            <div class="project-tags">
              <span class="tag">JavaScript</span>
              <span class="tag">PHP</span>
              <span class="tag">SEO</span>
            </div>
            <p class="project-desc">Web corporativa a medida para un despacho de abogados de Murcia: <strong>proyecto real para un cliente real, hoy en producción</strong>. Desarrollada <strong>sin CMS ni plantillas</strong>, con HTML, CSS y JavaScript propios, formulario de contacto en PHP, tema claro/oscuro y SEO técnico con datos estructurados.</p>
            <a href="/proyectos/mondejar-turpin/" class="cmd-link project-more" aria-label="Ver más sobre Mondéjar &amp; Turpín">ver más...</a>
          </div>
        </div>

        <div class="tarjeta project-item reveal">
          <img
            src="img/projects/cine.webp"
            srcset="img/projects/cine-350.webp 350w, img/projects/cine.webp 700w"
            sizes="(min-width: 768px) 260px, (min-width: 480px) 420px, 90vw"
            class="project-image"
            alt="Captura del proyecto Cine, una aplicación de gestión de cartelera desarrollada con Laravel"
            width="700"
            height="525"
            loading="lazy" />
          <div class="project-body">
            <h3 class="project-title">Cine</h3>
            <div class="project-tags">
              <span class="tag">Laravel</span>
              <span class="tag">MySQL</span>
            </div>
            <p class="project-desc">Aplicación de gestión de cartelera para un cine construida con Laravel: catálogo público de películas, panel de administración y notificaciones por Telegram.</p>
            <a href="/proyectos/cine/" class="cmd-link project-more" aria-label="Ver más sobre Cine">ver más...</a>
          </div>
        </div>

        <div class="tarjeta project-item reveal">
          <img
            src="img/projects/restaurante.webp"
            srcset="img/projects/restaurante-350.webp 350w, img/projects/restaurante.webp 700w"
            sizes="(min-width: 768px) 260px, (min-width: 480px) 420px, 90vw"
            class="project-image"
            alt="Captura del proyecto Restaurante, desarrollado con PHP y MySQL"
            width="700"
            height="525"
            loading="lazy" />
          <div class="project-body">
            <h3 class="project-title">Restaurante</h3>
            <div class="project-tags">
              <span class="tag">PHP</span>
              <span class="tag">MySQL</span>
            </div>
            <p class="project-desc">Proyecto práctico de un restaurante desarrollado con PHP y MySQL. Simula la funcionalidad de un restaurante real.</p>
            <a href="/proyectos/restaurante/" class="cmd-link project-more" aria-label="Ver más sobre Restaurante">ver más...</a>
          </div>
        </div>

        <div class="tarjeta project-item reveal">
          <img
            src="img/projects/knit3d.webp"
            srcset="img/projects/knit3d-350.webp 350w, img/projects/knit3d.webp 700w"
            sizes="(min-width: 768px) 260px, (min-width: 480px) 420px, 90vw"
            class="project-image"
            alt="Osito 3D de Knit3D: la mitad izquierda es el modelo liso y la derecha, el mismo modelo con textura de punto"
            width="700"
            height="525"
            loading="lazy" />
          <div class="project-body">
            <h3 class="project-title">Knit3D</h3>
            <div class="project-tags">
              <span class="tag">JavaScript</span>
              <span class="tag">WebGL</span>
              <span class="tag">Web Workers</span>
            </div>
            <p class="project-desc">Herramienta web que convierte cualquier modelo 3D en uno de punto, listo para imprimir: abres un STL o 3MF, ajustas el tejido y descargas el resultado. <strong>Todo se procesa en el navegador</strong>, con un motor propio <strong>sin dependencias</strong>.</p>
            <a href="/proyectos/knit3d/" class="cmd-link project-more" aria-label="Ver más sobre Knit3D">ver más...</a>
          </div>
        </div>
      </div>
    </section>
  </div>

  <div class="container">
    <!-- SKILLS -->
    <section class="section-py" id="skills">
      <div class="section-eyebrow reveal">
        <h2 class="section-title mb-0">skills/</h2>
      </div>
      <p class="section-lede mb-4 reveal">Tecnologías y herramientas con las que trabajo a diario.</p>

      <div class="skills-groups">
        <div class="reveal">
          <h3 class="skills-title">frontend</h3>
          <div class="skills-grid">
            <a href="https://developer.mozilla.org/es/docs/Web/HTML" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/HTML.svg" alt="HTML" width="28" height="28" loading="lazy" /><span>HTML</span>
            </a>
            <a href="https://www.w3schools.com/css/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/CSS.svg" alt="CSS" width="28" height="28" loading="lazy" /><span>CSS</span>
            </a>
            <a href="https://www.w3schools.com/js/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/JavaScript.svg" alt="JavaScript" width="28" height="28" loading="lazy" /><span>JavaScript</span>
            </a>
            <a href="https://es.react.dev/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/React-Dark.svg" alt="React" width="28" height="28" loading="lazy" /><span>React</span>
            </a>
            <a href="https://angular.dev/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/Angular-Dark.svg" alt="Angular" width="28" height="28" loading="lazy" /><span>Angular</span>
            </a>
            <a href="https://tailwindcss.com/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/TailwindCSS-Dark.svg" alt="Tailwind CSS" width="28" height="28" loading="lazy" /><span>Tailwind</span>
            </a>
          </div>
        </div>

        <div class="reveal">
          <h3 class="skills-title">backend</h3>
          <div class="skills-grid">
            <a href="https://nodejs.org/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/NodeJS-Dark.svg" alt="Node.js" width="28" height="28" loading="lazy" /><span>Node.js</span>
            </a>
            <a href="https://expressjs.com/es/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/ExpressJS-Dark.svg" alt="ExpressJS" width="28" height="28" loading="lazy" /><span>Express</span>
            </a>
            <a href="https://www.java.com/es/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/Java-Dark.svg" alt="Java" width="28" height="28" loading="lazy" /><span>Java</span>
            </a>
            <a href="https://spring.io/projects/spring-boot/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/Spring-Dark.svg" alt="Spring" width="28" height="28" loading="lazy" /><span>Spring</span>
            </a>
            <a href="https://www.php.net/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/PHP-Dark.svg" alt="PHP" width="28" height="28" loading="lazy" /><span>PHP</span>
            </a>
            <a href="https://laravel.com/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/Laravel-Dark.svg" alt="Laravel" width="28" height="28" loading="lazy" /><span>Laravel</span>
            </a>
          </div>
        </div>

        <div class="reveal">
          <h3 class="skills-title">bases de datos</h3>
          <div class="skills-grid">
            <a href="https://mysql.com/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/MySQL-Dark.svg" alt="MySQL" width="28" height="28" loading="lazy" /><span>MySQL</span>
            </a>
            <a href="https://www.postgresql.org/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/PostgreSQL-Dark.svg" alt="PostgreSQL" width="28" height="28" loading="lazy" /><span>PostgreSQL</span>
            </a>
            <a href="https://www.sqlite.org/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/SQLite.svg" alt="SQLite" width="28" height="28" loading="lazy" /><span>SQLite</span>
            </a>
          </div>
        </div>

        <div class="reveal">
          <h3 class="skills-title">herramientas</h3>
          <div class="skills-grid">
            <a href="https://git-scm.com/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/Git.svg" alt="Git" width="28" height="28" loading="lazy" /><span>Git</span>
            </a>
            <a href="https://github.com/amartinezdev/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/Github-Dark.svg" alt="GitHub" width="28" height="28" loading="lazy" /><span>GitHub</span>
            </a>
            <a href="https://www.docker.com/" class="skill-tile" target="_blank" rel="noopener noreferrer">
              <img src="img/icons/Docker.svg" alt="Docker" width="28" height="28" loading="lazy" /><span>Docker</span>
            </a>
          </div>
        </div>
      </div>

      <h3 class="skills-title ia-titulo reveal">inteligencia artificial</h3>
      <div class="ia-cast reveal">
        <a href="https://claude.com/claude-code" class="tarjeta ia-card" target="_blank" rel="noopener noreferrer">
          <svg class="ia-pj pj-claude" viewBox="0 0 32 24" shape-rendering="crispEdges" aria-hidden="true"><g class="anda"><g class="pata a"><path fill="#d97757" d="M8 20h2v1h-2zM18 20h2v1h-2zM8 21h2v1h-2zM18 21h2v1h-2zM8 22h2v1h-2zM18 22h2v1h-2z"/></g><g class="pata b"><path fill="#d97757" d="M12 20h2v1h-2zM22 20h2v1h-2zM12 21h2v1h-2zM22 21h2v1h-2zM12 22h2v1h-2zM22 22h2v1h-2z"/></g><g class="cuerpo"><g class=""><path fill="#d97757" d="M7 9h18v1h-18zM7 10h18v1h-18zM7 11h18v1h-18zM7 12h18v1h-18zM7 13h18v1h-18zM7 14h18v1h-18zM7 15h18v1h-18zM7 16h18v1h-18zM7 17h18v1h-18zM7 18h18v1h-18zM7 19h18v1h-18zM7 20h18v1h-18z"/></g><g class="brazo i"><path fill="#d97757" d="M4 14h3v1h-3zM4 15h3v1h-3zM4 16h3v1h-3z"/></g><g class="brazo d"><path fill="#d97757" d="M25 14h3v1h-3zM25 15h3v1h-3zM25 16h3v1h-3z"/></g><g class="ojos"><path fill="#1a1a1a" d="M10 12h2v1h-2zM20 12h2v1h-2zM10 13h2v1h-2zM20 13h2v1h-2zM10 14h2v1h-2zM20 14h2v1h-2zM10 15h2v1h-2zM20 15h2v1h-2z"/></g></g></g></svg>
          <span class="ia-texto"><strong>Claude Code</strong><span>Mi agente en la terminal, con skills, subagentes, hooks y MCP.</span></span>
        </a>
        <a href="https://openai.com/codex/" class="tarjeta ia-card" target="_blank" rel="noopener noreferrer">
          <svg class="ia-pj pj-codex" viewBox="0 0 32 24" shape-rendering="crispEdges" aria-hidden="true"><svg x="4" width="24" height="24" viewBox="0 0 48 48"><g class="giro g1"><path fill="#b1a7ff" d="M16 1h4v1h-4zM14 2h9v1h-9zM13 3h11v1h-11zM32 3h3v1h-3zM12 4h13v1h-13zM29 4h9v1h-9z"/><path fill="#a5a6ff" d="M11 5h15v1h-15zM28 5h11v1h-11zM10 6h16v1h-16zM27 6h13v1h-13zM10 7h31v1h-31zM10 8h31v1h-31zM10 9h32v1h-32z"/><path fill="#97a3ff" d="M10 10h32v1h-32zM10 11h32v1h-32zM10 12h32v1h-32zM7 13h35v1h-35zM4 14h38v1h-38z"/><path fill="#889fff" d="M3 15h38v1h-38zM2 16h39v1h-39zM2 17h39v1h-39zM1 18h42v1h-42zM1 19h44v1h-44z"/><path fill="#7a9dff" d="M0 20h46v1h-46zM0 21h46v1h-46zM0 22h47v1h-47zM0 23h47v1h-47z"/><path fill="#6d8aff" d="M1 24h47v1h-47zM1 25h47v1h-47zM2 26h46v1h-46zM2 27h46v1h-46zM3 28h44v1h-44z"/><path fill="#6078ff" d="M5 29h42v1h-42zM7 30h39v1h-39zM7 31h39v1h-39zM7 32h38v1h-38zM6 33h38v1h-38z"/><path fill="#5465ff" d="M6 34h35v1h-35zM6 35h32v1h-32zM6 36h32v1h-32zM6 37h32v1h-32zM6 38h32v1h-32z"/><path fill="#4653ff" d="M7 39h31v1h-31zM7 40h31v1h-31zM8 41h13v1h-13zM22 41h16v1h-16zM9 42h11v1h-11zM22 42h15v1h-15zM10 43h9v1h-9zM23 43h13v1h-13z"/><path fill="#3941ff" d="M13 44h3v1h-3zM24 44h11v1h-11zM25 45h9v1h-9zM28 46h4v1h-4z"/></g><g class="giro g2"><path fill="#b1a7ff" d="M20 0h4v1h-4zM18 1h9v1h-9zM16 2h12v1h-12zM15 3h14v1h-14zM15 4h15v1h-15z"/><path fill="#a5a6ff" d="M14 5h16v1h-16zM14 6h17v1h-17zM34 6h4v1h-4zM14 7h27v1h-27zM13 8h29v1h-29zM9 9h3v1h-3zM13 9h30v1h-30z"/><path fill="#97a3ff" d="M6 10h38v1h-38zM4 11h40v1h-40zM3 12h41v1h-41zM3 13h42v1h-42zM2 14h43v1h-43z"/><path fill="#889fff" d="M2 15h43v1h-43zM2 16h43v1h-43zM1 17h43v1h-43zM1 18h43v1h-43zM1 19h43v1h-43z"/><path fill="#7a9dff" d="M2 20h41v1h-41zM2 21h40v1h-40zM3 22h40v1h-40zM3 23h41v1h-41z"/><path fill="#6d8aff" d="M4 24h41v1h-41zM5 25h40v1h-40zM6 26h40v1h-40zM5 27h41v1h-41zM4 28h43v1h-43z"/><path fill="#6078ff" d="M4 29h43v1h-43zM4 30h43v1h-43zM3 31h43v1h-43zM3 32h43v1h-43zM3 33h43v1h-43z"/><path fill="#5465ff" d="M3 34h42v1h-42zM4 35h41v1h-41zM4 36h40v1h-40zM4 37h38v1h-38zM5 38h30v1h-30zM36 38h3v1h-3z"/><path fill="#4653ff" d="M6 39h29v1h-29zM7 40h27v1h-27zM10 41h4v1h-4zM17 41h17v1h-17zM18 42h16v1h-16zM18 43h15v1h-15z"/><path fill="#3941ff" d="M19 44h14v1h-14zM20 45h12v1h-12zM21 46h9v1h-9zM24 47h4v1h-4z"/></g><g class="giro g3"><path fill="#b1a7ff" d="M24 0h4v1h-4zM22 1h8v1h-8zM20 2h12v1h-12zM19 3h14v1h-14zM19 4h15v1h-15z"/><path fill="#a5a6ff" d="M18 5h16v1h-16zM9 6h6v1h-6zM18 6h16v1h-16zM7 7h28v1h-28zM6 8h29v1h-29zM5 9h30v1h-30z"/><path fill="#97a3ff" d="M4 10h38v1h-38zM4 11h39v1h-39zM4 12h40v1h-40zM3 13h42v1h-42zM3 14h43v1h-43z"/><path fill="#889fff" d="M3 15h43v1h-43zM4 16h43v1h-43zM4 17h43v1h-43zM4 18h43v1h-43zM5 19h42v1h-42z"/><path fill="#7a9dff" d="M6 20h40v1h-40zM7 21h39v1h-39zM5 22h41v1h-41zM4 23h41v1h-41z"/><path fill="#6d8aff" d="M3 24h41v1h-41zM2 25h41v1h-41zM2 26h39v1h-39zM2 27h40v1h-40zM1 28h42v1h-42z"/><path fill="#6078ff" d="M1 29h43v1h-43zM1 30h43v1h-43zM1 31h43v1h-43zM2 32h43v1h-43zM2 33h43v1h-43z"/><path fill="#5465ff" d="M3 34h42v1h-42zM4 35h40v1h-40zM5 36h39v1h-39zM6 37h38v1h-38zM13 38h30v1h-30z"/><path fill="#4653ff" d="M13 39h29v1h-29zM13 40h28v1h-28zM14 41h16v1h-16zM33 41h6v1h-6zM14 42h16v1h-16zM14 43h15v1h-15z"/><path fill="#3941ff" d="M15 44h14v1h-14zM16 45h12v1h-12zM18 46h8v1h-8zM20 47h4v1h-4z"/></g><g class="giro g4"><path fill="#b1a7ff" d="M28 1h3v1h-3zM26 2h8v1h-8zM13 3h4v1h-4zM24 3h12v1h-12zM10 4h10v1h-10zM23 4h14v1h-14z"/><path fill="#a5a6ff" d="M9 5h12v1h-12zM22 5h15v1h-15zM8 6h30v1h-30zM7 7h31v1h-31zM7 8h31v1h-31zM7 9h32v1h-32z"/><path fill="#97a3ff" d="M6 10h33v1h-33zM6 11h33v1h-33zM6 12h32v1h-32zM6 13h34v1h-34zM7 14h36v1h-36z"/><path fill="#889fff" d="M7 15h38v1h-38zM7 16h39v1h-39zM6 17h40v1h-40zM4 18h43v1h-43zM3 19h44v1h-44z"/><path fill="#7a9dff" d="M2 20h46v1h-46zM1 21h47v1h-47zM1 22h47v1h-47zM1 23h47v1h-47z"/><path fill="#6d8aff" d="M0 24h47v1h-47zM0 25h47v1h-47zM0 26h47v1h-47zM0 27h46v1h-46zM1 28h44v1h-44z"/><path fill="#6078ff" d="M1 29h43v1h-43zM2 30h40v1h-40zM2 31h39v1h-39zM3 32h38v1h-38zM5 33h36v1h-36z"/><path fill="#5465ff" d="M8 34h34v1h-34zM10 35h32v1h-32zM9 36h33v1h-33zM9 37h33v1h-33zM9 38h32v1h-32z"/><path fill="#4653ff" d="M10 39h31v1h-31zM10 40h31v1h-31zM10 41h30v1h-30zM11 42h15v1h-15zM27 42h12v1h-12zM11 43h14v1h-14zM28 43h10v1h-10z"/><path fill="#3941ff" d="M12 44h12v1h-12zM31 44h4v1h-4zM14 45h8v1h-8zM17 46h3v1h-3z"/></g><g class=""><path fill="#ffffff" d="M12 16h4v1h-4zM12 17h5v1h-5zM13 18h5v1h-5zM14 19h5v1h-5zM15 20h5v1h-5zM16 21h4v1h-4zM16 22h4v1h-4zM15 23h5v1h-5zM14 24h5v1h-5zM13 25h5v1h-5zM12 26h5v1h-5zM12 27h4v1h-4z"/></g><g class="cursor"><path fill="#ffffff" d="M25 25h11v1h-11zM25 26h11v1h-11zM25 27h11v1h-11z"/></g></svg></svg>
          <span class="ia-texto"><strong>Codex</strong><span>El agente de OpenAI, en la terminal y en su aplicación.</span></span>
        </a>
        <a href="https://opencode.ai/" class="tarjeta ia-card" target="_blank" rel="noopener noreferrer">
          <svg class="ia-pj pj-opencode" viewBox="0 0 32 24" shape-rendering="crispEdges" aria-hidden="true"><g class=""><path fill="var(--text-strong)" d="M8 3h16v1h-16zM8 4h16v1h-16zM8 5h16v1h-16zM8 6h16v1h-16zM8 7h4v1h-4zM20 7h4v1h-4zM8 8h4v1h-4zM20 8h4v1h-4zM8 9h4v1h-4zM20 9h4v1h-4zM8 10h4v1h-4zM20 10h4v1h-4zM8 11h4v1h-4zM20 11h4v1h-4zM8 12h4v1h-4zM20 12h4v1h-4zM8 13h4v1h-4zM20 13h4v1h-4zM8 14h4v1h-4zM20 14h4v1h-4zM8 15h4v1h-4zM20 15h4v1h-4zM8 16h4v1h-4zM20 16h4v1h-4zM8 17h4v1h-4zM20 17h4v1h-4zM8 18h4v1h-4zM20 18h4v1h-4zM8 19h16v1h-16zM8 20h16v1h-16zM8 21h16v1h-16zM8 22h16v1h-16z"/></g><g class="relleno"><path fill="var(--text-faint)" d="M12 11h8v1h-8zM12 12h8v1h-8zM12 13h8v1h-8zM12 14h8v1h-8zM12 15h8v1h-8zM12 16h8v1h-8zM12 17h8v1h-8zM12 18h8v1h-8z"/></g></svg>
          <span class="ia-texto"><strong>OpenCode</strong><span>Agente de código abierto que funciona con el modelo que elija.</span></span>
        </a>
        <a href="https://openrouter.ai/" class="tarjeta ia-card" target="_blank" rel="noopener noreferrer">
          <svg class="ia-pj pj-openrouter" viewBox="0 0 32 24" shape-rendering="crispEdges" aria-hidden="true"><g class="via"><path fill="var(--text-faint)" d="M18 5h8v1h-8zM17 6h1v1h-1zM16 7h1v1h-1zM15 8h1v1h-1zM15 9h1v1h-1zM15 10h1v1h-1zM15 11h1v1h-1zM13 12h15v1h-15zM15 13h1v1h-1zM15 14h1v1h-1zM15 15h1v1h-1zM15 16h1v1h-1zM16 17h1v1h-1zM17 18h1v1h-1zM18 19h8v1h-8z"/></g><g class=""><path fill="#6d72f6" d="M3 7h10v1h-10zM2 8h12v1h-12zM2 9h12v1h-12zM2 10h12v1h-12zM2 11h12v1h-12zM2 12h12v1h-12zM2 13h12v1h-12zM2 14h12v1h-12zM2 15h12v1h-12zM3 16h10v1h-10z"/></g><g class="ojos"><path fill="#ffffff" d="M5 10h2v1h-2zM9 10h2v1h-2zM5 11h2v1h-2zM9 11h2v1h-2zM5 12h2v1h-2zM9 12h2v1h-2z"/></g><g class="nodo n1"><path fill="#d97757" d="M27 3h2v1h-2zM26 4h4v1h-4zM26 5h4v1h-4zM27 6h2v1h-2z"/></g><g class="nodo n2"><path fill="#4fb286" d="M28 10h2v1h-2zM27 11h4v1h-4zM27 12h4v1h-4zM28 13h2v1h-2z"/></g><g class="nodo n3"><path fill="#5aa9e6" d="M27 17h2v1h-2zM26 18h4v1h-4zM26 19h4v1h-4zM27 20h2v1h-2z"/></g><rect class="paquete p1" x="13" y="11" width="2" height="2" fill="#ffffff"/><rect class="paquete p2" x="13" y="11" width="2" height="2" fill="#ffffff"/><rect class="paquete p3" x="13" y="11" width="2" height="2" fill="#ffffff"/></svg>
          <span class="ia-texto"><strong>OpenRouter</strong><span>Un solo acceso a muchos modelos, para usar el que toca en cada tarea.</span></span>
        </a>
        <a href="https://herdr.dev/" class="tarjeta ia-card" target="_blank" rel="noopener noreferrer">
          <svg class="ia-pj pj-herdr" viewBox="0 0 32 24" shape-rendering="crispEdges" aria-hidden="true"><g class="pata a"><path fill="#4b4e57" d="M12 18h2v1h-2zM22 18h2v1h-2zM12 19h2v1h-2zM22 19h2v1h-2zM12 20h2v1h-2zM22 20h2v1h-2zM12 21h2v1h-2zM22 21h2v1h-2zM12 22h2v1h-2zM22 22h2v1h-2z"/></g><g class="pata b"><path fill="#4b4e57" d="M15 18h2v1h-2zM25 18h2v1h-2zM15 19h2v1h-2zM25 19h2v1h-2zM15 20h2v1h-2zM25 20h2v1h-2zM15 21h2v1h-2zM25 21h2v1h-2zM15 22h2v1h-2zM25 22h2v1h-2z"/></g><g class="cuerpo"><g class=""><path fill="var(--lana)" d="M13 8h13v1h-13zM11 9h16v1h-16zM10 10h18v1h-18zM10 11h19v1h-19zM10 12h19v1h-19zM10 13h18v1h-18zM10 14h18v1h-18zM11 15h16v1h-16zM13 16h12v1h-12z"/><path fill="var(--lana-2)" d="M10 15h1v1h-1zM27 15h1v1h-1zM11 16h2v1h-2zM25 16h2v1h-2zM13 17h12v1h-12zM14 18h10v1h-10z"/></g><g class="cabeza"><g class=""><path fill="#4b4e57" d="M5 6h6v1h-6zM4 7h9v1h-9zM3 8h10v1h-10zM2 9h10v1h-10zM2 10h10v1h-10zM2 11h10v1h-10zM2 12h8v1h-8zM3 13h5v1h-5z"/></g><g class=""><path fill="#e8912a" d="M8 3h6v1h-6zM7 4h8v1h-8zM6 5h2v1h-2zM14 5h2v1h-2zM6 6h1v1h-1zM14 6h2v1h-2zM10 7h2v1h-2zM14 7h2v1h-2zM9 8h2v1h-2zM14 8h2v1h-2zM9 9h2v1h-2zM13 9h2v1h-2zM10 10h4v1h-4z"/><path fill="#a9621a" d="M8 5h2v1h-2zM12 5h2v1h-2zM7 6h1v1h-1zM11 9h1v1h-1zM15 9h1v1h-1zM14 10h1v1h-1zM11 11h3v1h-3z"/></g><g class="ojos"><path fill="#ffffff" d="M4 9h2v1h-2zM4 10h2v1h-2z"/></g></g></g></svg>
          <span class="ia-texto"><strong>Herdr</strong><span>Varios agentes trabajando a la vez, con el estado de cada uno a la vista.</span></span>
        </a>
      </div>

      <div class="skills-groups ia-grupos">
        <div class="reveal">
          <h3 class="skills-title">cómo trabajo con ia</h3>
          <ul class="tarjetas">
            <li class="tarjeta">
              <?= icono('enchufe') ?>
              <div>
                <h4>MCP</h4>
                <p>Conecto los agentes a Blender o Playwright y programo mis propios servidores.</p>
              </div>
            </li>
            <li class="tarjeta">
              <?= icono('documento') ?>
              <div>
                <h4>Skills a medida</h4>
                <p>Convierto tareas repetidas en procedimientos que el agente sigue siempre igual.</p>
              </div>
            </li>
            <li class="tarjeta">
              <?= icono('equipo') ?>
              <div>
                <h4>Subagentes y hooks</h4>
                <p>Reparto el trabajo entre varios agentes y lanzo acciones automáticas.</p>
              </div>
            </li>
            <li class="tarjeta">
              <?= icono('ahorro') ?>
              <div>
                <h4>Ahorro de tokens</h4>
                <p>El modelo justo para cada tarea, contexto limpio y caché de prompts.</p>
              </div>
            </li>
          </ul>
        </div>

        <div class="reveal">
          <h3 class="skills-title">qué he automatizado</h3>
          <ul class="tarjetas">
            <li class="tarjeta">
              <?= icono('edificio') ?>
              <div>
                <h4>Procesos de empresa</h4>
                <p>Herramientas con Python e IA que quitan trabajo manual al equipo en NTT DATA.</p>
              </div>
            </li>
            <li class="tarjeta">
              <?= icono('lupa') ?>
              <div>
                <h4>Búsqueda de empleo</h4>
                <p>Una CLI que reúne ofertas cada día, las filtra y elige las que encajan.</p>
              </div>
            </li>
            <li class="tarjeta">
              <?= icono('mensaje') ?>
              <div>
                <h4>Contenido en LinkedIn</h4>
                <p>Skills para planificar la semana, redactar publicaciones y responder.</p>
              </div>
            </li>
            <li class="tarjeta">
              <?= icono('cubo') ?>
              <div>
                <h4>Modelos 3D</h4>
                <p>Creo y modifico modelos en Blender dando instrucciones al agente.</p>
              </div>
            </li>
          </ul>
        </div>
      </div>
    </section>

    <!-- CERTIFICADOS -->
    <section class="section-py" id="certificados">
      <div class="section-eyebrow reveal">
        <h2 class="section-title mb-0">certificados/</h2>
      </div>
      <p class="section-lede mb-4 reveal">Formación complementaria en IA, ingeniería de datos y desarrollo full-stack.</p>

      <div class="certs-grid reveal">
        <button type="button" class="cert-tile" data-cert-index="0" data-bs-toggle="modal" data-bs-target="#certModal" data-cert-full="img/certs/AI-gen.png" data-cert-full-alt="Certificado de IA Generativa y su impacto en el negocio" aria-label="Ver certificado ampliado: IA Generativa y su impacto en el negocio">
          <img src="img/certs/AI-gen-sm.png" srcset="img/certs/AI-gen-sm-260.png 260w, img/certs/AI-gen-sm.png 440w" sizes="(min-width: 768px) 220px, 45vw" alt="Certificado de IA Generativa y su impacto en el negocio" width="440" height="339" loading="lazy" />
          <span class="cert-tile-caption">IA Generativa</span>
        </button>
        <button type="button" class="cert-tile" data-cert-index="1" data-bs-toggle="modal" data-bs-target="#certModal" data-cert-full="img/certs/udemy_JS.jpg" data-cert-full-alt="Certificado de JavaScript en Udemy" aria-label="Ver certificado ampliado: JavaScript · Udemy">
          <img src="img/certs/udemy_JS_sm.png" srcset="img/certs/udemy_JS_sm-260.png 260w, img/certs/udemy_JS_sm.png 440w" sizes="(min-width: 768px) 220px, 45vw" alt="Certificado de JavaScript en Udemy" width="440" height="339" loading="lazy" />
          <span class="cert-tile-caption">JavaScript &middot; Udemy</span>
        </button>
        <button type="button" class="cert-tile" data-cert-index="2" data-bs-toggle="modal" data-bs-target="#certModal" data-cert-full="img/certs/full-stack-eng.png" data-cert-full-alt="Certificado de Full-Stack Engineer" aria-label="Ver certificado ampliado: Full-Stack Engineer">
          <img src="img/certs/full-stack-sm.png" srcset="img/certs/full-stack-sm-260.png 260w, img/certs/full-stack-sm.png 440w" sizes="(min-width: 768px) 220px, 45vw" alt="Certificado de Full-Stack Engineer" width="440" height="339" loading="lazy" />
          <span class="cert-tile-caption">Full-Stack Engineer</span>
        </button>
        <button type="button" class="cert-tile" data-cert-index="3" data-bs-toggle="modal" data-bs-target="#certModal" data-cert-full="img/certs/data-eng.png" data-cert-full-alt="Certificado de Data Engineer" aria-label="Ver certificado ampliado: Data Engineer">
          <img src="img/certs/data-eng-sm.png" srcset="img/certs/data-eng-sm-260.png 260w, img/certs/data-eng-sm.png 440w" sizes="(min-width: 768px) 220px, 45vw" alt="Certificado de Data Engineer" width="440" height="339" loading="lazy" />
          <span class="cert-tile-caption">Data Engineer</span>
        </button>
        <button type="button" class="cert-tile" data-cert-index="4" data-bs-toggle="modal" data-bs-target="#certModal" data-cert-full="img/certs/claude.png" data-cert-full-alt="Certificado de Claude Code in Action" aria-label="Ver certificado ampliado: Claude Code in Action">
          <img src="img/certs/claude-sm.png" srcset="img/certs/claude-sm-260.png 260w, img/certs/claude-sm.png 440w" sizes="(min-width: 768px) 220px, 45vw" alt="Certificado de Claude Code in Action" width="440" height="339" loading="lazy" />
          <span class="cert-tile-caption">Claude Code in Action</span>
        </button>
      </div>
    </section>
  </div>

  <!-- Modal de certificados: uno solo, reutilizado para todos. El src/alt
       se rellena por JS (ver assets/js/certModal.js) leyendo los
       data-cert-full/-alt del botón .cert-tile que lo abrió. Añadir un
       certificado nuevo no requiere tocar este bloque. -->
  <div class="modal fade" id="certModal" tabindex="-1" aria-label="Certificado ampliado">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal"></button>
        <img src="" class="w-100" id="certModalImg" alt="" loading="lazy" />
        <button type="button" class="cert-modal-nav cert-modal-prev" aria-label="Certificado anterior">&lsaquo;</button>
        <button type="button" class="cert-modal-nav cert-modal-next" aria-label="Certificado siguiente">&rsaquo;</button>
      </div>
    </div>
  </div>

  <!--  CONTACTO  -->
  <div class="container mb-5" id="contact">
    <section class="section-py contact-grid">
      <div>
        <div class="section-eyebrow reveal">
          <h2 class="section-title mb-0">contacto/</h2>
        </div>
        <p class="section-lede reveal">Escríbeme y te respondo lo antes posible.</p>
        <ul class="contact-tarjetas reveal">
          <li class="tarjeta">
            <?= icono('equipo') ?>
            <div>
              <h3>Para tu equipo</h3>
              <p>¿Buscas desarrollador? Cuéntame cómo es el puesto.</p>
            </div>
          </li>
          <li class="tarjeta">
            <?= icono('ventana') ?>
            <div>
              <h3>Para tu proyecto</h3>
              <p>Hago webs y aplicaciones a medida.</p>
              <a href="/servicios/">mira mis servicios</a>
            </div>
          </li>
        </ul>
      </div>

      <div>
        <?php if ($mensaje_enviado): ?>
          <div class="contact-window mb-4">
            <div class="alert alert-success alert-dismissible fade show mb-0" role="alert">
              <strong>¡Mensaje enviado!</strong> Gracias por contactarme. Me pondré en contacto contigo pronto.
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          </div>
        <?php elseif (!empty($error_mensaje)): ?>
          <div class="contact-window mb-4">
            <div class="alert alert-danger alert-dismissible fade show mb-0" role="alert">
              <strong>Error:</strong> <?php echo htmlspecialchars($error_mensaje); ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          </div>
        <?php endif; ?>
        <?php if (!$mensaje_enviado): ?>
          <form method="POST" action="#contact" class="panel contact-window reveal">
            <div class="field-group">
              <input type="text" name="website" id="website" style="position: absolute; left: -9999px" tabindex="-1" autocomplete="off" aria-hidden="true" />
              <div class="field-row">
                <div>
                  <label class="field-label" for="nombre">nombre</label>
                  <input type="text" class="field" name="nombre" id="nombre" value="<?php echo $nombre; ?>" required />
                </div>
                <div>
                  <label class="field-label" for="apellidos">apellidos</label>
                  <input type="text" class="field" name="apellidos" id="apellidos" value="<?php echo $apellidos; ?>" required />
                </div>
              </div>
              <div class="mb-3">
                <label class="field-label" for="email">email</label>
                <input type="email" class="field" name="email" id="email" value="<?php echo $email; ?>" required />
              </div>
              <div class="mb-3">
                <label class="field-label" for="asunto">asunto</label>
                <input type="text" class="field" name="asunto" id="asunto" value="<?php echo $asunto; ?>" required />
              </div>
              <div class="mb-4">
                <label class="field-label" for="mensaje">mensaje</label>
                <textarea class="field" id="mensaje" name="mensaje" rows="5" style="height: 150px" required><?php echo $mensaje; ?></textarea>
              </div>
              <?php if ($turnstileActivo): ?>
                <div class="mb-4" id="turnstile" data-sitekey="<?php echo htmlspecialchars($turnstileSiteKey); ?>"></div>
                <noscript>
                  <p>El captcha necesita JavaScript. Si lo tienes desactivado, escríbeme a <a href="mailto:alvaromartinezdev@gmail.com">alvaromartinezdev@gmail.com</a>.</p>
                </noscript>
              <?php endif; ?>
              <button type="submit" class="btn boton w-100">enviar</button>
              <p class="form-nota">Usaré tus datos solo para responderte. <a href="/privacidad/">Más información</a></p>
            </div>
          </form>
        <?php endif; ?>
      </div>

      <ul class="contact-tarjetas reveal">
        <li class="tarjeta">
          <?= icono('lista') ?>
          <div>
            <h3>Qué contarme</h3>
            <p>Qué necesitas, para cuándo y, si lo tienes, un ejemplo que te guste.</p>
          </div>
        </li>
        <li class="tarjeta">
          <?= icono('lugar') ?>
          <div>
            <h3>Dónde estoy</h3>
            <p>En Murcia, disponible para proyectos en toda España.</p>
          </div>
        </li>
        <li class="tarjeta">
          <?= icono('mensaje') ?>
          <div>
            <h3>Si prefieres otra vía</h3>
            <p>También me encuentras en LinkedIn.</p>
            <a href="https://www.linkedin.com/in/alvaromartinezdev" target="_blank" rel="noopener noreferrer">ir a mi perfil</a>
          </div>
        </li>
      </ul>
    </section>
  </div>
  </main>

  <div class="container-fluid mb-4">
    <footer class="row mt-4" style="border-top: 1px solid var(--border-soft); padding-top: 32px;">
      <div class="col-12 text-center d-flex flex-column justify-content-center align-items-center">
        <nav class="nav justify-content-center mb-3 align-items-center gap-2">
          <a class="nav-link icono" href="https://github.com/amartinezdev/" target="_blank" rel="noopener noreferrer" title="GitHub" aria-label="GitHub">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" class="bi bi-github" fill="currentColor" aria-hidden="true">
              <use href="#icon-github"></use>
            </svg>
          </a>
          <a class="nav-link icono" href="https://www.linkedin.com/in/alvaromartinezdev" target="_blank" rel="noopener noreferrer" title="LinkedIn" aria-label="LinkedIn">
            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" class="bi bi-linkedin" fill="currentColor" aria-hidden="true">
              <use href="#icon-linkedin"></use>
            </svg>
          </a>
          <a class="nav-link icono" href="mailto:alvaromartinezdev@gmail.com" title="Correo electrónico" aria-label="Correo electrónico">
            <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" class="bi bi-envelope-at-fill" fill="currentColor" aria-hidden="true">
              <use href="#icon-envelope"></use>
            </svg>
          </a>
        </nav>
        <nav class="footer-links mb-2" aria-label="Más páginas">
          <a href="/servicios/">servicios</a>
          <a href="/privacidad/">privacidad</a>
        </nav>
        <p class="mb-3 mono" style="font-size: 0.8rem; color: var(--text-faint);">&copy; 2027 Álvaro Martínez. Casi todos los derechos reservados.</p>
      </div>
    </footer>
  </div>

  <button id="backToTop" class="back-to-top" aria-label="Volver arriba" title="Volver arriba" type="button">
    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" aria-hidden="true">
      <use href="#icon-arrow-up"></use>
    </svg>
  </button>

  <script src="assets/js/palabras.js" defer></script>
  <script src="assets/js/cambiarTema.js" defer></script>
  <script src="assets/js/backToTop.js" defer></script>
  <script src="assets/js/scrollspy.js" defer></script>
  <script src="assets/js/scrollReveal.js" defer></script>
  <script src="assets/js/heroReveal.js" defer></script>
  <script src="assets/js/heroMar.js?v=20270101b" defer></script>
  <script src="assets/js/timelineProgress.js" defer></script>
  <script src="assets/js/certModal.js?v=20270101b" defer></script>
  <script src="assets/js/servicioAsunto.js?v=20270101b" defer></script>
  <?php if ($turnstileActivo && !$mensaje_enviado): ?>
    <script src="assets/js/turnstile.js" defer></script>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=iniciarTurnstile" defer></script>
  <?php endif; ?>
</body>

</html>
