<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { geoContains, geoMercator, geoPath } from 'd3-geo';
import { select } from 'd3-selection';
import { zoom as d3zoom, zoomIdentity } from 'd3-zoom';
import florida from '@/data/florida.geo.json';

// Real Florida geometry (us-atlas / Natural Earth) drawn with d3-geo.
// Drag, double-click, ctrl/⌘+wheel and the on-map buttons zoom and pan; a
// plain wheel is left alone so the page keeps scrolling. Pins and labels hold
// their pixel size at every zoom level.
const props = defineProps({
    colleges: { type: Array, required: true },
    sectors: { type: Object, required: true },
    // 'filter' sizes dots by enrollment; 'pins' draws equal pins
    mode: { type: String, default: 'filter' },
    highlight: { type: Array, default: () => [] },
    selected: { type: String, default: '' },
    home: { type: Object, default: null },
});
const emit = defineEmits(['pick', 'hover']);

const host = ref(null);
const svgEl = ref(null);
const zoomed = ref(false);
let transform = zoomIdentity;
let zoomer = null;
let ro = null;

const NS = 'http://www.w3.org/2000/svg';
const tok = (name, fallback) => getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;

function zoomBy(f) {
    select(svgEl.value).call(zoomer.scaleBy, f);
}
function resetZoom() {
    select(svgEl.value).call(zoomer.transform, zoomIdentity);
}

