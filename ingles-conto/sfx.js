/* ============================================================
 * SFX — efeitos sonoros estilo game, gerados no navegador
 * (Web Audio API, sem arquivos de áudio).
 *
 * SFX.unlock()        → chamar num clique/tecla (exigência dos navegadores)
 * SFX.play('nome')    → join, question, vote, tick, tickHigh, timeup,
 *                       reveal, whoosh, fanfare, error, click
 * SFX.music(true|false) → música de fundo do lobby
 * SFX.muted / SFX.setMuted(bool)
 * ============================================================ */
(function () {
  let ctx = null, master = null, musicTimer = null, musicStep = 0;
  const S = { muted: false };
  try { S.muted = localStorage.getItem('sfx_muted') === '1'; } catch (e) {}

  function ac() {
    if (!ctx) {
      const AC = window.AudioContext || window.webkitAudioContext;
      if (!AC) return null;
      ctx = new AC();
      master = ctx.createGain();
      master.gain.value = S.muted ? 0 : 0.6;
      master.connect(ctx.destination);
    }
    if (ctx.state === 'suspended') ctx.resume();
    return ctx;
  }

  // nota com envelope: freq Hz, início (s a partir de agora), duração, tipo, volume
  function tone(f, t0, d, type = 'square', vol = 0.18, f2 = null) {
    const c = ac(); if (!c) return;
    const t = c.currentTime + t0;
    const o = c.createOscillator(), g = c.createGain();
    o.type = type;
    o.frequency.setValueAtTime(f, t);
    if (f2) o.frequency.exponentialRampToValueAtTime(f2, t + d);
    g.gain.setValueAtTime(0.0001, t);
    g.gain.exponentialRampToValueAtTime(vol, t + 0.01);
    g.gain.exponentialRampToValueAtTime(0.0001, t + d);
    o.connect(g).connect(master);
    o.start(t); o.stop(t + d + 0.05);
  }

  function noise(t0, d, vol = 0.2, fFrom = 800, fTo = 4000, q = 1) {
    const c = ac(); if (!c) return;
    const t = c.currentTime + t0;
    const len = Math.max(1, Math.floor(c.sampleRate * d));
    const buf = c.createBuffer(1, len, c.sampleRate), data = buf.getChannelData(0);
    for (let i = 0; i < len; i++) data[i] = Math.random() * 2 - 1;
    const src = c.createBufferSource(); src.buffer = buf;
    const bp = c.createBiquadFilter(); bp.type = 'bandpass'; bp.Q.value = q;
    bp.frequency.setValueAtTime(fFrom, t); bp.frequency.exponentialRampToValueAtTime(fTo, t + d);
    const g = c.createGain();
    g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(vol, t + d * 0.3);
    g.gain.exponentialRampToValueAtTime(0.0001, t + d);
    src.connect(bp).connect(g).connect(master);
    src.start(t); src.stop(t + d + 0.05);
  }

  const N = { C4: 261.6, E4: 329.6, G4: 392, A4: 440, B4: 493.9, C5: 523.3, D5: 587.3, E5: 659.3, F5: 698.5,
              G5: 784, A5: 880, C6: 1046.5, E6: 1318.5, G6: 1568, A2: 110, C3: 130.8, F2: 87.3, G2: 98 };

  const SOUNDS = {
    // alguém entrou
    join()     { tone(660, 0, 0.09, 'triangle', 0.22, 990); tone(1320, 0.08, 0.12, 'sine', 0.15); },
    // pergunta apareceu
    question() { [N.C5, N.E5, N.G5, N.C6].forEach((f, i) => tone(f, i * 0.09, 0.16, 'square', 0.12));
                 tone(N.C6, 0.36, 0.4, 'triangle', 0.18); },
    // voto recebido
    vote()     { tone(880, 0, 0.06, 'triangle', 0.16); tone(1320, 0.05, 0.09, 'triangle', 0.14); },
    click()    { tone(1200, 0, 0.04, 'square', 0.08); },
    // tique do cronômetro
    tick()     { tone(1000, 0, 0.05, 'square', 0.07); },
    tickHigh() { tone(1500, 0, 0.08, 'square', 0.13); },
    // acabou o tempo
    timeup()   { tone(220, 0, 0.55, 'sawtooth', 0.2, 110); tone(233, 0, 0.55, 'sawtooth', 0.12, 116); },
    // rufar de tambor + ta-dá
    reveal()   { for (let i = 0; i < 14; i++) noise(i * 0.055, 0.06, 0.05 + i * 0.012, 180, 260, 0.8);
                 [N.C5, N.E5, N.G5].forEach(f => tone(f, 0.82, 0.7, 'square', 0.1));
                 tone(N.C6, 0.82, 0.9, 'triangle', 0.2); },
    // troca de cena
    whoosh()   { noise(0, 0.32, 0.12, 400, 3500, 0.7); },
    // final
    fanfare()  { const m = [[N.G4,0],[N.C5,.15],[N.E5,.3],[N.G5,.45],[N.E5,.7],[N.G5,.85],[N.C6,1.0]];
                 m.forEach(([f, t]) => tone(f, t, 0.22, 'square', 0.12));
                 [N.C5, N.E5, N.G5, N.C6].forEach(f => tone(f, 1.25, 1.1, 'triangle', 0.1)); },
    error()    { tone(200, 0, 0.18, 'square', 0.14); tone(150, 0.16, 0.25, 'square', 0.14); },
  };

  S.unlock = () => { ac(); };
  S.play = (name) => { if (S.muted) return; try { const c = ac(); if (c && SOUNDS[name]) SOUNDS[name](); } catch (e) {} };

  // música do lobby: baixo + arpejo em loop (8 bits)
  const BASS = [N.C3, N.C3, N.A2, N.A2, N.F2, N.F2, N.G2, N.G2];
  const ARP  = [[N.C5, N.E5, N.G5, N.E5], [N.A4, N.C5, N.E5, N.C5], [N.F5, N.A4, N.C5, N.A4], [N.G4, N.B4, N.D5, N.B4]];
  S.music = (on) => {
    clearInterval(musicTimer); musicTimer = null;
    if (!on) return;
    const beat = 0.19;
    const step = () => {
      if (S.muted || !ctx) return;
      const bar = Math.floor(musicStep / 8) % 4, i = musicStep % 8;
      if (i % 2 === 0) tone(BASS[(bar * 2 + i / 2) % 8] , 0, beat * 1.8, 'triangle', 0.10);
      tone(ARP[bar][i % 4], 0, beat * 0.9, 'square', 0.035);
      musicStep++;
    };
    musicTimer = setInterval(step, 190);
  };

  S.setMuted = (m) => {
    S.muted = m;
    try { localStorage.setItem('sfx_muted', m ? '1' : '0'); } catch (e) {}
    if (master) master.gain.value = m ? 0 : 0.6;
  };

  window.SFX = S;
})();
