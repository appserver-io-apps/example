/*
 * The stage of every page: parallel lines, one per thread, that rise where they cross a shape. On the home page these
 * are 64 lines and the logo, and the button starts 64 real threads on the server. Everything works without it.
 */
(() => {
    'use strict';

    const canvas = document.querySelector('.strings');
    const still = matchMedia('(prefers-reduced-motion: reduce)');
    const LOGO = 'M32-.4 13.4 6C20 6.2 27.5 8.3 32 12.6ZM4.2 15C12 13.5 21 14.5 25.6 21.2 15 21.5 5 24 .3 30 .2 25 1.5 19.5 4.2 15ZM27.2 30.2C18 30.5 8.2 32.5 8.2 37.7 8.2 43 17 45 27.2 44.6ZM4 48C8 51 14 52 28 51.3L27.2 64C17 61.5 8.5 56 4 48Z';
    const SHAPES = {
        spool: 'M14 4h36v9H14zM14 51h36v9H14zM19 17h26v30H19z',
        cart: 'M2 8h11l4 9h45l-8 27H22L10 14H2zM21 54a5.500 5.500 0 1 0 11 0 5.500 5.500 0 1 0-11 0zM43 54a5.500 5.500 0 1 0 11 0 5.500 5.500 0 1 0-11 0z',
        import: 'M26 3h12v22h12L32 44 14 25h12zM5 42h9v10h36V42h9v19H5z',
        person: 'M18 18a14 14 0 1 0 28 0 14 14 0 1 0-28 0zM5 62c0-16 11-25 27-25s27 9 27 25z',
        lock: 'M10 28h44v33H10zM15 25v-5a17 17 0 0 1 34 0v5h-9v-5a8 8 0 0 0-16 0v5z'
    };

    // the shape, small on purpose: its soft edges become the slopes of the relief
    function mask(name) {
        const c = document.createElement('canvas');
        c.width = c.height = 160;
        const g = c.getContext('2d');
        g.setTransform(2.25, 0, 0, 2.25, 8, 8);
        g.fillStyle = '#fff';
        if (name === 'logo') {
            g.fill(new Path2D(LOGO));
            g.transform(-1, 0, 0, 1, 64, 0);
            g.fill(new Path2D(LOGO));
        } else if (SHAPES[name]) {
            g.fill(new Path2D(SHAPES[name]));
        } else {
            g.font = '800 38px Overpass, Arial, sans-serif';
            g.textAlign = 'center';
            g.textBaseline = 'middle';
            g.fillText(name, 32, 34, 66);
        }
        return c;
    }

    const VERTEX = `#version 300 es
    precision highp float;
    uniform vec2 size; uniform vec3 box; uniform vec4 mouse; uniform vec2 fade;
    uniform float lines, segments, time, rise, pixel;
    uniform float work[64];
    uniform sampler2D shape;
    out float across, along, height, glow, busy, shade; flat out float seed, half_;
    float relief(vec2 p) {
        vec2 uv = (p - box.xy) / box.z + .5;
        return all(greaterThan(uv, vec2(0.))) && all(lessThan(uv, vec2(1.))) ? texture(shape, uv).a : 0.;
    }
    void main() {
        float line = float(gl_InstanceID), t = float(gl_VertexID >> 1) / segments, side = float(gl_VertexID & 1) * 2. - 1.;
        float gap = size.y / lines;
        vec2 p = vec2(t * size.x, (line + .5) * gap);
        busy = work[gl_InstanceID % 64];
        // the relief comes up from left to right
        height = relief(p) * smoothstep(0., .35, rise * 1.35 - t);
        float wave = sin(p.x * .006 + time * .55 + line * .21) * gap * .22 + sin(p.x * .0023 - time * .3 + line * .07) * gap * .35;
        p.y += wave * (1. - height);
        // depth: what is high moves with the pointer
        p += height * vec2(mouse.x - size.x * .5, mouse.y - size.y * .5) / size * vec2(26., 16.);
        p.y -= height * gap * .9;
        // strings give way to the pointer, working strings swing
        vec2 d = p - mouse.xy;
        p.y += sign(d.y + .01) * mouse.z * 20. * exp(-dot(d, d) / 5200.);
        p.y += busy * sin(p.x * .045 + time * 34. + line * 1.7) * 1.5 * sin(t * 3.1416);
        half_ = (.55 + height * min(2.4, gap * .25) + busy * .45);
        p.y += side * (half_ + 5.);
        across = side * (half_ + 5.);
        along = t; seed = fract(sin(line * 91.17) * 4375.5);
        shade = mix(fade.x, 1., smoothstep(0., 1., (t * size.x - fade.y) / (size.x * .28)));
        shade *= mix(1., shade, busy);
        glow = smoothstep(0., .04, rise * 1.35 - t);
        gl_Position = vec4(p / size * vec2(2., -2.) + vec2(-1., 1.), 0., 1.);
    }`;
    const FRAGMENT = `#version 300 es
    precision highp float;
    uniform float time, pixel;
    in float across, along, height, glow, busy, shade; flat in float seed, half_;
    out vec4 colour;
    float pulse(float speed, float shift, float length_) {
        float x = fract(time * speed + shift) * 1.5 - .1 - along;
        return x > 0. ? exp(-x / length_) : exp(x * 260.);
    }
    void main() {
        float d = abs(across), core = 1. - smoothstep(half_ - .5 / pixel, half_ + .7 / pixel, d), halo = exp(-max(0., d - half_) * .75);
        // now and then a request comes along, working threads are full of them
        float light = pulse(.05 + seed * .07, seed * 7., .035) * step(.45, seed);
        light += busy * (pulse(.55, seed, .06) + pulse(.55, seed + .5, .06));
        vec3 quiet = mix(vec3(.12, .44, .52), vec3(.42, .87, .93), height), hot = mix(vec3(.75, .97, 1.), vec3(1., .86, .45), busy);
        quiet = mix(quiet, vec3(1., .79, .24), busy * .85);
        float strength = mix(.62, 1., height);
        vec3 c = quiet * strength * core + hot * light * (core + halo * .55) + quiet * halo * (height * .16 + busy * .4);
        c *= shade * glow;
        colour = vec4(c, max(c.r, max(c.g, c.b)));
    }`;

    function stage() {
        const gl = canvas && canvas.getContext('webgl2', {antialias: false, premultipliedAlpha: true});
        if (!gl) return null;
        const program = gl.createProgram();
        for (const [type, source] of [[gl.VERTEX_SHADER, VERTEX], [gl.FRAGMENT_SHADER, FRAGMENT]]) {
            const shader = gl.createShader(type);
            gl.shaderSource(shader, source);
            gl.compileShader(shader);
            if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) { console.error(gl.getShaderInfoLog(shader)); return null; }
            gl.attachShader(program, shader);
        }
        gl.linkProgram(program);
        gl.useProgram(program);
        gl.bindVertexArray(gl.createVertexArray());
        gl.enable(gl.BLEND);
        gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
        const at = name => gl.getUniformLocation(program, name);
        const u = Object.fromEntries(['size', 'box', 'mouse', 'fade', 'lines', 'segments', 'time', 'rise', 'pixel', 'work'].map(n => [n, at(n)]));

        const upload = () => {
            gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, mask(canvas.dataset.relief));
            gl.generateMipmap(gl.TEXTURE_2D);
        };
        gl.bindTexture(gl.TEXTURE_2D, gl.createTexture());
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
        upload();

        const work = new Float32Array(64), target = new Float32Array(64), pointer = {x: 0, y: 0, z: 0, tx: 0, ty: 0, tz: 0};
        let width, height, lines, segments, visible = true, paused = still.matches, frame = 0, time = 0, last = 0, rise = still.matches ? 1 : 0;

        function resize() {
            const pixel = Math.min(devicePixelRatio || 1, 2);
            width = canvas.clientWidth; height = canvas.clientHeight;
            canvas.width = width * pixel; canvas.height = height * pixel;
            gl.viewport(0, 0, canvas.width, canvas.height);
            const narrow = matchMedia('(max-width: 60rem)').matches, home = Boolean(canvas.dataset.lines);
            lines = Number(canvas.dataset.lines) || Math.round(height / (narrow ? 5 : 7));
            segments = Math.min(700, Math.round(width / 2.5));
            const edge = Math.max(20, (width - 1120) / 2);
            const box = narrow ? height - 122 : Math.min(height * (home ? .76 : .74), width * .4);
            const x = narrow ? (home ? width / 2 : 20 + box / 2) : width - edge - box * .52;
            gl.uniform2f(u.size, width, height);
            gl.uniform3f(u.box, x, narrow ? 98 + box / 2 : height * .53, box);
            // the lines stay in the background where the text is
            gl.uniform2f(u.fade, narrow ? 1 : .34, narrow ? 0 : width - edge - box * 1.45);
            gl.uniform1f(u.lines, lines);
            gl.uniform1f(u.segments, segments);
            gl.uniform1f(u.pixel, pixel);
            pointer.tx = pointer.x = width / 2; pointer.ty = pointer.y = height / 2;
            draw();
        }
        function draw() {
            gl.uniform1f(u.time, time);
            gl.uniform1f(u.rise, rise);
            gl.uniform4f(u.mouse, pointer.x, pointer.y, pointer.z, 0);
            gl.uniform1fv(u.work, work);
            gl.clearColor(0, 0, 0, 0);
            gl.clear(gl.COLOR_BUFFER_BIT);
            gl.drawArraysInstanced(gl.TRIANGLE_STRIP, 0, (segments + 1) * 2, lines);
        }
        function step(now) {
            const delta = Math.min(.05, (now - last) / 1000);
            last = now; time += delta;
            rise = Math.min(1, rise + delta / 1.6);
            const ease = 1 - Math.exp(-delta * 7);
            pointer.x += (pointer.tx - pointer.x) * ease;
            pointer.y += (pointer.ty - pointer.y) * ease;
            pointer.z += (pointer.tz - pointer.z) * ease;
            for (let i = 0; i < 64; i++) work[i] += (target[i] - work[i]) * (1 - Math.exp(-delta * 16));
            draw();
            frame = requestAnimationFrame(step);
        }
        function run() {
            cancelAnimationFrame(frame);
            if (visible && !paused) { last = performance.now(); frame = requestAnimationFrame(step); }
        }

        new ResizeObserver(resize).observe(canvas);
        new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; run(); }).observe(canvas);
        canvas.parentNode.addEventListener('pointermove', event => {
            if (event.pointerType === 'touch') return;
            const box = canvas.getBoundingClientRect();
            pointer.tx = event.clientX - box.left; pointer.ty = event.clientY - box.top; pointer.tz = 1;
        });
        canvas.parentNode.addEventListener('pointerleave', () => { pointer.tz = 0; pointer.tx = width / 2; pointer.ty = height / 2; });
        if (/^\d+$/.test(canvas.dataset.relief)) document.fonts.load('800 38px Overpass').then(() => { upload(); draw(); });

        const button = document.querySelector('[data-pause]');
        const pause = value => {
            paused = value;
            if (paused) { rise = 1; draw(); }
            button.textContent = paused ? 'Play animation' : 'Pause animation';
            run();
        };
        button.hidden = false;
        button.addEventListener('click', () => {
            pause(!paused);
            try { localStorage.setItem('paused', paused ? '1' : ''); } catch { /* not available */ }
        });
        let stored = false;
        try { stored = localStorage.getItem('paused') === '1'; } catch { /* not available */ }
        pause(paused || stored);

        return {work: target, moves: () => !paused};
    }

    const scene = stage();

    // start 64 threads on the server and show when each of them has worked
    const start = document.querySelector('[data-threads]'), result = document.querySelector('[data-result]');
    const SLOWER = 3;
    start?.addEventListener('click', async () => {
        const label = start.textContent;
        start.disabled = true;
        start.textContent = 'Threads are working';
        result.textContent = '';
        try {
            const response = await fetch('threads.do', {method: 'POST'});
            if (!response.ok) throw new Error(response.status);
            const {process, total, threads} = await response.json();
            const seconds = ms => (ms / 1000).toFixed(1);
            const sum = threads.reduce((s, t) => s + t.to - t.from, 0);
            if (scene?.moves()) {
                const begin = performance.now(), counter = document.createElement('span');
                counter.setAttribute('aria-hidden', 'true');
                result.append(counter);
                await new Promise(done => (function tick() {
                    const now = (performance.now() - begin) / SLOWER;
                    let active = 0;
                    threads.forEach((t, i) => { active += scene.work[i] = now >= t.from && now < t.to ? 1 : 0; });
                    counter.textContent = `${seconds(Math.min(now, total))} s, ${active} threads at work. Played back at a third of the real speed.`;
                    now < total && !document.hidden ? requestAnimationFrame(tick) : done();
                })());
                scene.work.fill(0);
            }
            result.textContent = `${threads.length} threads of process ${process} waited ${seconds(sum)} seconds between them. You waited ${seconds(total)}.`;
        } catch {
            result.textContent = 'The server did not answer. Check that it is still running, then start the threads again.';
        }
        start.disabled = false;
        start.textContent = label;
    });

    // while an import runs, get the names again until their number does not change any more
    const names = document.querySelector('[data-importing]');
    if (names) {
        history.replaceState(null, '', location.pathname);
        let before = names.querySelector('h2').textContent, same = -20;
        const refresh = async () => {
            try {
                const page = new DOMParser().parseFromString(await (await fetch('index.do')).text(), 'text/html').querySelector('#names');
                const count = page.querySelector('h2').textContent;
                for (const part of ['.heading', 'table']) {
                    const old = names.querySelector(part), fresh = page.querySelector(part);
                    if (old && fresh) old.replaceWith(fresh); else if (fresh) names.querySelector('.empty')?.replaceWith(fresh);
                }
                same = count === before ? same + 1 : 0; // the first names take a moment
                before = count;
            } catch { same++; }
            if (same < 8) setTimeout(refresh, 400);
        };
        refresh();
    }

    document.addEventListener('click', event => {
        const link = event.target.closest('[data-confirm]');
        if (link && !confirm(link.dataset.confirm)) event.preventDefault();
    });
})();
