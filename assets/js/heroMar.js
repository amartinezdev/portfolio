/*
  Portada: la cuadrícula de puntos de la web convertida en un mar en 3D.
  Se mece sola, se levanta bajo el ratón y cada paso, clic o toque deja
  una onda que se aleja. Las crestas se tiñen del color de acento.

  WebGL sin librerías: toda la superficie se calcula en la tarjeta
  gráfica. Si no hay WebGL la portada se queda con el texto, sin más.
  Solo trabaja mientras está a la vista.
*/
(function () {
  var hero = document.querySelector(".hero-section");
  var canvas = document.querySelector(".hero-canvas");
  if (!hero || !canvas) return;

  var PASO = 0.062; // separación entre puntos: menos es más densa
  var CERCA = 1.05; // de dónde a dónde llega la superficie
  var LEJOS = 7;
  var FOCAL = 1.5;
  var ALTURA = 0.86; // de la cámara sobre la superficie
  var HORIZONTE = 0.04; // en pantalla: 1 arriba, -1 abajo
  var ONDAS = 8;

  var VERTICES = [
    "attribute vec2 punto;",
    "uniform float t, aspecto, escala, entrada;",
    "uniform vec3 raton;", // x, z, fuerza
    "uniform vec4 ondas[" + ONDAS + "];", // x, z, edad, fuerza
    "varying float alto, bruma;",
    "void main() {",
    "  float x = punto.x, z = punto.y;",
    "  float y = 0.085 * sin(x * 0.9 + t * 0.55)",
    "          + 0.07 * sin(z * 1.5 - t * 0.7 + x * 0.35)",
    "          + 0.04 * sin((x + z) * 2.1 + t * 0.9);",
    "  float d = distance(punto, raton.xy);",
    "  y += raton.z * 0.07 * raton.y * exp(-d * d * 1.7);", // más alta cuanto más lejos, para verse igual
    "  for (int i = 0; i < " + ONDAS + "; i++) {",
    "    float edad = ondas[i].z;",
    "    float q = distance(punto, ondas[i].xy) - edad * 1.25;",
    "    y += ondas[i].w * exp(-edad * 1.1) * exp(-q * q * 7.0) * cos(q * 8.0);",
    "  }",
    "  y *= entrada;",
    "  alto = y;",
    "  bruma = (1.0 - smoothstep(2.4, " + LEJOS.toFixed(1) + ", z)) * entrada;",
    "  gl_Position = vec4(x * " + FOCAL.toFixed(2) + " / z / aspecto,",
    "    " + HORIZONTE.toFixed(3) + " + (y - " + ALTURA.toFixed(2) + ") * " + FOCAL.toFixed(2) + " / z, 0.0, 1.0);",
    "  gl_PointSize = escala * (4.6 / z) * (1.0 + clamp(y, 0.0, 0.4) * 2.0) + escala * 0.7;",
    "}",
  ].join("\n");

  var COLOR = [
    "precision mediump float;",
    "uniform vec3 base, acento;",
    "uniform float fuerza;",
    "varying float alto, bruma;",
    "void main() {",
    "  float r = length(gl_PointCoord - 0.5);",
    "  float disco = 1.0 - smoothstep(0.32, 0.5, r);",
    "  float cresta = smoothstep(0.03, 0.26, alto);",
    "  float a = disco * bruma * mix(0.26, 1.0, cresta) * fuerza;",
    "  gl_FragColor = vec4(mix(base, acento, smoothstep(-0.02, 0.16, alto)) * a, a);",
    "}",
  ].join("\n");

  var quieto = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var gl, u, total;
  var aspecto = 1;
  var ondas = new Float32Array(ONDAS * 4);
  var siguiente = 0;
  var raton = { x: 0, z: 2.4, meta: 0, fuerza: 0, mx: 0, mz: 2.4, ux: 0, uz: 0 };
  var reloj = quieto ? 4 : 0;
  var ultima = 0; // cuándo cayó la última onda
  var antes = 0;
  var raf = null;
  var visible = false;

  function compilar(tipo, codigo) {
    var s = gl.createShader(tipo);
    gl.shaderSource(s, codigo);
    gl.compileShader(s);
    return s;
  }

  function preparar() {
    gl = canvas.getContext("webgl", { alpha: true, antialias: false, premultipliedAlpha: true });
    if (!gl) return false;
    var p = gl.createProgram();
    gl.attachShader(p, compilar(gl.VERTEX_SHADER, VERTICES));
    gl.attachShader(p, compilar(gl.FRAGMENT_SHADER, COLOR));
    gl.bindAttribLocation(p, 0, "punto");
    gl.linkProgram(p);
    if (!gl.getProgramParameter(p, gl.LINK_STATUS)) return false;
    gl.useProgram(p);
    u = {};
    ["t", "aspecto", "escala", "entrada", "raton", "ondas", "base", "acento", "fuerza"].forEach(function (n) {
      u[n] = gl.getUniformLocation(p, n);
    });
    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    gl.enableVertexAttribArray(0);
    gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);
    gl.enable(gl.BLEND);
    gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
    medir();
    leerTema();
    return true;
  }

  function medir() {
    var w = canvas.clientWidth, h = canvas.clientHeight;
    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = Math.round(w * dpr);
    canvas.height = Math.round(h * dpr);
    gl.viewport(0, 0, canvas.width, canvas.height);
    aspecto = w / h;
    gl.uniform1f(u.aspecto, aspecto);
    gl.uniform1f(u.escala, dpr * Math.max(0.8, Math.min(1.25, h / 800)));

    // Solo los puntos que caben en el cono de visión
    var puntos = [];
    for (var z = CERCA; z < LEJOS; z += PASO) {
      var lado = Math.ceil(((aspecto * z) / FOCAL + 0.1) / PASO);
      for (var i = -lado; i <= lado; i++) puntos.push(i * PASO, z);
    }
    total = puntos.length / 2;
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(puntos), gl.STATIC_DRAW);
  }

  function leerTema() {
    var claro = document.documentElement.getAttribute("data-bs-theme") === "light";
    var rgb = getComputedStyle(document.documentElement).getPropertyValue("--glow-rgb").split(",");
    var acento = rgb.length === 3 ? rgb.map(function (n) { return n / 255; }) : [0.9, 0.75, 0.48];
    gl.uniform3fv(u.acento, acento);
    gl.uniform3fv(u.base, claro ? [0.25, 0.23, 0.2] : [0.75, 0.73, 0.7]);
    gl.uniform1f(u.fuerza, claro ? 1 : 0.95);
  }

  function soltarOnda(x, z, fuerza) {
    ondas.set([x, z, 0, fuerza], siguiente * 4);
    siguiente = (siguiente + 1) % ONDAS;
    ultima = reloj;
  }

  function dibujar(entrada) {
    gl.clearColor(0, 0, 0, 0);
    gl.clear(gl.COLOR_BUFFER_BIT);
    gl.uniform1f(u.t, reloj);
    gl.uniform1f(u.entrada, entrada);
    gl.uniform3f(u.raton, raton.x, raton.z, raton.fuerza);
    gl.uniform4fv(u.ondas, ondas);
    gl.drawArrays(gl.POINTS, 0, total);
  }

  function paso(ahora) {
    var dt = Math.min(0.05, (ahora - antes) / 1000);
    antes = ahora;
    reloj += dt;

    var suave = 1 - Math.exp(-dt * 7);
    raton.x += (raton.mx - raton.x) * suave;
    raton.z += (raton.mz - raton.z) * suave;
    raton.fuerza += (raton.meta - raton.fuerza) * (1 - Math.exp(-dt * 3.5));
    for (var i = 0; i < ONDAS; i++) ondas[i * 4 + 2] += dt;

    // Sin nadie tocándolo, cae una gota de vez en cuando
    if (reloj - ultima > 5.5) {
      soltarOnda((Math.random() - 0.5) * 2.4 * Math.min(1.4, aspecto), 1.9 + Math.random() * 1.3, 0.2);
    }

    var e = Math.min(1, reloj / 1.8);
    dibujar(1 - Math.pow(1 - e, 3));
    raf = requestAnimationFrame(paso);
  }

  // Del cursor en pantalla al punto de la superficie que hay debajo
  function situar(e) {
    var r = canvas.getBoundingClientRect();
    var nx = ((e.clientX - r.left) / r.width) * 2 - 1;
    var ny = 1 - ((e.clientY - r.top) / r.height) * 2;
    var bajo = HORIZONTE - ny;
    raton.mz = bajo > 0 ? Math.max(1.25, Math.min(3.6, (ALTURA * FOCAL) / bajo)) : 3.6;
    raton.mx = (nx * aspecto * raton.mz) / FOCAL;
  }

  function mover(e) {
    situar(e);
    if (!raton.meta) {
      raton.x = raton.ux = raton.mx;
      raton.z = raton.uz = raton.mz;
    }
    raton.meta = 1;
    if (Math.hypot(raton.mx - raton.ux, raton.mz - raton.uz) > 0.75) {
      raton.ux = raton.mx;
      raton.uz = raton.mz;
      soltarOnda(raton.mx, raton.mz, 0.07);
    }
  }

  function arrancar() {
    if (visible && !raf && !quieto) {
      antes = performance.now();
      raf = requestAnimationFrame(paso);
    }
  }

  function parar() {
    cancelAnimationFrame(raf);
    raf = null;
  }

  for (var i = 0; i < ONDAS; i++) ondas[i * 4 + 2] = 99;
  if (!preparar()) return;
  soltarOnda(0, 2.1, 0.3); // la onda de bienvenida
  if (quieto) {
    ondas[2] = 0.6;
    dibujar(1);
  }

  new ResizeObserver(function () {
    medir();
    if (!raf) dibujar(1);
  }).observe(canvas);
  new MutationObserver(function () {
    leerTema();
    if (!raf) dibujar(1);
  }).observe(document.documentElement, { attributes: true, attributeFilter: ["data-bs-theme"] });
  canvas.addEventListener("webglcontextlost", function (e) {
    e.preventDefault();
    parar();
  });
  canvas.addEventListener("webglcontextrestored", function () {
    if (!preparar()) return;
    if (quieto) dibujar(1);
    arrancar();
  });

  if (quieto) return;

  hero.addEventListener("pointermove", mover);
  hero.addEventListener("pointerdown", function (e) {
    situar(e);
    soltarOnda(raton.mx, raton.mz, 0.26);
  });
  ["pointerleave", "pointercancel"].forEach(function (n) {
    hero.addEventListener(n, function () { raton.meta = 0; });
  });

  new IntersectionObserver(function (entradas) {
    visible = entradas[entradas.length - 1].isIntersecting;
    if (visible) arrancar();
    else parar();
  }).observe(hero);
})();