function draw() {
    const svg = svgEl.value;
    const w = host.value?.clientWidth;
    const h = host.value?.clientHeight;
    if (!svg || !w || !h) return;
    while (svg.firstChild) svg.removeChild(svg.firstChild);
    svg.setAttribute('viewBox', `0 0 ${w} ${h}`);
    zoomer.translateExtent([[0, 0], [w, h]]);

    const INK = tok('--color-ink', '#1c2426');
    const ACCENT = tok('--color-accent', '#0f7d80');
    const LAND = tok('--color-surface', '#ecefef');
    const BG = tok('--color-bg', '#f6f7f7');

    const hlSet = props.highlight.length ? new Set(props.highlight) : null;
    const pad = Math.max(14, Math.min(w, h) * 0.05);
    const proj = geoMercator().fitExtent([[pad, pad * 0.7], [w - pad, h - pad * 1.4]], florida);
    const path = geoPath(proj);

    // everything is drawn in projection space inside a transformed root <g>;
    // constant-size elements divide their size by k so they stay put visually
    const { k, x: tx, y: ty } = transform;
    const u = 1 / k;
    zoomed.value = k > 1.01;

    const mk = (tag, attrs, parent) => {
        const el = document.createElementNS(NS, tag);
        for (const a in attrs) el.setAttribute(a, attrs[a]);
        parent.appendChild(el);
        return el;
    };
    const root = mk('g', { transform: `translate(${tx},${ty}) scale(${k})` }, svg);
    mk('path', { d: path(florida), fill: LAND, stroke: 'none' }, root);

    const campuses = props.colleges;
    // unknown enrollment draws the smallest dot
    const maxE = Math.max(...campuses.map((c) => c.enrollment ?? 0), 1);
    const guides = mk('g', {}, root);
    const pins = mk('g', {}, root);
    // the house sits above the campus dots: in college towns it shares a spot with them
    const homeLayer = mk('g', { 'pointer-events': 'none' }, root);
    const labels = mk('g', {}, root);
    const placed = [];
    const pinSpots = [];
    const labelStyle = { stroke: BG, 'stroke-width': 3.5 * u, 'paint-order': 'stroke', 'stroke-linejoin': 'round', fill: INK, 'font-family': 'Figtree, system-ui, sans-serif' };

    // hometown marker, so distance from home reads at a glance
    let hp = null;
    if (props.home) {
        hp = proj([props.home.lon, props.home.lat]);
        const hg = mk('g', {}, homeLayer);
        mk('circle', { cx: hp[0], cy: hp[1], r: 13 * u, fill: INK, opacity: 0.07 }, hg);
        mk('path', {
            d: `M${hp[0] - 6 * u} ${hp[1] - 0.5 * u} L${hp[0]} ${hp[1] - 6 * u} L${hp[0] + 6 * u} ${hp[1] - 0.5 * u}`,
            fill: 'none', stroke: INK, 'stroke-width': 1.8 * u, 'stroke-linecap': 'round', 'stroke-linejoin': 'round',
        }, hg);
        mk('rect', {
            x: hp[0] - 4 * u, y: hp[1] - 0.5 * u, width: 8 * u, height: 6 * u,
            fill: BG, stroke: INK, 'stroke-width': 1.8 * u, 'stroke-linejoin': 'round',
        }, hg);
        const ht = mk('text', { ...labelStyle, x: hp[0], y: hp[1] + 19 * u, 'text-anchor': 'middle', 'font-size': 11 * u, 'font-weight': 700 }, hg);
        ht.textContent = props.home.city || 'Home';
        placed.push({ x: hp[0], y: hp[1] + 19 * u, right: true }, { x: hp[0], y: hp[1] + 19 * u, right: false });
    }

    campuses.forEach((c) => {
        const p = proj([c.lon, c.lat]);
        if (!p) return;
        const dim = hlSet && !hlSet.has(c.id);
        const active = props.selected === c.id;
        const size = (props.mode === 'filter' ? 6 + 12 * Math.sqrt((c.enrollment ?? 0) / maxE) : active ? 15 : 10) * u;
        const half = size / 2;
        const dot = props.sectors[c.sector]?.color || ACCENT;
        pinSpots.push({ x: p[0], y: p[1], r: half, dim });

        const g = mk('g', { style: 'cursor:pointer' }, pins);
        g.style.opacity = dim ? 0.18 : 1;
        mk('circle', { cx: p[0], cy: p[1], r: half, fill: dot, stroke: BG, 'stroke-width': (active ? 3 : 1.5) * u }, g);
        // generous invisible hit area
        mk('rect', { x: p[0] - 16 * u, y: p[1] - 16 * u, width: 32 * u, height: 32 * u, fill: 'transparent' }, g);
        const title = mk('title', {}, g);
        title.textContent = c.name;

        // labels only for the bigger campuses once the map is crowded
        const showLabel = !dim && (campuses.length <= 14 || active || k > 1.6 || (c.enrollment ?? 0) > maxE * 0.45);
        if (showLabel) {
            // flip side based on where the pin lands on screen, not in projection space
            const right = p[0] * k + tx < w - 95;
            const lx = right ? p[0] + half + 7 * u : p[0] - half - 7 * u;
            // greedy vertical nudge, trying up as well as down, so the dense
            // Tampa–Sarasota–Lakeland cluster stays legible
            const clashes = (y) => placed.some((q) => Math.abs(q.y - y) < 15 * u && Math.abs(q.x - lx) < 150 * u && q.right === right);
            let ly = p[1] + 4 * u;
            if (clashes(ly)) {
                for (let step = 1; step <= 12; step++) {
                    if (!clashes(p[1] + (4 + step * 15) * u)) { ly = p[1] + (4 + step * 15) * u; break; }
                    if (!clashes(p[1] + (4 - step * 15) * u)) { ly = p[1] + (4 - step * 15) * u; break; }
                }
            }
            placed.push({ x: lx, y: ly, right });
            if (Math.abs(ly - (p[1] + 4 * u)) > 10 * u) {
                mk('line', {
                    x1: p[0] + (right ? half : -half), y1: p[1], x2: lx - (right ? 3 : -3) * u, y2: ly - 4 * u,
                    stroke: INK, 'stroke-width': 0.75 * u, opacity: 0.5,
                }, labels);
            }
            const t = mk('text', {
                ...labelStyle, x: lx, y: ly, 'text-anchor': right ? 'start' : 'end',
                'font-size': (active ? 14 : 12) * u, 'font-weight': active ? 800 : 600, 'letter-spacing': '0.01em',
            }, labels);
            t.textContent = c.short;
        }

        // thin tie-line from home to the campus you have selected
        if (hp && active) {
            mk('line', {
                x1: hp[0], y1: hp[1], x2: p[0], y2: p[1], stroke: dot, 'stroke-width': 1.25 * u,
                'stroke-dasharray': `${4 * u} ${4 * u}`, opacity: 0.8,
            }, guides);
        }
        g.addEventListener('click', () => emit('pick', c.id));
        g.addEventListener('mouseenter', () => emit('hover', c.id));
        g.addEventListener('mouseleave', () => emit('hover', null));
    });

    if (hp) drawHomeCallout(root, mk, { proj, hp, u, k, tx, ty, w, h, INK, pinSpots, placed });
}

