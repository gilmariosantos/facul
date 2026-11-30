/* Confete em canvas, sem bibliotecas. confetti({ count, duration, spread, origin: {x, y} }) */
(function () {
  const COLORS = ['#fca311', '#e63946', '#2ecc71', '#457b9d', '#ffd166', '#9b5de5', '#f1faee'];
  let canvas = null, ctx = null, parts = [], raf = null;

  function setup() {
    if (canvas) return;
    canvas = document.createElement('canvas');
    canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:9999';
    document.body.appendChild(canvas);
    ctx = canvas.getContext('2d');
    const fit = () => { canvas.width = innerWidth * devicePixelRatio; canvas.height = innerHeight * devicePixelRatio; };
    fit(); addEventListener('resize', fit);
  }

  function frame() {
    const W = canvas.width, H = canvas.height, now = performance.now();
    ctx.clearRect(0, 0, W, H);
    parts = parts.filter(p => p.y < H + 40 && now < p.die);
    for (const p of parts) {
      p.vy += p.g; p.vx *= 0.99; p.x += p.vx + Math.sin((now + p.t) / 300) * p.sway; p.y += p.vy; p.r += p.vr;
      ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.r);
      ctx.fillStyle = p.c; ctx.globalAlpha = Math.min(1, (p.die - now) / 600);
      if (p.round) { ctx.beginPath(); ctx.arc(0, 0, p.s / 2, 0, 7); ctx.fill(); }
      else ctx.fillRect(-p.s / 2, -p.s / 4, p.s, p.s / 2);
      ctx.restore();
    }
    if (parts.length) raf = requestAnimationFrame(frame); else { raf = null; ctx.clearRect(0, 0, W, H); }
  }

  window.confetti = function (o = {}) {
    try {
      setup();
      const dpr = devicePixelRatio, count = o.count || 160, spread = o.spread || 1;
      const ox = (o.origin?.x ?? 0.5) * canvas.width, oy = (o.origin?.y ?? 0.3) * canvas.height;
      const life = performance.now() + (o.duration || 4500);
      for (let i = 0; i < count; i++) {
        const a = -Math.PI / 2 + (Math.random() - 0.5) * Math.PI * 0.9 * spread, v = (6 + Math.random() * 9) * dpr;
        parts.push({ x: ox, y: oy, vx: Math.cos(a) * v, vy: Math.sin(a) * v, g: 0.22 * dpr, sway: Math.random() * 1.5 * dpr,
          r: Math.random() * 6, vr: (Math.random() - 0.5) * 0.3, s: (7 + Math.random() * 7) * dpr, t: Math.random() * 1000,
          c: COLORS[(Math.random() * COLORS.length) | 0], round: Math.random() < 0.3, die: life + Math.random() * 800 });
      }
      if (!raf) raf = requestAnimationFrame(frame);
    } catch (e) {}
  };
  // chuva de confete de cima, por alguns segundos
  window.confettiRain = function (ms = 3500) {
    const end = Date.now() + ms;
    (function burst() {
      confetti({ count: 40, origin: { x: Math.random(), y: -0.05 }, spread: 2, duration: 3500 });
      if (Date.now() < end) setTimeout(burst, 250);
    })();
  };
})();
