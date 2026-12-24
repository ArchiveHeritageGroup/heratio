/**
 * RiC Explorer JavaScript
 * Graph visualization using Cytoscape.js
 * Ported from AtoM ahgRicExplorerPlugin
 */

(function() {
    'use strict';

    // Activity bucket — Production / Accumulation / Custody / Transfer / Publication /
    // Reproduction are pre-spec-v0.37 emissions. RiC-O 1.1 has no concrete subclasses;
    // v0.37+ servers emit rico:Activity + rico:hasActivityType. Both sets kept; the
    // dual-read in getEffectiveType() resolves a v0.37+ Activity node to its slug.
    var COLORS = {
        RecordSet: '#4ecdc4',
        Record: '#45b7d1',
        RecordPart: '#96ceb4',
        Person: '#dc3545',
        CorporateBody: '#ffc107',
        Family: '#e83e8c',
        Mechanism: '#e74c3c',
        Production: '#6f42c1',
        Accumulation: '#5f27cd',
        Custody: '#7d5fff',
        Transfer: '#7d5fff',
        Publication: '#7d5fff',
        Reproduction: '#7d5fff',
        Activity: '#6f42c1',
        Place: '#fd7e14',
        Thing: '#20c997',
        Concept: '#20c997',
        DocumentaryFormType: '#20c997',
        CarrierType: '#20c997',
        ContentType: '#20c997',
        RecordState: '#adb5bd',
        Language: '#0d6efd',
        Instantiation: '#17a2b8',
        Function: '#6c757d',
        default: '#6c757d'
    };

    // Strip IRI / CURIE prefixes so "rico:Person",
    // "https://www.ica.org/standards/RiC/ontology#Person" and "Person" all collapse to "Person".
    function localName(value) {
        if (!value) return '';
        return String(value).split('#').pop().split('/').pop().split(':').pop();
    }

    function capitalise(s) {
        return s ? s.charAt(0).toUpperCase() + s.slice(1) : s;
    }

    // Dual-read across the spec v0.37 boundary:
    //   pre-v0.37: node.type === "rico:Production" / "rico:Accumulation" / etc.
    //   v0.37+:   node.type === "rico:Activity" with activity-type carried in
    //             node.attributes.activityType (slug) or .hasActivityType (IRI).
    function getEffectiveType(node) {
        if (!node || !node.type) return 'default';
        var t = localName(node.type);
        if (t !== 'Activity') return t;
        var attrs = node.attributes || {};
        var candidate = attrs.activityType || attrs['rico:hasActivityType'] || attrs.hasActivityType;
        if (!candidate) return 'Activity';
        return capitalise(localName(candidate)) || 'Activity';
    }

    // Accepts either a node object (preferred — dispatches via getEffectiveType for v0.37+
    // Activity dual-read) or a bare type string (back-compat for callers with only a type).
    function getColor(typeOrNode) {
        if (typeOrNode && typeof typeOrNode === 'object' && 'type' in typeOrNode) {
            return COLORS[getEffectiveType(typeOrNode)] || COLORS.default;
        }
        if (!typeOrNode) return COLORS.default;
        return COLORS[localName(typeOrNode)] || COLORS.default;
    }

    // Shape per entity type, as OpenRiC draws them, so the graph reads
    // without colour too (heratio#1806).
    var SHAPES = {
        RecordSet: 'round-rectangle', Record: 'round-rectangle', RecordPart: 'round-rectangle',
        Instantiation: 'round-rectangle', FindingAid: 'round-rectangle',
        Person: 'hexagon', Family: 'hexagon',
        CorporateBody: 'ellipse',
        Place: 'pentagon',
        Date: 'diamond', DateRange: 'diamond',
        Activity: 'triangle', Production: 'triangle', Accumulation: 'triangle', Custody: 'triangle',
        Transfer: 'triangle', Publication: 'triangle', Reproduction: 'triangle',
        Rule: 'barrel', Mechanism: 'barrel', Function: 'barrel', Mandate: 'barrel',
        Concept: 'tag', Thing: 'tag', DocumentaryFormType: 'tag', CarrierType: 'tag', ContentType: 'tag',
        default: 'ellipse'
    };

    // The body that holds a record is a corporate body like any other in RiC-O;
    // the relation tells it apart, and the graph draws it as an octagon.
    function markHolders(graphData) {
        var holders = {};
        ((graphData && graphData.edges) || []).forEach(function(e) {
            if (localName(e.predicate) === 'hasOrHadHolder') holders[e.target] = true;
        });
        ((graphData && graphData.nodes) || []).forEach(function(n) { if (holders[n.id]) n.holder = true; });
    }

    function getShape(node) {
        if (node && node.holder && getEffectiveType(node) === 'CorporateBody') return 'octagon';
        return SHAPES[getEffectiveType(node)] || SHAPES.default;
    }

    // A small SVG of a node shape, for the legend.
    function shapeSvg(shape, color) {
        var p = {
            octagon: '<polygon points="5,1 11,1 15,5 15,11 11,15 5,15 1,11 1,5"/>',
            hexagon: '<polygon points="4,1 12,1 15,8 12,15 4,15 1,8"/>',
            pentagon: '<polygon points="8,1 15,6 12,15 4,15 1,6"/>',
            diamond: '<polygon points="8,1 15,8 8,15 1,8"/>',
            triangle: '<polygon points="8,1 15,15 1,15"/>',
            tag: '<polygon points="1,3 11,3 15,8 11,13 1,13"/>',
            barrel: '<rect x="1" y="2" width="14" height="12" rx="5" ry="3"/>',
            'round-rectangle': '<rect x="1" y="2" width="14" height="12" rx="3"/>',
            ellipse: '<circle cx="8" cy="8" r="7"/>'
        }[shape] || '<circle cx="8" cy="8" r="7"/>';
        return '<svg width="14" height="14" viewBox="0 0 16 16" aria-hidden="true" style="fill:' + color + ';vertical-align:-2px">' + p + '</svg>';
    }

    // The page for a node: the address the graph gives, else its slug.
    function nodeUrl(node) {
        if (!node) return null;
        if (node.atomUrl) return node.atomUrl;
        return node.slug ? '/' + encodeURIComponent(node.slug) : null;
    }

    // One legend entry per entity type in this graph, in the colour the graph
    // draws it, so every node on screen has a key.
    function legendEntries(graphData) {
        markHolders(graphData);
        var seen = {};
        var out = [];
        ((graphData && graphData.nodes) || []).forEach(function(n) {
            var t = getEffectiveType(n);
            var holder = getShape(n) === 'octagon';
            if (seen[t + holder]) return;
            seen[t + holder] = true;
            out.push({ type: t === 'default' ? 'Other' : (holder ? t + ' (holder)' : t), color: getColor(n), shape: getShape(n) });
        });
        return out;
    }

    /** The legend: one entry per kind drawn, and the dashed line when there is one. */
    function legendHtml(graphData, contextLabel) {
        var esc = function(t) { return String(t).replace(/[&<>"']/g, function(c) { return '&#' + c.charCodeAt(0) + ';'; }); };
        var html = legendEntries(graphData).map(function(e) {
            return '<div class="ric-legend-item">' + shapeSvg(e.shape, e.color) + ' ' + esc(e.type) + '</div>';
        }).join('');
        if ((graphData.edges || []).some(function(e) { return e.context; })) {
            html += '<div class="ric-legend-item"><svg width="14" height="14" viewBox="0 0 16 16" aria-hidden="true" style="vertical-align:-2px"><line x1="1" y1="8" x2="15" y2="8" stroke="#9ca3af" stroke-width="2" stroke-dasharray="3,2"/></svg> ' + esc(contextLabel) + '</div>';
        }
        return html;
    }

    var edgeSeq = 0;

    // Cytoscape elements for graph nodes and edges.
    function toElements(nodes, edges, maxLabelLen) {
        maxLabelLen = maxLabelLen || 25;
        var out = [];
        nodes.forEach(function(node) {
            out.push({ group: 'nodes', data: {
                id: node.id,
                label: node.detail ? node.name + '\n' + node.detail : (node.label ? node.label.substring(0, maxLabelLen) : 'Unknown'),
                detail: !!node.detail,
                type: node.type,
                color: getColor(node),
                shape: getShape(node),
                icon: window.RicIcons ? window.RicIcons.uri(getEffectiveType(node), getShape(node), getColor(node)) : null,
                central: node.central || false,
                context: node.context || false,
                atomId: node.atomId || null,
                atomUrl: node.atomUrl || null,
                node: node
            } });
        });
        edges.forEach(function(edge) {
            out.push({ group: 'edges', data: {
                id: 'e' + (edgeSeq++),
                source: edge.source,
                target: edge.target,
                label: edge.context ? '' : (edge.label || ''),
                context: edge.context || false
            } });
        });
        return out;
    }

    // The database id a node stands for, for fetching its own graph.
    function entityId(node) {
        if (!node) return null;
        if (node.atomId) return String(node.atomId);
        var m = /\/(\d+)$/.exec(node.id || '');
        return m ? m[1] : null;
    }

    // Types whose own graph the server can build: records, agents, terms.
    var EXPANDABLE = /^(RecordSet|Record|RecordPart|Instantiation|Person|Family|CorporateBody|Place|Thing|Concept|DocumentaryFormType|CarrierType|ContentType)$/;
    function canExpand(node) {
        return !!entityId(node) && EXPANDABLE.test(getEffectiveType(node));
    }

    /**
     * Merge another graph into this one. Returns the nodes and edges that were
     * new; the merged graph keeps its own centre.
     */
    function mergeGraph(graphData, extra) {
        var have = {};
        graphData.nodes.forEach(function(n) { have[n.id] = true; });
        // One line per pair of nodes: a pair already joined (in either
        // direction, dashed or not) gets no second line.
        var edgeKey = function(e) { return [e.source, e.target].sort().join('|'); };
        var haveEdge = {};
        (graphData.edges || []).forEach(function(e) { haveEdge[edgeKey(e)] = true; });
        var nodes = [], edges = [];
        ((extra && extra.nodes) || []).forEach(function(n) {
            if (have[n.id]) return;
            have[n.id] = true;
            var copy = Object.assign({}, n);
            delete copy.central;
            nodes.push(copy);
        });
        ((extra && extra.edges) || []).forEach(function(e) {
            if (haveEdge[edgeKey(e)] || !have[e.source] || !have[e.target]) return;
            haveEdge[edgeKey(e)] = true;
            edges.push(e);
        });
        graphData.nodes = graphData.nodes.concat(nodes);
        graphData.edges = (graphData.edges || []).concat(edges);
        markHolders(graphData);
        return { nodes: nodes, edges: edges };
    }

    /**
     * Add expanded nodes to a live 2D graph: start them next to the node that
     * was expanded, then let the layout settle from the current positions.
     */
    function addTo2DGraph(cy, added, aroundId) {
        if (!cy || (!added.nodes.length && !added.edges.length)) return;
        var around = cy.getElementById(aroundId);
        var p = around.length ? around.position() : { x: 0, y: 0 };
        var els = toElements(added.nodes, added.edges);
        els.forEach(function(el, i) {
            if (el.group === 'nodes') {
                var a = (2 * Math.PI * i) / Math.max(1, added.nodes.length);
                el.position = { x: p.x + 60 * Math.cos(a), y: p.y + 60 * Math.sin(a) };
            }
        });
        cy.add(els);
        cy.layout({ name: 'cose', animate: false, randomize: false, fit: true, padding: 24,
            nodeRepulsion: function(){ return 5000; }, idealEdgeLength: 80 }).run();
    }

    /**
     * Initialize a 2D Cytoscape graph in the given container
     */
    function init2DGraph(container, graphData, options) {
        if (!graphData || !graphData.nodes || !window.cytoscape) return null;

        options = options || {};
        var nodeSize = options.nodeSize || 25;
        var fontSize = options.fontSize || '9px';
        var maxLabelLen = options.maxLabelLen || 25;

        markHolders(graphData);
        var elements = toElements(graphData.nodes, graphData.edges || [], maxLabelLen);

        try {
            var cy = cytoscape({
                container: container,
                elements: elements,
                style: [
                    {
                        selector: 'node',
                        style: {
                            'background-color': 'data(color)',
                            'shape': 'data(shape)',
                            'label': 'data(label)',
                            'color': '#fff',
                            'font-size': fontSize,
                            'text-valign': 'bottom',
                            'text-margin-y': '4px',
                            'width': nodeSize + 'px',
                            'height': nodeSize + 'px',
                            'text-wrap': 'ellipsis',
                            'text-max-width': '80px'
                        }
                    },
                    {
                        // Name on the first line, who and when below it.
                        selector: 'node[?detail]',
                        style: { 'text-wrap': 'wrap', 'text-max-width': '95px' }
                    },
                    {
                        selector: 'node[?icon]',
                        style: {
                            'background-image': 'data(icon)',
                            'background-width': '58%',
                            'background-height': '58%'
                        }
                    },
                    {
                        // A triangle is narrow at the top: smaller and lower.
                        selector: 'node[?icon][shape = "triangle"]',
                        style: {
                            'background-width': '42%',
                            'background-height': '42%',
                            'background-position-y': '82%'
                        }
                    },
                    {
                        selector: 'node[?central]',
                        style: {
                            'width': (nodeSize + 10) + 'px',
                            'height': (nodeSize + 10) + 'px',
                            'border-width': '3px',
                            'border-color': '#fff',
                            'font-weight': 'bold'
                        }
                    },
                    {
                        selector: 'edge',
                        style: {
                            'width': 1,
                            'line-color': '#555',
                            'target-arrow-color': '#555',
                            'target-arrow-shape': 'triangle',
                            'curve-style': 'bezier',
                            'label': 'data(label)',
                            'font-size': '9px',
                            'color': '#ddd',
                            'text-rotation': 'autorotate',
                            // Readable on the dark canvas (as OpenRiC does it).
                            'text-background-color': '#1a1a2e',
                            'text-background-opacity': 0.7,
                            'text-background-padding': '1px'
                        }
                    },
                    {
                        // Records sharing the record's context: dashed, no arrow.
                        selector: 'edge[?context]',
                        style: {
                            'line-style': 'dashed',
                            'line-color': '#9ca3af',
                            'line-opacity': 0.75,
                            'target-arrow-shape': 'none'
                        }
                    }
                ],
                // With a record at the centre: rings, the record in the middle,
                // what it links to around it, records sharing context outside.
                layout: graphData.nodes.some(function(n) { return n.central; }) ? {
                    name: 'concentric',
                    animate: false,
                    concentric: function(n) { return n.data('central') ? 3 : (n.data('context') ? 1 : 2); },
                    levelWidth: function() { return 1; },
                    // A small graph has small rings, where labels of two or
                    // three lines touch: space them more. A large graph's
                    // outer ring is already wide enough.
                    minNodeSpacing: graphData.nodes.length <= 20 ? 34 : 18,
                    padding: options.padding || 20
                } : {
                    name: 'cose',
                    animate: false,
                    nodeRepulsion: function(){ return options.nodeRepulsion || 5000; },
                    idealEdgeLength: options.idealEdgeLength || 80,
                    padding: options.padding || 20
                },
                userZoomingEnabled: true,
                userPanningEnabled: true,
                boxSelectionEnabled: false
            });

            // The container may only just have been shown: size, then fit.
            cy.resize();
            // Rings are round but the panel is wide: stretch them sideways to
            // fill it, which keeps the labels below the shapes apart.
            var centre = cy.nodes('[?central]');
            var stretch = cy.height() > 0 ? cy.width() / cy.height() : 1;
            if (centre.length && stretch > 1) {
                var c = centre.position();
                cy.nodes().positions(function(n) {
                    return { x: c.x + (n.position('x') - c.x) * stretch, y: n.position('y') };
                });
            }
            cy.fit(undefined, 24);

            // A page that shows node details passes onNodeSelect; otherwise a
            // node with a page opens it in a new tab.
            cy.on('tap', 'node', function(evt) {
                var nodeData = evt.target.data();
                if (typeof options.onNodeSelect === 'function') {
                    options.onNodeSelect(nodeData.node, evt.renderedPosition);
                } else if (nodeUrl(nodeData.node)) {
                    window.open(nodeUrl(nodeData.node), '_blank');
                }
            });
            cy.on('tap', function(evt) {
                if (evt.target === cy && typeof options.onBackgroundTap === 'function') options.onBackgroundTap();
            });

            return cy;
        } catch(e) {
            console.error('2D graph init error:', e);
            return null;
        }
    }

    /**
     * Initialize a 3D Force Graph in the given container
     */
    // A solid per 2D shape, so 3D reads the same way (heratio#1806).
    function shapeGeometry(shape, r) {
        switch (shape) {
            case 'round-rectangle': return new THREE.BoxGeometry(r * 1.5, r * 1.5, r * 1.5);
            case 'octagon':         return new THREE.CylinderGeometry(r, r, r * 1.2, 8);
            case 'hexagon':         return new THREE.CylinderGeometry(r, r, r * 1.2, 6);
            case 'pentagon':        return new THREE.CylinderGeometry(r, r, r * 1.2, 5);
            case 'diamond':         return new THREE.OctahedronGeometry(r * 1.1);
            case 'triangle':        return new THREE.ConeGeometry(r, r * 1.8, 3);
            case 'barrel':          return new THREE.CylinderGeometry(r * 0.8, r * 0.8, r * 1.6, 16);
            case 'tag':             return new THREE.DodecahedronGeometry(r);
            default:                return new THREE.SphereGeometry(r, 16, 12);
        }
    }

    // Above this many links the 3D relation names overlap into noise; hover still shows them.
    var LINK_LABEL_MAX = 120;

    function init3DGraph(container, graphData, options) {
        options = options || {};
        if (!graphData || !graphData.nodes || typeof ForceGraph3D === 'undefined') return null;

        markHolders(graphData);
        var nodes = graphData.nodes.map(function(n) {
            return { id: n.id, name: n.label || 'Unknown', color: getColor(n), shape: getShape(n),
                     central: !!n.central, val: n.central ? 3 : 1, node: n };
        });
        var links = (graphData.edges || []).map(function(e) {
            return { source: e.source, target: e.target, label: e.context ? '' : (e.label || ''), context: !!e.context };
        });

        try {
            var w = container.clientWidth || 400;
            var h = container.clientHeight || 350;
            var g = ForceGraph3D({ controlType: 'orbit' })(container)
                .graphData({ nodes: nodes, links: links })
                .nodeLabel(function(n) { return String(n.name || '').replace(/[&<>"']/g, function(c) { return '&#' + c.charCodeAt(0) + ';'; }); }) // the library writes labels as HTML
                .nodeThreeObject(function(node) {
                    var group = new THREE.Group();
                    var r = node.central ? 7 : 4;
                    var mesh = new THREE.Mesh(shapeGeometry(node.shape, r),
                        new THREE.MeshLambertMaterial({ color: node.color }));
                    group.add(mesh);
                    if (node.central) {
                        mesh.add(new THREE.LineSegments(new THREE.EdgesGeometry(mesh.geometry),
                            new THREE.LineBasicMaterial({ color: 0xffffff })));
                    }
                    var label = new SpriteText(node.name.length > 22 ? node.name.substring(0, 22) + '...' : node.name);
                    label.color = '#ffffff';
                    label.textHeight = node.central ? 3.4 : 2.6;
                    label.position.y = -(r + 4);
                    group.add(label);
                    return group;
                })
                .onNodeClick(function(n, ev) {
                    if (typeof options.onNodeSelect === 'function') {
                        options.onNodeSelect(n.node, ev ? { x: ev.offsetX, y: ev.offsetY } : null);
                    }
                })
                .onBackgroundClick(function() {
                    if (typeof options.onBackgroundTap === 'function') options.onBackgroundTap();
                })
                .linkLabel(function(l) { return String(l.label || '').replace(/[&<>"']/g, function(c) { return '&#' + c.charCodeAt(0) + ';'; }); })
                .linkColor(function(l) { return l.context ? '#9ca3af' : '#cbd5e1'; })
                .linkOpacity(0.6)
                .linkDirectionalArrowLength(function(l) { return l.context ? 0 : 3; })
                .linkDirectionalArrowRelPos(0.9)
                .linkDirectionalParticles(function(l) { return l.context ? 0 : 1; })
                // Context links dashed, as in 2D. Other links carry their
                // relation name at the midpoint (heratio#1806), on graphs small
                // enough for the names to stay readable.
                .linkThreeObjectExtend(function(l) { return !l.context; })
                .linkThreeObject(function(l) {
                    if (!l.context) {
                        if (!l.label || links.length > LINK_LABEL_MAX || typeof SpriteText === 'undefined') return null;
                        var text = new SpriteText(l.label.length > 24 ? l.label.substring(0, 24) + '...' : l.label);
                        text.color = '#cbd5e1';
                        text.textHeight = 2.4;
                        return text;
                    }
                    var line = new THREE.Line(new THREE.BufferGeometry(),
                        new THREE.LineDashedMaterial({ color: 0x9ca3af, dashSize: 3, gapSize: 2, transparent: true, opacity: 0.8 }));
                    return line;
                })
                .linkPositionUpdate(function(obj, pos, l) {
                    if (!l.context) {
                        // The label sits at the midpoint; the library still draws the line.
                        if (obj) obj.position.set((pos.start.x + pos.end.x) / 2, (pos.start.y + pos.end.y) / 2, (pos.start.z + pos.end.z) / 2);
                        return false;
                    }
                    obj.geometry.setFromPoints([
                        new THREE.Vector3(pos.start.x, pos.start.y, pos.start.z),
                        new THREE.Vector3(pos.end.x, pos.end.y, pos.end.z)
                    ]);
                    obj.computeLineDistances();
                    return true;
                })
                .backgroundColor('#1a1a2e')
                .width(w)
                .height(h)
                // Settle the layout before the first frame, so the camera fits the real shape.
                .warmupTicks(150)
                .cooldownTime(3000);

            // More room between nodes than the library default.
            g.d3Force('charge').strength(-70);
            g.d3Force('link').distance(function(l) { return l.context ? 40 : 30; });
            // The default lights wash the colours out; keep them matching the legend.
            (g.lights() || []).forEach(function(l) { l.intensity *= l.isAmbientLight ? 0.55 : 0.9; });

            // Seen head-on the depth disappears, so view it from an angle,
            // fitted, and turn it slowly until the user takes over.
            // (onEngineStop does not fire reliably here, hence the timer.)
            var controls = g.controls();
            controls.autoRotate = true;
            controls.autoRotateSpeed = 1.2;
            controls.addEventListener('start', function() { controls.autoRotate = false; });
            setTimeout(function() {
                var ns = g.graphData().nodes;
                if (!ns.length) return;
                var c = { x: 0, y: 0, z: 0 };
                ns.forEach(function(n) { c.x += n.x / ns.length; c.y += n.y / ns.length; c.z += n.z / ns.length; });
                // Fill the frame; outer nodes may come a little nearer the lens.
                var r = Math.max.apply(null, ns.map(function(n) { return Math.hypot(n.x - c.x, n.y - c.y, n.z - c.z); })) + 10;
                var d = 1.6 * r;
                var k = 1 / Math.hypot(0.55, 0.35, 0.75);
                g.cameraPosition({ x: c.x + d * 0.55 * k, y: c.y + d * 0.35 * k, z: c.z + d * 0.75 * k }, c, 800);
            }, 300);

            return g;
        } catch(e) {
            console.error('3D graph init error:', e);
            return null;
        }
    }

    // Export to global scope
    window.RicExplorer = {
        COLORS: COLORS,
        localName: localName,
        getEffectiveType: getEffectiveType,
        getColor: getColor,
        nodeUrl: nodeUrl,
        getShape: getShape,
        entityId: entityId,
        canExpand: canExpand,
        mergeGraph: mergeGraph,
        addTo2DGraph: addTo2DGraph,
        shapeSvg: shapeSvg,
        legendEntries: legendEntries,
        legendHtml: legendHtml,
        init2DGraph: init2DGraph,
        init3DGraph: init3DGraph
    };

})();
