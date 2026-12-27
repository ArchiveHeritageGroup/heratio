/*
 * heratio-3d-presentation.js - heratio#1856 (with the #1858/#1860 entry buttons).
 *
 * Enhances a <model-viewer> already on the page, without changing how it is
 * built:
 *   - floating mode: transparent stage, slow bob, slow turn, a contact shadow
 *     that stays on the floor and softens as the object rises;
 *   - scroll-in: the object grows and comes forward as it scrolls into view,
 *     then settles (IntersectionObserver, so it also works inside an iframe embed);
 *   - a Pause motion button (keyboard operable, aria-pressed);
 *   - View in your room on desktop: a QR code that opens the same model on a phone
 *     straight into AR, shown only where AR is on and the browser cannot do AR itself;
 *   - View in headset: revealed only when the browser reports WebXR support.
 * prefers-reduced-motion: no bob, no turn, no scroll-in movement.
 *
 * Markup: an element with [data-ahg-3d-presentation] carrying data-config JSON.
 * data-stage="record" finds the record page's viewer; otherwise data-stage is
 * the id of the stage element that directly contains the <model-viewer>.
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
(function () {
  'use strict';

  var reduceQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
  function reducedMotion() { return !!(reduceQuery && reduceQuery.matches); }

  function findStage(panel) {
    var which = panel.getAttribute('data-stage') || 'record';
    if (which !== 'record') {
      return document.getElementById(which);
    }
    var mv = document.querySelector('.digitalObject3D model-viewer');
    return mv ? mv.parentElement : null;
  }

  function placePanel(panel, stage) {
    if (panel.getAttribute('data-stage') !== 'record') { return; }
    var anchor = stage || document.getElementById('ahg-splat-embed') || document.querySelector('[id^="splat-"][id*="viewer"]');
    if (anchor && anchor.parentNode) {
      anchor.parentNode.insertBefore(panel, anchor.nextSibling);
    }
  }

  function applyFloat(stage, mv, cfg) {
    stage.classList.add('ahg-3d-float');
    stage.style.setProperty('--ahg3d-period', Math.max(2, cfg.period || 6) + 's');
    stage.style.setProperty('--ahg3d-height', Math.max(0, cfg.height || 0) + 'px');
    stage.style.setProperty('--ahg3d-shadow', String(cfg.shadowStrength != null ? cfg.shadowStrength : 0.45));
    mv.setAttribute('shadow-intensity', '0');
    if (cfg.shadow) {
      var shadow = document.createElement('div');
      shadow.className = 'ahg-3d-floor-shadow';
      shadow.setAttribute('aria-hidden', 'true');
      stage.appendChild(shadow);
    }
    setTurning(mv, cfg, !reducedMotion());
  }

  function setTurning(mv, cfg, on) {
    if (on && (cfg.rotation || 0) > 0) {
      mv.setAttribute('auto-rotate', '');
      mv.setAttribute('rotation-per-second', cfg.rotation + 'deg');
      mv.setAttribute('auto-rotate-delay', '0');
    } else {
      mv.removeAttribute('auto-rotate');
    }
  }

  function applyScrollIn(stage, mv, cfg) {
    stage.classList.add('ahg-3d-scroll-in');
    if (reducedMotion() || !('IntersectionObserver' in window)) { return; }
    var start = Math.min(1, Math.max(0.2, cfg.startScale || 0.6));
    var rise = cfg.scroll === 'rise_forward';
    var settled = false;
    function draw(p) {
      var e = 1 - Math.pow(1 - p, 3);
      var scale = start + (1 - start) * e;
      var z = (e - 1) * 260;
      var y = (1 - e) * (rise ? 140 : 30);
      mv.style.transform = 'translateY(' + y.toFixed(1) + 'px) translateZ(' + z.toFixed(1) + 'px) scale(' + scale.toFixed(3) + ')';
      mv.style.opacity = (0.25 + 0.75 * e).toFixed(3);
    }
    draw(0);
    var thresholds = [];
    for (var i = 0; i <= 20; i++) { thresholds.push(i / 20); }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (settled) { return; }
        var p = Math.min(1, en.intersectionRatio / 0.9);
        draw(p);
        if (p >= 1) { settled = true; io.disconnect(); mv.style.transform = 'none'; mv.style.opacity = '1'; }
      });
    }, { threshold: thresholds });
    io.observe(stage);
    if (reduceQuery && reduceQuery.addEventListener) {
      reduceQuery.addEventListener('change', function () {
        if (reducedMotion()) { settled = true; io.disconnect(); mv.style.transform = 'none'; mv.style.opacity = '1'; }
      });
    }
  }

  function wirePause(panel, stage, mv, cfg) {
    var btn = panel.querySelector('[data-ahg-3d-pause]');
    if (!btn) { return; }
    if (reducedMotion() || cfg.mode !== 'float') { btn.hidden = true; return; }
    btn.hidden = false;
    btn.addEventListener('click', function () {
      var paused = !stage.classList.contains('ahg-3d-paused');
      stage.classList.toggle('ahg-3d-paused', paused);
      setTurning(mv, cfg, !paused);
      btn.setAttribute('aria-pressed', paused ? 'true' : 'false');
      var label = btn.querySelector('[data-label]');
      if (label) { label.textContent = paused ? btn.getAttribute('data-play') : btn.getAttribute('data-pause'); }
    });
    if (reduceQuery && reduceQuery.addEventListener) {
      reduceQuery.addEventListener('change', function () {
        btn.hidden = reducedMotion();
        setTurning(mv, cfg, !reducedMotion() && !stage.classList.contains('ahg-3d-paused'));
      });
    }
  }

  function wireQr(panel, mv) {
    var btn = panel.querySelector('[data-ahg-3d-qr]');
    var dialog = panel.querySelector('dialog');
    if (!btn || !dialog) { return; }
    function decide() {
      // model-viewer knows whether this device can open AR itself (phone, tablet,
      // headset). Only when it cannot - a desktop - is a QR code useful.
      var coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
      var can = mv && typeof mv.canActivateAR === 'boolean' ? mv.canActivateAR : coarse;
      btn.hidden = !!can;
    }
    if (mv) { mv.addEventListener('load', decide); }
    decide();
    btn.addEventListener('click', function () {
      if (typeof dialog.showModal === 'function') { dialog.showModal(); } else { dialog.setAttribute('open', ''); }
    });
    var close = dialog.querySelector('[data-close]');
    if (close) {
      close.addEventListener('click', function () {
        if (typeof dialog.close === 'function') { dialog.close(); } else { dialog.removeAttribute('open'); }
        btn.focus();
      });
    }
  }

  function wireXr(panel) {
    var link = panel.querySelector('[data-ahg-3d-xr]');
    if (!link || !navigator.xr || typeof navigator.xr.isSessionSupported !== 'function') { return; }
    Promise.all([
      navigator.xr.isSessionSupported('immersive-vr').catch(function () { return false; }),
      navigator.xr.isSessionSupported('immersive-ar').catch(function () { return false; })
    ]).then(function (r) { if (r[0] || r[1]) { link.hidden = false; } });
  }

  function init(panel) {
    var cfg = {};
    try { cfg = JSON.parse(panel.getAttribute('data-config') || '{}'); } catch (e) { cfg = {}; }
    var stage = findStage(panel);
    var mv = stage ? stage.querySelector('model-viewer') : null;
    placePanel(panel, stage);
    panel.hidden = false;
    if (mv) {
      if (cfg.alt) { mv.setAttribute('alt', cfg.alt); }
      if (cfg.mode === 'float') { applyFloat(stage, mv, cfg); }
      if (cfg.mode === 'scroll_in') { applyScrollIn(stage, mv, cfg); }
      wirePause(panel, stage, mv, cfg);
    }
    wireQr(panel, mv);
    wireXr(panel);
  }

  function boot() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-ahg-3d-presentation]'), init);
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
