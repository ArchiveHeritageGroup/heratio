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

    function getShape(node) {
        return SHAPES[getEffectiveType(node)] || SHAPES.default;
    }

    // A small SVG of a node shape, for the legend.
    function shapeSvg(shape, color) {
        var p = {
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
        var seen = {};
        var out = [];
        ((graphData && graphData.nodes) || []).forEach(function(n) {
            var t = getEffectiveType(n);
            if (seen[t]) return;
            seen[t] = true;
            out.push({ type: t === 'default' ? 'Other' : t, color: getColor(n), shape: getShape(n) });
        });
        return out;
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

        var elements = [];

        graphData.nodes.forEach(function(node) {
            elements.push({
                data: {
                    id: node.id,
                    label: node.label ? node.label.substring(0, maxLabelLen) : 'Unknown',
                    type: node.type,
                    color: getColor(node),
                    shape: getShape(node),
                    central: node.central || false,
                    context: node.context || false,
                    atomId: node.atomId || null,
                    atomUrl: node.atomUrl || null,
                    node: node
                }
            });
        });

        (graphData.edges || []).forEach(function(edge, idx) {
            elements.push({
                data: {
                    id: 'e' + idx,
                    source: edge.source,
                    target: edge.target,
                    label: edge.context ? '' : (edge.label || ''),
                    context: edge.context || false
                }
            });
        });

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
                    minNodeSpacing: 18,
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
            cy.fit(undefined, 24);

            // A page that shows node details passes onNodeSelect; otherwise a
            // node with a page opens it in a new tab.
            cy.on('tap', 'node', function(evt) {
                var nodeData = evt.target.data();
                if (typeof options.onNodeSelect === 'function') {
                    options.onNodeSelect(nodeData.node);
                } else if (nodeUrl(nodeData.node)) {
                    window.open(nodeUrl(nodeData.node), '_blank');
                }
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
    function init3DGraph(container, graphData, options) {
        options = options || {};
        if (!graphData || !graphData.nodes || typeof ForceGraph3D === 'undefined') return null;

        var nodes = graphData.nodes.map(function(n) {
            return { id: n.id, name: n.label || 'Unknown', color: getColor(n), val: 1, node: n };
        });
        var links = (graphData.edges || []).map(function(e) {
            return { source: e.source, target: e.target, label: e.context ? '' : (e.label || ''), context: !!e.context };
        });

        try {
            var w = container.clientWidth || 400;
            var h = container.clientHeight || 350;

            return ForceGraph3D()(container)
                .graphData({ nodes: nodes, links: links })
                .nodeColor('color')
                .nodeVal('val')
                .nodeLabel('name')
                .nodeThreeObject(function(node) {
                    var sprite = new SpriteText(node.name.length > 15 ? node.name.substring(0,15) + '...' : node.name);
                    sprite.color = '#ffffff';
                    sprite.textHeight = 3;
                    sprite.backgroundColor = node.color;
                    sprite.padding = 0.5;
                    sprite.borderRadius = 1;
                    return sprite;
                })
                .nodeThreeObjectExtend(false)
                .onNodeClick(function(n) {
                    if (typeof options.onNodeSelect === 'function') options.onNodeSelect(n.node);
                })
                .linkLabel('label')
                // Context links faint and still; 3D lines cannot be dashed.
                .linkColor(function(l) { return l.context ? 'rgba(156,163,175,0.35)' : 'rgba(255,255,255,0.45)'; })
                .linkDirectionalParticles(function(l) { return l.context ? 0 : 1; })
                .backgroundColor('#1a1a2e')
                .width(w)
                .height(h);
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
        shapeSvg: shapeSvg,
        legendEntries: legendEntries,
        init2DGraph: init2DGraph,
        init3DGraph: init3DGraph
    };

})();
