/**
 * RiC Explorer: a living graph (heratio#1820).
 *
 * Light runs along each relation from its subject to its object, busy entities
 * glow, and pointing at one lights its own relations. Drawn on a canvas over
 * the 2D graph, so shapes, labels and menus stay as they are. Dashed context
 * links are hints, not relations: no light runs on them.
 *
 * Starts still when the device asks for reduced motion, and can be paused.
 *
 * Adapted from RelaRiC, public/js/graph-alive.js.
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
window.RicGraphAlive = (function() {
    'use strict';

    var LARGE = 60; // above this, busy entities are drawn larger and lit in turn

    function calm() {
        return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    // "#rrggbb" towards white, so a dark colour still shows as a glow.
    function glowRgb(hex) {
        var n = parseInt(String(hex || '').replace('#', ''), 16);
        if (isNaN(n)) n = 0x7dd3fc;
        return [n >> 16 & 255, n >> 8 & 255, n & 255].map(function(v) {
            return Math.round(v + (255 - v) * 0.55);
        }).join(',');
    }

    /** Over a Cytoscape graph. Ends by itself when the graph is destroyed. */
    function on2D(cy, startPaused) {
        var box = cy.container();
        var canvas = document.createElement('canvas');
        var g = canvas.getContext('2d');
        var paused = !!startPaused, held = false, lit = null, frame = 0, later = 0;
        var most = 1, large = false, edges = [], hubs = [], turn = 0;

        canvas.setAttribute('aria-hidden', 'true');
        canvas.style.cssText = 'position:absolute;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:3';
        box.appendChild(canvas);

        function size() {
            var r = window.devicePixelRatio || 1;
            canvas.width = box.clientWidth * r;
            canvas.height = box.clientHeight * r;
        }

        function read() {
            if (cy.destroyed()) return;
            var nodes = cy.nodes();
            most = 1;
            nodes.forEach(function(n) { most = Math.max(most, n.degree()); });
            large = nodes.length > LARGE;
            nodes.forEach(function(n) { n.scratch('_glow', glowRgb(n.data('color'))); });
            if (large) {
                cy.batch(function() {
                    nodes.forEach(function(n) {
                        var s = 14 + 36 * Math.sqrt(n.degree() / most);
                        n.style({ width: s, height: s });
                    });
                });
            }
            edges = cy.edges().map(function(e, i) {
                return { e: e, a: e.source(), b: e.target(), offset: (i * 0.618) % 1, still: !!e.data('context') };
            });
            hubs = large ? nodes.toArray().sort(function(a, b) { return b.degree() - a.degree(); }).slice(0, 7) : [];
            draw();
        }

        function light(node) {
            lit = node;
            var near = node ? node.closedNeighborhood() : null;
            cy.batch(function() {
                cy.elements().forEach(function(el) { el.style('opacity', !near || near.contains(el) ? 1 : 0.2); });
            });
            if (paused) draw();
        }

        function draw() {
            if (cy.destroyed()) return;
            var now = performance.now();
            var r = window.devicePixelRatio || 1;
            var zoom = Math.min(Math.max(cy.zoom(), 0.55), 1.6);
            var near = lit ? lit.closedNeighborhood() : null;
            g.setTransform(r, 0, 0, r, 0, 0);
            g.clearRect(0, 0, box.clientWidth, box.clientHeight);
            g.globalCompositeOperation = 'lighter';

            cy.nodes().forEach(function(n) {
                var d = n.degree() / most;
                if ((large && d < 0.12 && !(lit && n.same(lit))) || (near && !near.contains(n))) return;
                var p = n.renderedPosition(), w = n.renderedWidth();
                var breathe = paused ? 1 : 1 + 0.12 * Math.sin(now / 900 + d * 9);
                var rad = w * (lit && n.same(lit) ? 2.1 : 0.8 + 0.7 * d) * breathe;
                var s = g.createRadialGradient(p.x, p.y, w * 0.35, p.x, p.y, Math.max(rad, w * 0.36));
                s.addColorStop(0, 'rgba(' + n.scratch('_glow') + ',.38)');
                s.addColorStop(1, 'rgba(' + n.scratch('_glow') + ',0)');
                g.fillStyle = s;
                g.beginPath(); g.arc(p.x, p.y, Math.max(rad, w * 0.36), 0, 7); g.fill();
            });

            edges.forEach(function(o) {
                var on = near && near.contains(o.e);
                if (o.still || o.e.removed() || (near && !on)) return;
                var a = o.a.renderedPosition(), b = o.b.renderedPosition();
                var len = Math.hypot(b.x - a.x, b.y - a.y) || 1;
                var dx = (b.x - a.x) / len, dy = (b.y - a.y) / len;
                var t = ((paused ? 0 : now / Math.max(1800, len * 14)) + o.offset) % 1;
                var x = a.x + (b.x - a.x) * t, y = a.y + (b.y - a.y) * t;
                var k = Math.sin(Math.PI * t), w = 4 * zoom * (on ? 1.35 : 1), tail = Math.min(26 * zoom, len * 0.3);
                var rgb = on ? '225,179,79' : '125,232,205';
                var l = g.createLinearGradient(x - dx * tail, y - dy * tail, x, y);
                l.addColorStop(0, 'rgba(' + rgb + ',0)');
                l.addColorStop(1, 'rgba(' + rgb + ',' + (0.85 * k) + ')');
                g.strokeStyle = l; g.lineWidth = w * 0.55;
                g.beginPath(); g.moveTo(x - dx * tail, y - dy * tail); g.lineTo(x, y); g.stroke();
                g.fillStyle = (on ? 'rgba(255,232,178,' : 'rgba(214,255,244,') + k + ')';
                g.beginPath(); g.arc(x, y, w * 0.5, 0, 7); g.fill();
            });
        }

        function loop() {
            frame = 0;
            if (paused || cy.destroyed()) return;
            draw();
            frame = requestAnimationFrame(loop);
        }

        // A large graph lights its busiest entities in turn, until someone takes over.
        var tour = setInterval(function() {
            if (cy.destroyed()) { clearInterval(tour); return; }
            if (paused || held || !hubs.length) return;
            turn++;
            light(turn % 2 ? hubs[((turn - 1) / 2) % hubs.length] : null);
        }, 3200);

        cy.on('mouseover', 'node', function(ev) { held = true; light(ev.target); });
        cy.on('mouseout', 'node', function() { held = false; light(null); });
        cy.on('tapstart', function() { clearInterval(tour); if (!held) light(null); });
        cy.on('add remove', function() { clearTimeout(later); later = setTimeout(read, 0); });
        cy.on('resize', function() { size(); if (paused) draw(); });
        cy.on('pan zoom position', function() { if (paused) draw(); });
        cy.on('destroy', function() { clearInterval(tour); cancelAnimationFrame(frame); canvas.remove(); });

        size();
        read();
        if (!paused) loop();

        return {
            pause: function(p) {
                paused = !!p;
                if (paused) { if (!held) lit = null; light(lit); } else if (!frame) loop();
            }
        };
    }

    /** Over a 3D force graph: its own particles, and its own slow turn. */
    function on3D(graph, startPaused) {
        var held = false;
        var controls = graph.controls();
        controls.addEventListener('start', function() { held = true; });
        function pause(p) {
            graph.linkDirectionalParticles(function(l) { return p || l.context ? 0 : 2; });
            controls.autoRotate = !p && !held;
        }
        graph.linkDirectionalParticleWidth(1.2)
            .linkDirectionalParticleSpeed(0.0045)
            .linkDirectionalParticleColor(function() { return '#d6fff4'; });
        pause(!!startPaused);
        return { pause: pause };
    }

    return { on2D: on2D, on3D: on3D, calm: calm };
})();
