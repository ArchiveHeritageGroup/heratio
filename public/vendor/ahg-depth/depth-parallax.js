/*
 * Heratio depth pop-out viewer (heratio#1857).
 *
 * Draws a 2.5D parallax from a photograph and its depth map with WebGL: each
 * pixel is shifted by how near it is (light = near), following the mouse,
 * touch, the phone's tilt (after the permission prompt iOS needs) or the
 * arrow keys, with a gentle idle motion. prefers-reduced-motion keeps the
 * picture still until the visitor chooses "Allow motion". Without WebGL, or
 * when an image fails to load, the original image stays in place.
 *
 * No library: plain WebGL 1. Copyright (C) 2026 Johan Pieterse,
 * Plain Sailing Information Systems. AGPL-3.0-or-later.
 */
(function () {
  'use strict';

  var VERT = 'attribute vec2 p;varying vec2 v;void main(){v=vec2(p.x*0.5+0.5,0.5-p.y*0.5);gl_Position=vec4(p,0.0,1.0);}';
  // Steep-parallax lookup: walk a few steps toward the offset so near pixels
  // cover far ones instead of smearing; the scale hides the edges.
  var FRAG = [
    'precision mediump float;',
    'uniform sampler2D img;uniform sampler2D dep;uniform vec2 off;uniform float scale;varying vec2 v;',
    'void main(){',
    '  vec2 uv=(v-0.5)*scale+0.5;',
    '  vec2 best=uv;',
    '  for(int i=0;i<12;i++){',
    '    float t=float(i)/11.0;',
    '    vec2 s=uv+off*(t-0.5);',
    '    float d=texture2D(dep,clamp(s,0.0,1.0)).r;',
    '    if(d>=t){best=s;}',
    '  }',
    '  gl_FragColor=texture2D(img,clamp(best,0.0,1.0));',
    '}'
  ].join('\n');

  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');

  function loadImage(src) {
    return new Promise(function (resolve, reject) {
      var im = new Image();
      im.decoding = 'async';
      im.onload = function () { resolve(im); };
      im.onerror = reject;
      im.src = src;
    });
  }

  function compile(gl, type, src) {
    var s = gl.createShader(type);
    gl.shaderSource(s, src);
    gl.compileShader(s);
    if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) { throw new Error(gl.getShaderInfoLog(s)); }
    return s;
  }

  function texture(gl, unit, im) {
    var t = gl.createTexture();
    gl.activeTexture(gl.TEXTURE0 + unit);
    gl.bindTexture(gl.TEXTURE_2D, t);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, im);
    return t;
  }

  function setup(fig) {
    if (fig.dataset.depthReady) { return; }
    fig.dataset.depthReady = '1';
    var stage = fig.querySelector('.ahg-depth-stage');
    var fallback = fig.querySelector('.ahg-depth-fallback');
    var status = fig.querySelector('.ahg-depth-status');
    var controls = fig.querySelector('.ahg-depth-controls');
    var motionBtn = fig.querySelector('[data-depth-action="motion"]');
    var tiltBtn = fig.querySelector('[data-depth-action="tilt"]');
    var resetBtn = fig.querySelector('[data-depth-action="reset"]');
    var strength = Math.max(5, Math.min(100, parseInt(fig.dataset.strength || '40', 10))) / 1000;

    function say(key) { if (status) { status.textContent = status.dataset[key] || ''; } }

    var canvas = document.createElement('canvas');
    var gl = canvas.getContext('webgl', { premultipliedAlpha: false }) || canvas.getContext('experimental-webgl');
    if (!gl) { say('msgNowebgl'); return; }

    Promise.all([loadImage(fig.dataset.image), loadImage(fig.dataset.depth)]).then(function (ims) {
      var prog = gl.createProgram();
      gl.attachShader(prog, compile(gl, gl.VERTEX_SHADER, VERT));
      gl.attachShader(prog, compile(gl, gl.FRAGMENT_SHADER, FRAG));
      gl.linkProgram(prog);
      if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) { throw new Error('link'); }
      gl.useProgram(prog);
      var buf = gl.createBuffer();
      gl.bindBuffer(gl.ARRAY_BUFFER, buf);
      gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
      var loc = gl.getAttribLocation(prog, 'p');
      gl.enableVertexAttribArray(loc);
      gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
      texture(gl, 0, ims[0]);
      texture(gl, 1, ims[1]);
      gl.uniform1i(gl.getUniformLocation(prog, 'img'), 0);
      gl.uniform1i(gl.getUniformLocation(prog, 'dep'), 1);
      var uOff = gl.getUniformLocation(prog, 'off');
      gl.uniform1f(gl.getUniformLocation(prog, 'scale'), 1.0 - strength * 2.2);

      var aspect = ims[0].naturalHeight / ims[0].naturalWidth;
      canvas.className = 'd-block w-100';
      canvas.tabIndex = 0;
      canvas.setAttribute('role', 'img');
      canvas.setAttribute('aria-label', status ? status.dataset.label : '');
      fallback.hidden = true;
      stage.appendChild(canvas);
      if (controls) { controls.hidden = false; }

      var target = { x: 0, y: 0 }, cur = { x: 0, y: 0 };
      var lastInput = 0, raf = 0, moving = !(reduced && reduced.matches);
      var start = performance.now();

      function size() {
        var w = Math.max(1, Math.round(stage.clientWidth * (window.devicePixelRatio || 1)));
        canvas.width = w;
        canvas.height = Math.round(w * aspect);
        canvas.style.height = Math.round(stage.clientWidth * aspect) + 'px';
        gl.viewport(0, 0, canvas.width, canvas.height);
      }

      function draw() {
        gl.uniform2f(uOff, cur.x * strength, cur.y * strength);
        gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
      }

      function frame(now) {
        raf = 0;
        if (moving && now - lastInput > 2500) {
          var t = (now - start) / 1000;
          target.x = Math.sin(t * 0.6) * 0.35;
          target.y = Math.sin(t * 0.43) * 0.2;
        }
        cur.x += (target.x - cur.x) * 0.08;
        cur.y += (target.y - cur.y) * 0.08;
        draw();
        if (moving || Math.abs(target.x - cur.x) + Math.abs(target.y - cur.y) > 0.002) { raf = requestAnimationFrame(frame); }
      }

      function kick() { if (!raf) { raf = requestAnimationFrame(frame); } }

      function aim(x, y) {
        target.x = Math.max(-1, Math.min(1, x));
        target.y = Math.max(-1, Math.min(1, y));
        lastInput = performance.now();
        kick();
      }

      function setMoving(on) {
        moving = on;
        if (motionBtn) {
          motionBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
          var label = motionBtn.querySelector('span');
          if (label) { label.textContent = on ? status.dataset.msgStop : status.dataset.msgAllow; }
        }
        if (!on) { target.x = 0; target.y = 0; }
        say(on ? 'msgKeys' : 'msgReduced');
        kick();
      }

      canvas.addEventListener('pointermove', function (e) {
        if (!moving) { return; }
        var r = canvas.getBoundingClientRect();
        aim(((e.clientX - r.left) / r.width) * 2 - 1, ((e.clientY - r.top) / r.height) * 2 - 1);
      });
      canvas.addEventListener('pointerleave', function () { if (moving) { aim(0, 0); lastInput = 0; } });
      canvas.addEventListener('keydown', function (e) {
        var step = 0.2, k = e.key;
        if (k === 'ArrowLeft') { aim(target.x - step, target.y); }
        else if (k === 'ArrowRight') { aim(target.x + step, target.y); }
        else if (k === 'ArrowUp') { aim(target.x, target.y - step); }
        else if (k === 'ArrowDown') { aim(target.x, target.y + step); }
        else if (k === 'Home' || k === '0') { aim(0, 0); }
        else { return; }
        e.preventDefault();
      });

      function onTilt(e) {
        if (!moving || e.gamma === null) { return; }
        aim((e.gamma || 0) / 25, ((e.beta || 0) - 40) / 25);
      }
      if (tiltBtn && 'DeviceOrientationEvent' in window && ('ontouchstart' in window || navigator.maxTouchPoints > 0)) {
        tiltBtn.hidden = false;
        tiltBtn.addEventListener('click', function () {
          var D = window.DeviceOrientationEvent;
          var ask = typeof D.requestPermission === 'function' ? D.requestPermission() : Promise.resolve('granted');
          ask.then(function (state) {
            if (state === 'granted') {
              window.addEventListener('deviceorientation', onTilt);
              tiltBtn.setAttribute('aria-pressed', 'true');
              if (!moving) { setMoving(true); }
            } else { say('msgTiltdenied'); }
          }).catch(function () { say('msgTiltdenied'); });
        });
      }
      if (motionBtn) { motionBtn.addEventListener('click', function () { setMoving(!moving); }); }
      if (resetBtn) { resetBtn.addEventListener('click', function () { aim(0, 0); }); }
      if (reduced && reduced.addEventListener) {
        reduced.addEventListener('change', function () { setMoving(!reduced.matches); });
      }
      window.addEventListener('resize', function () { size(); draw(); });

      size();
      setMoving(moving);
      draw();
    }).catch(function () {
      if (canvas.parentNode) { canvas.parentNode.removeChild(canvas); }
      fallback.hidden = false;
      say('msgNowebgl');
    });
  }

  function visible(el) { return !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length); }

  function init() {
    document.querySelectorAll('.ahg-depth-view').forEach(function (fig) { if (visible(fig)) { setup(fig); } });
    document.querySelectorAll('.ahg-depth-panel').forEach(function (panel) {
      if (panel.dataset.depthBound) { return; }
      panel.dataset.depthBound = '1';
      var body = panel.querySelector('.ahg-depth-body');
      var btns = panel.querySelectorAll('[data-depth-mode]');
      btns.forEach(function (b) {
        b.addEventListener('click', function () {
          var depth = b.dataset.depthMode === 'depth';
          btns.forEach(function (o) { o.setAttribute('aria-pressed', o === b ? 'true' : 'false'); });
          if (body) {
            body.hidden = !depth;
            if (depth) { var fig = body.querySelector('.ahg-depth-view'); if (fig) { setup(fig); } }
          }
        });
      });
    });
  }

  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
