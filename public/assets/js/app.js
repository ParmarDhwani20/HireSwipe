/* HireSwipe front end. Plain JavaScript, no build step. */
(() => {
  'use strict';
  const $  = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];
  const MSG = JSON.parse($('#messages').textContent); // from app/lang/en.php
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches; // the user asked for less motion

  // ---------- small helpers ----------
  async function request(url, options = {}) {
    try {
      const res = await fetch(url, { ...options, headers: { 'X-Requested-With': 'fetch' } });
      if (res.status === 401) { location.href = 'index.php'; }
      return await res.json();
    } catch {
      return { ok: false, message: MSG.error };
    }
  }

  function toast(message, type = 'success') {
    const p = document.createElement('p');
    p.className = `toast ${type}`;
    const img = new Image();
    img.src = `assets/icons3d/${type === 'error' ? 'cross' : 'check'}.webp`;
    img.alt = '';
    img.className = 'i3';
    const text = document.createElement('span');
    text.textContent = message;
    p.append(img, text);
    $('#toasts').append(p);
    setTimeout(() => p.remove(), 4000);
  }
  $$('#toasts .toast').forEach(p => setTimeout(() => p.remove(), 5000));

  /** Small coloured pieces fly out of the match pop-up. */
  function confetti() {
    if (calm) { return; }
    const colours = ['#7cc0f5', '#ff9d6b', '#6fd3b8', '#ffcf5c', '#f79fbc'];
    $('.confetti').replaceChildren(...Array.from({ length: 34 }, (_, i) => {
      const bit = document.createElement('i');
      const angle = i / 34 * Math.PI * 2, far = 130 + Math.random() * 170;
      bit.style.cssText = `background:${colours[i % 5]};--x:${Math.cos(angle) * far}px;--y:${Math.sin(angle) * far + 90}px;--r:${400 + Math.random() * 700}deg;animation-delay:${Math.random() * .18}s`;
      return bit;
    }));
  }

  function showResult(r) {
    if (r.match) { $('#match-box').showModal(); confetti(); } else { toast(r.message, r.ok ? 'success' : 'error'); }
  }

  /** The server sends UTC. Show it in the user's own time zone. */
  function localTimes(root = document) {
    $$('time[datetime]:not([data-done])', root).forEach(el => {
      const d = new Date(el.dateTime);
      const mins = Math.round((Date.now() - d) / 60000);
      el.title = d.toLocaleString();
      el.textContent = 'date' in el.dataset || mins >= 60 * 24 * 7 ? d.toLocaleDateString([], { day: 'numeric', month: 'short', year: 'numeric' })
        : mins < 1 ? 'just now' : mins < 60 ? `${mins} min ago`
        : mins < 60 * 24 ? `${Math.floor(mins / 60)} h ago`
        : d.toLocaleString([], { weekday: 'short', hour: 'numeric', minute: '2-digit' });
      el.dataset.done = '';
    });
  }
  localTimes();

  document.addEventListener('click', e => { if (e.target.closest('[data-close]')) { e.target.closest('dialog').close(); } });

  function confirmBox(text) {
    const box = $('#confirm-box');
    $('#confirm-text').textContent = text;
    box.returnValue = 'no';
    box.showModal();
    return new Promise(done => {
      $$('button', box).forEach(b => { b.onclick = () => box.close(b.value); });
      box.onclose = () => done(box.returnValue === 'yes');
    });
  }

  // ---------- swipe cards ----------
  const deck = $('#deck');
  if (deck) {
    let busy = false;

    async function choose(card, choice) {
      if (busy) { return; }
      busy = true;
      const right = choice === 'accept';
      card.dataset.stamp = right ? 'Accept' : 'Reject';
      const body = new FormData($('[data-swipe]', card));
      body.set('choice', choice);
      card.classList.remove('held', 'tilt');
      card.classList.add('leaving');
      const side = right ? 1 : -1;
      card.style.transform = `translate3d(${side * 460}px, -30px, 160px) rotateY(${side * -38}deg) rotateZ(${side * 14}deg)`;
      const [r] = await Promise.all([request(deck.dataset.action, { method: 'POST', body }), new Promise(f => setTimeout(f, calm ? 0 : 420))]);
      if (r.html !== undefined) {
        deck.innerHTML = r.html;
        deck.classList.remove('dealt');
        void deck.offsetWidth; // restart the "next card comes forward" motion
        deck.classList.add('dealt');
      } else { // not saved: put the card back
        card.classList.remove('leaving');
        card.style.transform = '';
        delete card.dataset.stamp;
      }
      showResult(r);
      busy = false;
    }

    deck.addEventListener('submit', e => {
      e.preventDefault();
      choose(e.target.closest('.swipe-card'), e.submitter.value);
    });

    // Drag to swipe (D8)
    let drag = null;
    deck.addEventListener('pointerdown', e => {
      const card = e.target.closest('.swipe-card:not(.behind)');
      if (!card || busy || e.button || e.target.closest('button')) { return; }
      drag = { card, x: e.clientX, id: e.pointerId, dx: 0 };
    });
    window.addEventListener('pointermove', e => {
      if (!drag || e.pointerId !== drag.id) { return; }
      drag.dx = e.clientX - drag.x;
      if (Math.abs(drag.dx) < 8 && !drag.moved) { return; }
      drag.moved = true;
      drag.card.classList.remove('tilt');
      drag.card.classList.add('held');
      drag.card.style.transform = `translate3d(${drag.dx}px, 0, 40px) rotateY(${drag.dx / -9}deg) rotateZ(${drag.dx / 26}deg)`;
      if (Math.abs(drag.dx) > 60) { drag.card.dataset.stamp = drag.dx > 0 ? 'Accept' : 'Reject'; } else { delete drag.card.dataset.stamp; }
    });
    const drop = e => {
      if (!drag || e.pointerId !== drag.id) { return; }
      const { card, dx, moved } = drag;
      drag = null;
      card.classList.remove('held');
      if (moved) { // a drag must not also open the card
        const stop = ev => { ev.preventDefault(); ev.stopPropagation(); };
        card.addEventListener('click', stop, { capture: true, once: true });
        setTimeout(() => card.removeEventListener('click', stop, { capture: true }), 50);
      }
      if (e.type === 'pointerup' && Math.abs(dx) > 110) {
        choose(card, dx > 0 ? 'accept' : 'reject');
      } else {
        card.style.transform = '';
        delete card.dataset.stamp;
      }
    };
    window.addEventListener('pointerup', drop);
    window.addEventListener('pointercancel', drop);

    // With a mouse, the top card leans towards the pointer
    if (!calm && matchMedia('(hover: hover)').matches) {
      deck.addEventListener('pointermove', e => {
        const card = e.target.closest('.swipe-card:not(.behind)');
        if (!card || drag || busy) { return; }
        const b = deck.getBoundingClientRect();
        card.classList.add('tilt');
        card.style.transform = `rotateY(${((e.clientX - b.left) / b.width - .5) * 11}deg) rotateX(${(.5 - (e.clientY - b.top) / b.height) * 9}deg)`;
      });
      deck.addEventListener('pointerleave', () => {
        const card = $('.swipe-card:not(.behind)', deck);
        if (card && !drag && !busy) { card.classList.remove('tilt'); card.style.transform = ''; }
      });
    }
  }

  // The 3D picture beside sign in and setup follows the mouse
  const scene = $('[data-tilt]');
  if (scene && !calm) {
    addEventListener('pointermove', e => {
      scene.style.transform = `perspective(1000px) rotateY(${(e.clientX / innerWidth - .5) * 24}deg) rotateX(${(.5 - e.clientY / innerHeight) * 18}deg)`;
    });
  }

  // ---------- forms that stay on the page ----------
  document.addEventListener('submit', async e => {
    const form = e.target.closest('form[data-ajax]');
    if (!form) { return; }
    e.preventDefault();
    const body = new FormData(form, e.submitter);
    if (form.dataset.confirm && !await confirmBox(form.dataset.confirm)) { return; }
    const buttons = $$('button', form);
    buttons.forEach(b => { b.disabled = true; });
    const r = await request(form.getAttribute('action'), { method: 'POST', body });
    buttons.forEach(b => { b.disabled = false; });
    const item = form.closest('[data-item]');
    if (item && r.remove) {
      const list = item.closest('[data-list]');
      item.classList.add('gone');
      await new Promise(f => setTimeout(f, calm ? 0 : 280));
      item.remove();
      if (!$('[data-item]', list)) { loadList(list); }
    } else if (item && r.ok && r.badge) {
      const tag = document.createElement('span');
      tag.className = `tag ${r.badge === 'declined' ? 'grey' : 'green'}`;
      tag.textContent = { accepted: 'Accepted', declined: 'Declined', interview: 'Interview ready' }[r.badge];
      form.replaceWith(tag);
    }
    if (form.closest('#invite-box')) {
      if (r.ok) { inviteButton.dataset.invited += ',' + body.get('job_id'); }
      form.closest('dialog').close();
    }
    showResult(r);
  });

  // ---------- lists: search while typing + load more ----------
  let listCall = 0;
  async function loadList(list, before = 0) {
    const call = ++listCall;
    const params = new URLSearchParams(location.search);
    const search = $('form[data-search]');
    if (search) { new FormData(search).forEach((v, k) => params.set(k, v)); }
    if (before) { params.set('before', before); }
    list.classList.add('busy');
    const r = await request('index.php?' + params);
    if (call !== listCall) { return; } // a newer search is already running
    list.classList.remove('busy');
    if (!r.ok) { return toast(r.message, 'error'); }
    if (before) { $('[data-more]', list)?.remove(); list.insertAdjacentHTML('beforeend', r.html); } else { list.innerHTML = r.html; }
    localTimes(list);
  }
  document.addEventListener('click', e => {
    const more = e.target.closest('[data-more]');
    if (more) { more.disabled = true; loadList(more.closest('[data-list]'), more.dataset.more); }
  });
  $$('form[data-search]').forEach(form => {
    let timer;
    const list = $('[data-list]');
    form.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => loadList(list), 400); });
    form.addEventListener('submit', e => { e.preventDefault(); clearTimeout(timer); loadList(list); });
  });

  // ---------- invite pop-up ----------
  let inviteButton = null;
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-invite]');
    if (!b) { return; }
    inviteButton = b;
    const box = $('#invite-box');
    $('[data-name]', box).textContent = b.dataset.name;
    const form = $('form', box);
    if (form) {
      const invited = b.dataset.invited.split(',');
      const options = $$('option', form);
      options.forEach(o => { o.disabled = invited.includes(o.value); });
      const free = options.find(o => !o.disabled);
      form.seeker_id.value = b.dataset.invite;
      form.job_id.value = (free || options[0]).value;
      $('[data-all-invited]', form).hidden = !!free;
      $('button:not([type=button])', form).disabled = !free;
    }
    box.showModal();
  });

  // ---------- notification switches ----------
  const switches = $('[data-switches]');
  if (switches) {
    const master = $('[data-key=all]', switches);
    const dim = () => switches.classList.toggle('off', !master.checked);
    dim();
    switches.addEventListener('change', async e => {
      const body = new FormData(switches);
      body.set('key', e.target.dataset.key);
      body.set('on', e.target.checked ? '1' : '0');
      const r = await request('index.php?page=notify-settings', { method: 'POST', body });
      if (!r.ok) { e.target.checked = !e.target.checked; }
      dim();
      showResult(r);
    });
  }

  // ---------- inputs ----------
  document.addEventListener('input', e => {
    const el = e.target;
    if ('money' in el.dataset) {
      const digits = el.value.replace(/\D/g, '').slice(0, 9);
      el.value = digits ? Number(digits).toLocaleString('en-US') : '';
    }
    if (el.matches('textarea[maxlength], input[maxlength="255"]')) {
      let note = el.parentElement.querySelector('[data-limit]');
      const full = el.value.length >= el.maxLength;
      if (full && !note) {
        note = document.createElement('span');
        note.className = 'error'; note.dataset.limit = ''; note.textContent = MSG.limit;
        el.after(note);
      } else if (!full) { note?.remove(); }
    }
  });
  const sizeText = n => n >= 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB';
  document.addEventListener('change', e => {
    const out = e.target.type === 'file' && e.target.parentElement.querySelector('[data-file-name]');
    const f = out && e.target.files[0];
    if (!f) { return; }
    if (f.size > 5 * 1048576 || !/\.pdf$/i.test(f.name)) {
      e.target.value = '';
      return toast(MSG.pdf, 'error');
    }
    out.textContent = `${f.name} (${sizeText(f.size)})`;
  });
  // Stop double submits on normal forms
  document.addEventListener('submit', e => {
    if (!e.defaultPrevented) { setTimeout(() => $$('button', e.target).forEach(b => { b.disabled = true; }), 0); }
  });
  window.addEventListener('pageshow', e => { if (e.persisted) { $$('button').forEach(b => { b.disabled = false; }); } });

  // ---------- square picture crop (C7) ----------
  const cropBox = $('#crop-box');
  const canvas = $('#crop-canvas');
  const ctx = canvas.getContext('2d');
  const zoom = $('#crop-zoom');
  let crop = null;
  function draw() {
    const s = crop.base * zoom.value;
    const w = crop.img.width * s, h = crop.img.height * s;
    crop.x = Math.min(0, Math.max(600 - w, crop.x));
    crop.y = Math.min(0, Math.max(600 - h, crop.y));
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, 600, 600);
    ctx.drawImage(crop.img, crop.x, crop.y, w, h);
  }
  document.addEventListener('change', e => {
    const input = e.target;
    if (!('crop' in input.dataset) || !input.files[0]) { return; }
    const file = input.files[0];
    const img = new Image();
    const fail = () => { input.value = ''; toast(MSG.image, 'error'); };
    if (!['image/jpeg', 'image/png'].includes(file.type)) { return fail(); }
    img.onerror = fail;
    img.onload = () => {
      const base = 600 / Math.min(img.width, img.height);
      crop = { img, input, base, x: (600 - img.width * base) / 2, y: (600 - img.height * base) / 2, last: 1, used: false };
      zoom.value = 1;
      draw();
      cropBox.showModal();
    };
    img.src = URL.createObjectURL(file);
  });
  zoom.addEventListener('input', () => { // keep the middle of the picture in place
    const k = zoom.value / crop.last;
    crop.x = 300 - (300 - crop.x) * k;
    crop.y = 300 - (300 - crop.y) * k;
    crop.last = zoom.value;
    draw();
  });
  canvas.addEventListener('pointerdown', e => { canvas.setPointerCapture(e.pointerId); });
  canvas.addEventListener('pointermove', e => {
    if (!canvas.hasPointerCapture(e.pointerId)) { return; }
    const k = 600 / canvas.clientWidth;
    crop.x += e.movementX * k;
    crop.y += e.movementY * k;
    draw();
  });
  $('#crop-use').addEventListener('click', () => {
    canvas.toBlob(blob => { // 600 x 600 JPEG is always far below 1 MB
      const files = new DataTransfer();
      files.items.add(new File([blob], 'picture.jpg', { type: 'image/jpeg' }));
      const { input } = crop;
      input.files = files.files;
      crop.used = true;
      const preview = input.parentElement.querySelector('[data-crop-preview]');
      if (preview) { preview.src = canvas.toDataURL('image/jpeg', .85); preview.hidden = false; }
      cropBox.close();
      if (input.dataset.crop === 'submit') { input.form.submit(); }
    }, 'image/jpeg', .88);
  });
  cropBox.addEventListener('close', () => { if (crop && !crop.used) { crop.input.value = ''; } });

  // ---------- map picker (B3, C3, G1) ----------
  $$('[data-map]').forEach(box => {
    const lat = $('[name=latitude]', box), lng = $('[name=longitude]', box);
    const address = $('[name=address]', box), places = $('.places', box), pinText = $('[data-pin-text]', box);
    L.Icon.Default.imagePath = 'assets/vendor/leaflet/images/';
    const has = lat.value !== '' && lng.value !== '';
    const map = L.map($('.map', box)).setView(has ? [lat.value, lng.value] : [22.5, 79], has ? 13 : 4);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap contributors' }).addTo(map);
    let marker = null;

    function pin(point, zoomTo) {
      const p = L.latLng(point).wrap();
      lat.value = p.lat.toFixed(7);
      lng.value = p.lng.toFixed(7);
      if (!marker) {
        marker = L.marker(p, { draggable: true, alt: 'Chosen place' }).addTo(map);
        marker.on('dragend', () => pin(marker.getLatLng()));
      }
      marker.setLatLng(p);
      if (zoomTo) { map.setView(p, zoomTo); }
      pinText.textContent = `Pinned at ${p.lat.toFixed(4)}, ${p.lng.toFixed(4)}`;
    }
    pinText.textContent = 'Click the map to place the pin';
    if (has) { pin([lat.value, lng.value]); }
    map.on('click', e => pin(e.latlng));

    async function find() {
      const q = address.value.trim();
      if (!q) { return address.focus(); }
      places.hidden = false;
      places.innerHTML = '<li>Searching...</li>';
      let found = null;
      try {
        found = await (await fetch('https://nominatim.openstreetmap.org/search?format=json&limit=5&q=' + encodeURIComponent(q))).json();
      } catch { /* offline: handled below */ }
      places.innerHTML = '';
      if (!found?.length) {
        const li = document.createElement('li');
        li.textContent = found ? 'No place found. Click the map to pin it yourself.' : 'Address search is not available. Click the map to pin the place.';
        return places.append(li);
      }
      found.forEach(f => {
        const li = document.createElement('li'), b = document.createElement('button');
        b.type = 'button';
        b.textContent = f.display_name;
        b.onclick = () => { address.value = f.display_name; pin([+f.lat, +f.lon], 15); places.hidden = true; };
        li.append(b);
        places.append(li);
      });
    }
    $('[data-find]', box).addEventListener('click', find);
    address.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); find(); } });
    $('[data-locate]', box).addEventListener('click', () => {
      if (!navigator.geolocation) { return toast('Location is not available in this browser.', 'error'); }
      navigator.geolocation.getCurrentPosition(p => pin([p.coords.latitude, p.coords.longitude], 15),
        () => toast('We could not read your location. Pin it on the map instead.', 'error'));
    });
  });
})();