/**
 * A "You live here" tag with a leader line to the house. Florida's shape
 * means the open space is somewhere different for every hometown (the Gulf
 * west of Sarasota, the Atlantic east of Miami, empty map above Tallahassee),
 * so try spots all around the house, near and far, and keep the one that is
 * fully on screen and clear of campus dots and labels, preferring open water
 * and a short line.
 */
function drawHomeCallout(root, mk, { proj, hp, u, k, tx, ty, w, h, INK, pinSpots, placed }) {
    const toScreen = (x, y) => [x * k + tx, y * k + ty];
    const [hx, hy] = toScreen(hp[0], hp[1]);
    // zoomed or panned so the house is off screen: nothing to point at
    if (hx < 0 || hx > w || hy < 0 || hy > h) return;

    const g = mk('g', { 'pointer-events': 'none' }, root);
    const text = mk('text', {
        'font-family': 'Figtree, system-ui, sans-serif', 'font-size': 12 * u, 'font-weight': 700,
        fill: '#fff', 'text-anchor': 'middle', 'dominant-baseline': 'central',
    }, g);
    text.textContent = 'You live here';
    const tw = text.getBBox().width;
    const hw = tw / 2 + 9 * u;
    const hh = 11 * u;

    const insideFlorida = (x, y) => {
        const ll = proj.invert([x, y]);
        return ll && geoContains(florida, ll);
    };
    // distance from point (px, py) to the segment a→b
    const segDist = (px, py, ax, ay, bx, by) => {
        const dx = bx - ax, dy = by - ay;
        const t = Math.max(0, Math.min(1, ((px - ax) * dx + (py - ay) * dy) / (dx * dx + dy * dy || 1)));
        return Math.hypot(px - (ax + t * dx), py - (ay + t * dy));
    };
    // costs: covering a campus dot is the worst thing the tag can do, so it
    // outweighs both sitting on land and needing a longer line
    const score = (cx, cy, ring) => {
        const x0 = cx - hw, x1 = cx + hw, y0 = cy - hh, y1 = cy + hh;
        let s = ring * 1.5;
        const [sx0, sy0] = toScreen(x0, y0);
        const [sx1, sy1] = toScreen(x1, y1);
        if (sx0 < 4 || sy0 < 4 || sx1 > w - 4 || sy1 > h - 4) s += 1000;
        for (const fx of [0, 0.5, 1]) {
            for (const fy of [0, 0.5, 1]) if (insideFlorida(x0 + (x1 - x0) * fx, y0 + (y1 - y0) * fy)) s += 1;
        }
        for (const q of pinSpots) {
            const m = q.r + 6 * u;
            if (q.x > x0 - m && q.x < x1 + m && q.y > y0 - m && q.y < y1 + m) s += q.dim ? 3 : 25;
            // the line shouldn't run through other campuses on its way in
            else if (!q.dim && Math.hypot(q.x - hp[0], q.y - hp[1]) > 14 * u && segDist(q.x, q.y, hp[0], hp[1], cx, cy) < q.r + 3 * u) s += 6;
        }
        // campus labels (anchor points with roughly 40px of text beside them)
        // and the house's own city label
        for (const q of placed) {
            const lx0 = q.right ? q.x - 20 * u : q.x - 40 * u, lx1 = q.right ? q.x + 40 * u : q.x + 20 * u;
            if (lx1 > x0 - 4 * u && lx0 < x1 + 4 * u && q.y + 4 * u > y0 && q.y - 14 * u < y1) s += 8;
        }
        return s;
    };

    // eight directions at four distances; ties keep the nearer, earlier spot
    const dirs = [[-1, 0], [1, 0], [0, -1], [0, 1], [-1, -1], [1, -1], [-1, 1], [1, 1]];
    const gaps = [40, 75, 115, 160];
    let best = null;
    gaps.forEach((gp, ring) => {
        for (const [dx, dy] of dirs) {
            const cx = hp[0] + dx * (gp * u + hw);
            const cy = hp[1] + dy * (gp * u * (dx ? 0.7 : 1) + hh);
            const sc = score(cx, cy, ring);
            if (!best || sc < best.sc) best = { cx, cy, sc };
        }
    });

    // leader line: from just outside the house to the edge of the tag
    const vx = hp[0] - best.cx, vy = hp[1] - best.cy;
    const t = Math.min(vx ? hw / Math.abs(vx) : Infinity, vy ? hh / Math.abs(vy) : Infinity);
    const ex = best.cx + vx * t, ey = best.cy + vy * t;
    const len = Math.hypot(vx, vy) || 1;
    const sx = hp[0] - (vx / len) * 12 * u, sy = hp[1] - (vy / len) * 12 * u;
    const line = mk('line', { x1: sx, y1: sy, x2: ex, y2: ey, stroke: INK, 'stroke-width': 1.5 * u, 'stroke-linecap': 'round' }, g);
    mk('circle', { cx: sx, cy: sy, r: 2.2 * u, fill: INK }, g);
    const box = mk('rect', { x: best.cx - hw, y: best.cy - hh, width: hw * 2, height: hh * 2, rx: 8 * u, fill: INK }, g);
    // keep the line and box beneath the text
    g.insertBefore(line, text);
    g.insertBefore(box, text);
    text.setAttribute('x', best.cx);
    text.setAttribute('y', best.cy);
}

