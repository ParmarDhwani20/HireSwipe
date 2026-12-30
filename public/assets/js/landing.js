/* HireSwipe front page: turns the scroll position into 3D movement. Plain JavaScript. */
(() => {
  'use strict';
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.body.classList.add('flat');
    return;
  }
  const $  = sel => document.querySelector(sel);
  const $$ = sel => [...document.querySelectorAll(sel)];
  const clamp = (n, a = 0, b = 1) => Math.min(b, Math.max(a, n));
  const ease = t => t < .5 ? 4 * t ** 3 : 1 - (-2 * t + 2) ** 3 / 2;

  /** Value at progress p. keys = [[progress, value], ...] */
  function at(p, keys) {
    if (p <= keys[0][0]) { return keys[0][1]; }
    for (let i = 1; i < keys.length; i++) {
      const [p0, v0] = keys[i - 1], [p1, v1] = keys[i];
      if (p <= p1) { return v0 + (v1 - v0) * ease((p - p0) / (p1 - p0)); }
    }
    return keys.at(-1)[1];
  }

  /*
   * The story, 0 to 1:  .0 opening  .14 a job is rejected  .36 the deck turns to the
   * employer's side  .60 both cards face each other and match  .82 the video call.
   * The person card sits back to back with the job card, so turning the deck shows it.
   */
  const TRACKS = {
    world: { ry: [[0, -22], [.12, -10], [.33, -8], [.48, 168], [.58, 180]], rx: [[0, 9], [.3, 4], [.6, 0]], z: [[.76, 0], [.9, -420]], y: [[.76, 0], [.9, -70]], o: [[.78, 1], [.9, .0]] },
    c2: { x: [[.17, 0], [.31, -640]], z: [[0, 62], [.17, 50], [.31, 190]], rz: [[0, -5], [.12, 0], [.17, 0], [.31, -24]], ry: [[.17, 0], [.31, 30]], o: [[.25, 1], [.31, 0]] },
    'c2-stamp': { o: [[.155, 0], [.175, 1]] },
    c1: { x: [[0, 26], [.12, 12], [.31, 0], [.52, 0], [.62, 190], [.7, 132]], y: [[0, 12], [.31, 0]], z: [[0, 0], [.6, 0], [.7, 24]], rz: [[0, 5], [.31, 0], [.62, 0], [.7, 7]], ry: [[.5, 0], [.62, 180]] },
    'c1-stamp': { o: [[.61, 0], [.64, 1]] },
    c3: { x: [[0, 52], [.12, 24], [.31, 10], [.46, 0]], y: [[0, 24], [.31, 12]], z: [[0, -62], [.31, -50]], rz: [[0, 13], [.31, 4], [.44, 0]], o: [[.36, 1], [.42, 0]] },
    'c3-stamp': { o: [[0, 0]] },
    p: { x: [[.52, 0], [.62, -190], [.7, -132]], z: [[0, -8], [.42, -8], [.6, -8], [.7, -24]], ry: [[0, 180]], rz: [[.62, 0], [.7, -7]], o: [[.34, 0], [.38, 1]] },
    'p-stamp': { o: [[.61, 0], [.64, 1]] },
    medal: { y: [[0, 60], [.76, 60], [.86, -260]], z: [[0, 190]], ry: [[.66, -300], [.75, 0]], s: [[.66, 0], [.75, 1], [.77, 1], [.88, .55]], o: [[.655, 0], [.67, 1], [.8, 1], [.88, 0]] },
    call: { y: [[.78, 460], [.92, 0]], z: [[.78, -200], [.92, 60]], rx: [[.78, -64], [.92, 0]], ry: [[.78, 24], [.94, -7]], o: [[.78, 0], [.83, 1]] },
  };
  const parts = $$('[data-k]').map(el => ({ el, track: TRACKS[el.dataset.k] }));
  const steps = $$('.step'), dots = $$('.story-dots i'), STARTS = [0, .12, .35, .57, .79];
  const story = $('[data-story]'), ringBox = $('[data-ring]'), ring = $('.ring'), floats = $$('.float');
  const DEPTH = [-120, -200, -60, -150, 90, -170, -260, -110]; // how near each loose icon is

  function pose(p) {
    for (const { el, track } of parts) {
      const v = (k, d = 0) => track[k] ? at(p, track[k]) : d;
      const o = v('o', 1);
      el.style.opacity = o;
      el.style.visibility = o < .01 ? 'hidden' : 'visible';
      if (track.x || track.z || track.ry) {
        el.style.transform = `translate3d(${v('x')}px, ${v('y')}px, ${v('z')}px) rotateX(${v('rx')}deg) rotateY(${v('ry')}deg) rotateZ(${v('rz')}deg) scale(${v('s', 1)})`;
      }
    }
    floats.forEach((el, i) => { el.style.translate = `0 ${(.4 - p) * DEPTH[i] * -1.1}px ${DEPTH[i]}px`; });
    const now = STARTS.findLastIndex(s => p >= s);
    steps.forEach((el, i) => { el.classList.toggle('on', i === now); el.classList.toggle('past', i < now); });
    dots.forEach((el, i) => el.classList.toggle('on', i === now));
  }

  const progress = box => { const b = box.getBoundingClientRect(); return clamp(-b.top / (b.height - innerHeight)); };
  let p = progress(story), turn = progress(ringBox), running = false;

  // The scene glides after the scroll position instead of jumping with each wheel step
  function frame() {
    const goal = progress(story), goalTurn = progress(ringBox);
    p += (goal - p) * .14;
    turn += (goalTurn - turn) * .14;
    pose(p);
    ring.style.setProperty('--turn', `${20 - turn * 330}deg`);
    $$('[data-lean]').forEach(el => {
      const b = el.parentElement.getBoundingClientRect();
      const far = clamp((b.top - innerHeight * .28) / (innerHeight * .72));
      el.style.transform = `rotateY(${far * 34 * el.dataset.lean}deg) rotateX(${far * 16}deg) translateZ(${far * -160}px)`;
    });
    running = Math.abs(goal - p) > .0004 || Math.abs(goalTurn - turn) > .0004;
    if (running) { requestAnimationFrame(frame); }
  }
  const start = () => { if (!running) { running = true; requestAnimationFrame(frame); } };
  addEventListener('scroll', start, { passive: true });
  addEventListener('resize', () => { fit(); start(); });

  const camera = $('.camera');
  addEventListener('pointermove', e => {
    if (e.pointerType === 'mouse') { camera.style.transform = `rotateY(${(e.clientX / innerWidth - .5) * 12}deg) rotateX(${(.5 - e.clientY / innerHeight) * 9}deg)`; }
  });
  /** Scale the scene to the space it has. */
  function fit() {
    const b = $('.scene').getBoundingClientRect();
    camera.style.setProperty('--fit', clamp(Math.min(b.height / 500, b.width / 580), .5, 1));
  }
  fit();
  pose(p);
  start();
})();
