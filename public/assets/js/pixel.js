/* Pasaje CoDi · ciudad en pixel art animada (metro, combis, microbús y taxi rosa cruzando una ciudad estilo CDMX).
   Todo se dibuja con rectángulos en un lienzo de baja resolución que se escala sin suavizar: puro pixel art, sin imágenes. */
(function () {
  'use strict';
  var C = { paper: '#f7f4ec', cloud: '#ebe5d3', far: '#d9d2bd', mid: '#c4bca4', near: '#aaa089', win: '#f7f4ec', ink: '#151515',
    road: '#2b2b2b', dash: '#f7f4ec', walk: '#8a8269', orange: '#ff6a13', orangeL: '#ff9a55', white: '#ffffff', green: '#1fa855',
    pink: '#ff7ab8', glass: '#151515', metal: '#6b6558', snow: '#ffffff', sun: '#ffd23f' };
  var DIGITS = { '0': '111101101101111', '1': '010110010010111', '2': '111001111100111', '3': '111001111001111', '4': '101101111001001',
    '5': '111100111001111', '6': '111100111101111', '7': '111001001001001', '8': '111101111101111', '9': '111101111001111',
    '+': '000010111010000', '$': '011110010011110', '.': '000000000000010' };

  function Scene(cv) {
    var strip = cv.getAttribute('data-mode') === 'strip';
    var W = 320, H = strip ? 72 : 120, OY = strip ? -48 : 0;
    cv.width = W; cv.height = H;
    var g = cv.getContext('2d'); g.imageSmoothingEnabled = false;
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var seed = 7; function rnd() { seed = (seed * 16807) % 2147483647; return (seed - 1) / 2147483646; }

    function R(x, y, w, h, c) { g.fillStyle = c; g.fillRect(Math.round(x), Math.round(y + OY), w, h); }
    function text(str, x, y, c) {
      for (var i = 0; i < str.length; i++) {
        var m = DIGITS[str[i]]; if (!m) continue;
        for (var k = 0; k < 15; k++) if (m[k] === '1') R(x + i * 4 + (k % 3), y + ((k / 3) | 0), 1, 1, c);
      }
    }
    // --- ciudad de fondo: edificios generados una vez (se repiten en bucle)
    function layer(count, minH, maxH, wMin, wMax, color) {
      var arr = [], x = 0; while (x < W + 40) { var w = wMin + ((rnd() * (wMax - wMin)) | 0); arr.push({ x: x, w: w, h: minH + ((rnd() * (maxH - minH)) | 0), win: rnd() > .35 }); x += w + ((rnd() * 4) | 0); }
      return { b: arr, color: color, span: x };
    }
    var far = layer(0, 18, 38, 10, 22, C.far), mid = layer(0, 14, 32, 12, 26, C.mid), near = layer(0, 10, 24, 14, 28, C.near);
    function drawLayer(L, base, speed, t, windows) {
      var off = (t * speed) % L.span;
      for (var rep = -1; rep <= 1; rep++) L.b.forEach(function (b) {
        var x = b.x - off + rep * L.span; if (x > W || x + b.w < 0) return;
        R(x, base - b.h, b.w, b.h, L.color);
        if (windows && b.win) for (var yy = base - b.h + 3; yy < base - 3; yy += 5) for (var xx = x + 2; xx < x + b.w - 2; xx += 4) R(xx, yy, 2, 2, C.win);
      });
    }
    function torre(x, base) { // silueta tipo Torre Latinoamericana
      R(x, base - 34, 12, 34, C.near); R(x + 2, base - 44, 8, 10, C.near); R(x + 4, base - 54, 4, 10, C.near); R(x + 5, base - 64, 2, 10, C.near);
      for (var yy = base - 32; yy < base - 4; yy += 5) R(x + 2, yy, 2, 2, C.win), R(x + 8, yy, 2, 2, C.win);
    }
    function volcan(t) { // Popocatépetl con fumarola
      var cx = 262, base = 78; for (var i = 0; i < 40; i++) { R(cx - 40 + i, base - Math.round(i * 0.9), 80 - i * 2, 1, C.far); }
      for (var j = 0; j < 7; j++) R(cx - 6 + j * 0, base - 36 + j, 12 - j * 0, 1, C.paper); // cráter
      for (var k = 0; k < 3; k++) { var p = ((t * 0.5) + k * 0.33) % 1; R(cx - 2 + Math.sin(p * 6 + k) * 4, base - 38 - p * 22, 6 - p * 3 | 0 || 1, 4 - p * 2 | 0 || 1, C.cloud); }
    }
    function nube(x, y) { R(x, y, 18, 3, C.cloud); R(x + 4, y - 2, 10, 2, C.cloud); }

    // --- vías y calle
    function vias() {
      R(0, 66, W, 3, C.metal); R(0, 69, W, 1, C.ink);
      for (var x = 8; x < W; x += 40) R(x, 70, 4, 26, C.metal);
      R(0, 96, W, 24, C.road); R(0, 94, W, 2, C.walk);
      for (var d = 0; d < W; d += 16) R(d, 108, 8, 1, C.dash);
    }
    // --- vehículos (dibujados mirando a la derecha; dir = -1 los voltea)
    function flipWrap(x, w, dir, fn) { if (dir > 0) { fn(x, 1); return; } g.save(); g.translate(Math.round(x * 2 + w), 0); g.scale(-1, 1); fn(x, -1); g.restore(); }
    function wheel(x, y, t) { R(x, y, 5, 5, C.ink); R(x + 1, y + 1, 3, 3, C.metal); R(x + 2 + (((t * 8) | 0) % 2), y + 2, 1, 1, C.paper); }
    function metro(x, t, dir) {
      var cars = 3, cw = 44, total = cars * cw + (cars - 1);
      flipWrap(x, total, dir, function (x0) {
        for (var c = 0; c < cars; c++) {
          var cx = x0 + c * (cw + 1), y = 52;
          R(cx, y, cw, 13, C.orange); R(cx, y, cw, 2, C.orangeL); R(cx, y + 8, cw, 1, C.white); R(cx, y + 11, cw, 2, C.ink);
          for (var w = 0; w < 5; w++) if (w !== 2) R(cx + 4 + w * 8, y + 3, 5, 4, C.glass); else R(cx + 4 + w * 8, y + 3, 5, 9, C.white);
          R(cx + 2, y + 13, 5, 2, C.ink); R(cx + cw - 7, y + 13, 5, 2, C.ink);
        }
        var nx = x0 + total; R(nx, 55, 3, 8, C.orange); R(nx - 6, 55, 5, 4, C.white);
      });
      return total;
    }
    function combi(x, t, dir) {
      flipWrap(x, 30, dir, function (x0) {
        var y = 85; R(x0, y + 4, 30, 9, C.white); R(x0 + 2, y, 24, 5, C.white); R(x0, y + 9, 30, 3, C.green); R(x0 + 3, y + 1, 5, 3, C.glass); R(x0 + 10, y + 1, 5, 3, C.glass); R(x0 + 17, y + 1, 5, 3, C.glass);
        R(x0 + 25, y + 1, 4, 4, C.glass); R(x0 + 29, y + 8, 1, 2, C.sun); R(x0 + 24, y - 1, 2, 1, C.ink);
        wheel(x0 + 4, y + 11, t); wheel(x0 + 21, y + 11, t);
      });
    }
    function micro(x, t, dir) {
      flipWrap(x, 40, dir, function (x0) {
        var y = 80; R(x0, y, 40, 17, C.green); R(x0, y + 5, 40, 3, C.white); R(x0 + 2, y + 2, 6, 5, C.glass);
        for (var i = 0; i < 4; i++) R(x0 + 10 + i * 7, y + 2, 5, 5, C.glass); R(x0 + 34, y + 2, 5, 7, C.glass); R(x0 + 39, y + 12, 1, 2, C.sun);
        R(x0, y + 14, 40, 3, C.ink); wheel(x0 + 6, y + 14, t); wheel(x0 + 28, y + 14, t);
      });
    }
    function taxi(x, t, dir) {
      flipWrap(x, 28, dir, function (x0) {
        var y = 92; R(x0, y + 4, 28, 6, C.pink); R(x0 + 6, y, 14, 5, C.white); R(x0 + 8, y + 1, 4, 3, C.glass); R(x0 + 14, y + 1, 4, 3, C.glass); R(x0 + 27, y + 6, 1, 2, C.sun);
        wheel(x0 + 4, y + 8, t); wheel(x0 + 19, y + 8, t);
      });
    }

    // --- movimiento: cada vehículo cruza y reaparece
    var veh = [
      { f: metro, w: 133, y: 0, speed: 38, dir: 1, delay: 0, gap: 2.5 },
      { f: combi, w: 30, y: 0, speed: 30, dir: 1, delay: 1.0, gap: 1.5, pay: true },
      { f: micro, w: 40, y: 0, speed: 24, dir: -1, delay: 0.5, gap: 2 },
      { f: taxi, w: 28, y: 0, speed: 36, dir: -1, delay: 3.2, gap: 3 },
      { f: combi, w: 30, y: 0, speed: 22, dir: 1, delay: 5.5, gap: 4 }
    ];
    function pos(v, t) {
      var span = W + v.w + 20, period = span / v.speed + v.gap, tt = (t + v.delay * 3) % period, p = Math.min(1, tt * v.speed / span);
      var dist = tt * v.speed; if (dist > span) return null;
      return v.dir > 0 ? -v.w - 10 + dist : W + 10 - dist;
    }
    var pops = [];
    function frame(ms) {
      var t = ms / 1000;
      R(0, -OY, W, H, C.paper); g.fillStyle = C.paper; g.fillRect(0, 0, W, H);
      if (!strip) {
        R(34, 20, 10, 10, C.sun); nube(((t * 3) % (W + 40)) - 30, 16); nube(((t * 2 + 170) % (W + 40)) - 30, 30); nube(((t * 1.4 + 90) % (W + 40)) - 30, 10);
        volcan(t); drawLayer(far, 80, 3, t, false); torre(86, 80); drawLayer(mid, 90, 7, t, true); drawLayer(near, 97, 12, t, true);
      } else { drawLayer(near, 97, 12, t, true); }
      vias();
      veh.forEach(function (v, i) {
        var x = pos(v, t); if (x === null) { v.on = false; return; }
        v.f(x, t, v.dir);
        if (v.pay) {
          var cx = x + 15; if (!v.on) { v.on = true; v.paid = false; }
          if (!v.paid && cx > 120 && cx < 200 && v.dir > 0) { v.paid = true; pops.push({ v: v, t0: t, dx: 4 }); }
        }
      });
      pops = pops.filter(function (p) { return t - p.t0 < 2.2; });
      pops.forEach(function (p) {
        var x = pos(p.v, t); if (x === null) return; var age = t - p.t0, y = 76 - age * 9;
        R(x + p.dx - 1, y - 1, 25, 7, C.ink); text('+$12', x + p.dx + 1, y, C.orange); [[17,3],[18,4],[19,3],[20,2],[21,1]].forEach(function (q) { R(x + p.dx + q[0], y + q[1], 1, 1, C.green); });
      });
    }
    var raf = 0, last = 0;
    function loop(now) { raf = requestAnimationFrame(loop); if (now - last < 33) return; last = now; frame(now); }
    frame(1500);
    if (!reduce) { var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { if (!raf) raf = requestAnimationFrame(loop); } else { cancelAnimationFrame(raf); raf = 0; } }); }) : null; if (io) io.observe(cv); else raf = requestAnimationFrame(loop); }
  }
  function init() { if (document.body.classList.contains('driver')) return; [].forEach.call(document.querySelectorAll('canvas.pixscene'), Scene); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