onMounted(() => {
    zoomer = d3zoom()
        .scaleExtent([1, 12])
        // a mid-page panel, not a full-screen map: a plain wheel must keep
        // scrolling the page, so wheel-zoom needs ctrl/⌘
        .filter((ev) => (ev.type !== 'wheel' || ev.ctrlKey || ev.metaKey) && !ev.button)
        .on('start', () => (svgEl.value.style.cursor = 'grabbing'))
        .on('zoom', (ev) => {
            transform = ev.transform;
            draw();
        })
        .on('end', () => (svgEl.value.style.cursor = 'grab'));
    select(svgEl.value).call(zoomer).on('dblclick.zoom', null);
    svgEl.value.addEventListener('dblclick', (ev) => {
        ev.preventDefault();
        zoomBy(ev.shiftKey ? 1 / 2 : 2);
    });
    ro = new ResizeObserver(draw);
    ro.observe(host.value);
    draw();
});
onBeforeUnmount(() => ro?.disconnect());

watch(() => [props.colleges, props.highlight, props.selected, props.home, props.mode], draw, { deep: true });
</script>

<template>
    <div ref="host" class="relative size-full">
        <svg ref="svgEl" width="100%" height="100%" class="block cursor-grab overflow-hidden" role="img" aria-label="Map of Florida campuses"></svg>
        <div class="absolute top-2 right-2 z-[2] flex flex-col gap-1">
            <button type="button" class="map-btn" title="Zoom in" aria-label="Zoom in" @click="zoomBy(1.6)">+</button>
            <button type="button" class="map-btn" title="Zoom out" aria-label="Zoom out" @click="zoomBy(1 / 1.6)">&minus;</button>
            <button v-if="zoomed" type="button" class="map-btn" title="Reset zoom" aria-label="Reset zoom" @click="resetZoom">&#8634;</button>
        </div>
    </div>
</template>

<style scoped>
.map-btn {
    display: grid;
    place-items: center;
    width: 30px;
    height: 30px;
    font: 600 15px/1 Figtree, system-ui, sans-serif;
    color: var(--color-ink);
    background: var(--color-bg);
    border: 1px solid var(--color-divider);
    border-radius: var(--radius-md);
}
.map-btn:hover {
    border-color: var(--color-neutral-400);
}
</style>
