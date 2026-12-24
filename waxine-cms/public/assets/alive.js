// Alive: small reactions that make the page feel handled (see "Alive" in screen.css).
//
//   pencil trail   the pointer leaves a thin graphite line that fades within
//                  about a second; only while the signs of use (webartrose) are on
//   menu           an item tips away from the side the pointer comes in from,
//                  as if you nudge it; a line draws in along the menu's edge
//   cards          tilt towards the pointer, with a faint sheen where it is
//   fog            cards, spreads and figures come into focus as they scroll in
//   sound          off by default; a soft scratch for the pencil and a tick on
//                  the menu and the cards. The switch sits beside the webartrose
//                  button and is remembered in this browser.
//
// Everything stops with prefers-reduced-motion; the sound stays a choice.
(function () {
  'use strict';

  var root = document.documentElement;
  var wrapper = document.getElementById('wrapper');
  if (!wrapper) return;
  var reduced = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var finePointer = window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches;

  // ------------------------------------------------------------------ sound

  var soundOn = false;
  try { soundOn = localStorage.getItem('waxine-sound') === 'on'; } catch (e) {}
  var audio = null, gain = null;

  function ensureAudio() {
    if (audio) return;
    var A = window.AudioContext || window.webkitAudioContext;
    if (!A) return;
    audio = new A();
    var len = audio.sampleRate * 2, buf = audio.createBuffer(1, len, audio.sampleRate), d = buf.getChannelData(0);
    for (var i = 0; i < len; i++) d[i] = Math.random() * 2 - 1;
    var src = audio.createBufferSource(); src.buffer = buf; src.loop = true;
    var bp = audio.createBiquadFilter(); bp.type = 'bandpass'; bp.frequency.value = 2000; bp.Q.value = 0.7;   // lower and wider: a soft rub, not a hiss
    gain = audio.createGain(); gain.gain.value = 0;
    src.connect(bp).connect(gain).connect(audio.destination); src.start();
  }
  function scratch(v) {
    if (!soundOn || !gain) return;
    var t = audio.currentTime, g = Math.min(0.0125, v * 0.0005);
    gain.gain.cancelScheduledValues(t);
    gain.gain.setTargetAtTime(g, t, 0.01);
    gain.gain.setTargetAtTime(0, t + 0.06, 0.05);
  }
  function tick(force) {
    if ((!soundOn && !force) || !audio) return;
    var t = audio.currentTime, o = audio.createOscillator(), g = audio.createGain();
    o.type = 'sine'; o.frequency.value = 1100;   // a round, low tick
    g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(0.015, t + 0.004); g.gain.exponentialRampToValueAtTime(0.0001, t + 0.05);
    o.connect(g).connect(audio.destination); o.start(t); o.stop(t + 0.06);
  }

  // The switch, beside the webartrose button (wear.js adds that one first).
  function addSoundSwitch() {
    var control = document.querySelector('.wear-control');
    var host = control || document.body;
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'alive-sound';
    b.innerHTML =
      '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">' +
        '<path d="M4 9.5h3.5L12 6v12l-4.5-3.5H4z"/>' +
        '<path class="alive-sound-wave" d="M15.5 9a4.2 4.2 0 0 1 0 6"/><path class="alive-sound-wave" d="M18 6.5a7.6 7.6 0 0 1 0 11"/>' +
        '<path class="alive-sound-off" d="M15.5 9.5l5 5M20.5 9.5l-5 5"/>' +
      '</svg>';
    function label() {
      b.setAttribute('aria-pressed', soundOn ? 'true' : 'false');
      b.setAttribute('aria-label', soundOn ? 'Sound on' : 'Sound off');
      b.title = soundOn ? 'Sound on' : 'Sound off';
    }
    label();
    b.addEventListener('click', function () {
      soundOn = !soundOn;
      try { localStorage.setItem('waxine-sound', soundOn ? 'on' : 'off'); } catch (e) {}
      if (soundOn) { ensureAudio(); if (audio && audio.state === 'suspended') audio.resume(); tick(true); }
      label();
    });
    if (control) control.insertBefore(b, control.firstChild); else { b.classList.add('alive-sound--alone'); host.appendChild(b); }
  }
  addSoundSwitch();
  // A browser only plays sound after a click or key press on the page.
  if (soundOn) {
    var wake = function () { ensureAudio(); if (audio && audio.state === 'suspended') audio.resume(); };
    document.addEventListener('pointerdown', wake, { once: true });
    document.addEventListener('keydown', wake, { once: true });
  }

  // ----------------------------------------------------------- pencil trail

  if (!reduced && finePointer) {
    var canvas = document.createElement('canvas');
    canvas.className = 'alive-trail';
    canvas.setAttribute('aria-hidden', 'true');
    wrapper.insertBefore(canvas, wrapper.firstChild);
    var ctx = canvas.getContext('2d');
    var pts = [], last = null, running = false;
    var LIFE = 1300;                       // ms before a line is gone

    var size = function () {
      var d = window.devicePixelRatio || 1;
      canvas.width = innerWidth * d; canvas.height = innerHeight * d;
      ctx.setTransform(d, 0, 0, d, 0, 0);
    };
    size();
    window.addEventListener('resize', size);

    var draw = function () {
      var now = performance.now();
      ctx.clearRect(0, 0, innerWidth, innerHeight);
      pts = pts.filter(function (p) { return now - p.t < LIFE; });
      var sx = scrollX, sy = scrollY;
      ctx.lineCap = 'round';
      for (var i = 1; i < pts.length; i++) {
        var a = pts[i - 1], b = pts[i];
        if (b.t - a.t > 120) continue;     // a pause starts a new line
        var age = (now - b.t) / LIFE, f = (1 - age) * (1 - age);
        ctx.strokeStyle = 'rgba(52,54,58,' + (0.28 * f).toFixed(3) + ')';
        ctx.lineWidth = Math.max(0.4, 1.4 - b.v * 0.012) * (1 - age * 0.5);
        ctx.beginPath();
        ctx.moveTo(a.x - sx, a.y - sy);
        ctx.lineTo(b.x - sx + (Math.random() - 0.5) * 0.6, b.y - sy + (Math.random() - 0.5) * 0.6);
        ctx.stroke();
      }
      if (pts.length) requestAnimationFrame(draw); else running = false;
    };

    document.addEventListener('pointermove', function (e) {
      if (e.pointerType !== 'mouse' && e.pointerType !== 'pen') return;
      if (!root.classList.contains('wear-on')) { pts = []; last = null; return; }
      var x = e.pageX, y = e.pageY;
      var v = last ? Math.hypot(x - last.x, y - last.y) : 0;
      pts.push({ x: x, y: y, t: performance.now(), v: v });
      last = { x: x, y: y };
      scratch(v);
      if (!running) { running = true; requestAnimationFrame(draw); }
    }, { passive: true });
    document.addEventListener('pointerleave', function () { last = null; });
  }

  // ------------------------------------------------------------------ menu

  document.querySelectorAll('#menu .nav-item > a, .nav-brand > a').forEach(function (a) {
    a.addEventListener('mouseenter', function (e) {
      if (!reduced) {
        var r = a.getBoundingClientRect();
        var dx = Math.max(-1, Math.min(1, (e.clientX - (r.left + r.width / 2)) / (r.width / 2)));
        var dy = Math.max(-1, Math.min(1, (e.clientY - (r.top + r.height / 2)) / (r.height / 2)));
        a.style.transform = 'rotate(' + (-dx * 1.5).toFixed(2) + 'deg) translateY(' + (dy > 0 ? -1 : 0.5) + 'px)';
      }
      tick();
    });
    a.addEventListener('mouseleave', function () { a.style.transform = ''; });
  });

  // ----------------------------------------------------------------- cards

  // Thoughts cards and the work spreads' colour panels.
  document.querySelectorAll('a.link-figure .article-figure').forEach(function (card) {
    var link = card.closest('a');
    var sheen = document.createElement('span');
    sheen.className = 'alive-sheen';
    sheen.setAttribute('aria-hidden', 'true');
    card.appendChild(sheen);
    link.addEventListener('mouseenter', tick);
    if (reduced || !finePointer) return;
    card.classList.add('alive-card');
    link.addEventListener('mousemove', function (e) {
      var r = card.getBoundingClientRect();
      var px = (e.clientX - r.left) / r.width - 0.5, py = (e.clientY - r.top) / r.height - 0.5;
      px = Math.max(-0.5, Math.min(0.5, px)); py = Math.max(-0.5, Math.min(0.5, py));
      card.style.transform = 'perspective(900px) rotateX(' + (-py * 6).toFixed(2) + 'deg) rotateY(' + (px * 8).toFixed(2) + 'deg) translateY(-4px)';
      sheen.style.opacity = '1';
      sheen.style.background = 'radial-gradient(circle at ' + ((px + 0.5) * 100).toFixed(0) + '% ' + ((py + 0.5) * 100).toFixed(0) + '%, rgba(255,255,255,.1), transparent 65%)';
    });
    link.addEventListener('mouseleave', function () { card.style.transform = ''; sheen.style.opacity = '0'; });
  });

  // ------------------------------------------------------------------- fog

  if (!reduced && 'IntersectionObserver' in window) {
    var foggy = document.querySelectorAll('.content .work-spreads > li, li.listing-result, .content figure:not(.article-figure), .content .talk, .content .publication');
    var vh = innerHeight;
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        var k = Math.min(1, e.intersectionRatio * 2.6), s = e.target.style;
        s.filter = k >= 1 ? '' : 'blur(' + ((1 - k) * 6).toFixed(1) + 'px)';
        s.opacity = k >= 1 ? '' : (0.4 + k * 0.6).toFixed(2);
        s.transform = k >= 1 ? '' : 'translateY(' + ((1 - k) * 24).toFixed(0) + 'px)';
      });
    }, { threshold: [0, 0.1, 0.2, 0.3, 0.4, 0.5] });
    foggy.forEach(function (el) {
      // What is already in view when the page opens is simply there.
      if (el.getBoundingClientRect().top < vh) return;
      el.classList.add('alive-fog');
      io.observe(el);
    });
  }
})();
