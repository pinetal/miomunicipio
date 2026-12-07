/* miomunicipio – script dell'interfaccia (nessuna dipendenza oltre a Leaflet per le mappe) */
(function () {
  'use strict';
  var MM = window.MM || { map: {} };

  document.addEventListener('DOMContentLoaded', function () {
    // Menu su mobile
    var toggle = document.querySelector('.nav-toggle');
    if (toggle) {
      toggle.addEventListener('click', function () {
        var open = document.body.classList.toggle('nav-open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }

    // Conferma prima di azioni importanti
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
      f.addEventListener('submit', function (ev) {
        if (!window.confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
      });
    });

    // Copia testo negli appunti
    document.querySelectorAll('[data-copy]').forEach(function (b) {
      b.addEventListener('click', function () {
        var el = document.querySelector(b.getAttribute('data-copy'));
        if (!el) return;
        var done = function () { var t = b.textContent; b.textContent = 'Copiato ✓'; setTimeout(function () { b.textContent = t; }, 2000); };
        if (navigator.clipboard) {
          navigator.clipboard.writeText(el.innerText).then(done);
        } else {
          var r = document.createRange(); r.selectNodeContents(el);
          var s = window.getSelection(); s.removeAllRanges(); s.addRange(r);
          document.execCommand('copy'); done();
        }
      });
    });

    initMaps();
    initFoia();
    initPetition();
    initFoiaMulti();
  });

  /* ---------- Mappe ---------- */

  var colors = { grey: '#64748b', blue: '#1d6fa5', amber: '#c27c0e', purple: '#7c3aed', green: '#15803d', red: '#b91c1c' };

  function baseMap(el, opts) {
    var map = L.map(el, Object.assign({ scrollWheelZoom: false }, opts || {}))
      .setView([MM.map.lat, MM.map.lng], MM.map.zoom);
    L.tileLayer(MM.map.tiles, { maxZoom: 19, attribution: MM.map.attribution }).addTo(map);
    return map;
  }

  function dot(color) {
    return L.divIcon({
      className: 'mm-dot',
      html: '<span style="background:' + (colors[color] || colors.grey) + '"></span>',
      iconSize: [18, 18], iconAnchor: [9, 9]
    });
  }

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function initMaps() {
    if (typeof L === 'undefined') return;

    // Mappe con l'elenco delle segnalazioni
    document.querySelectorAll('[data-map-points]').forEach(function (el) {
      var map = baseMap(el);
      fetch(el.getAttribute('data-map-points'), { headers: { Accept: 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (pts) {
          if (!pts.length) return;
          var bounds = [];
          pts.forEach(function (p) {
            L.marker([p.lat, p.lng], { icon: dot(p.color), title: p.title }).addTo(map)
              .bindPopup('<strong>' + escapeHtml(p.icon || '') + ' ' + escapeHtml(p.title) + '</strong><br>'
                + escapeHtml(p.status_label) + '<br><a href="' + escapeHtml(p.url) + '">Apri la scheda</a>');
            bounds.push([p.lat, p.lng]);
          });
          map.fitBounds(bounds, { padding: [30, 30], maxZoom: 16 });
        })
        .catch(function () { /* la mappa resta centrata sulla posizione predefinita */ });
    });

    // Mappa di una singola segnalazione
    document.querySelectorAll('[data-point]').forEach(function (el) {
      var p = el.getAttribute('data-point').split(',').map(Number);
      var map = baseMap(el, { zoomControl: true });
      map.setView(p, 17);
      L.marker(p).addTo(map);
    });

    // Selezione del punto nel modulo di segnalazione
    var picker = document.querySelector('[data-picker]');
    if (picker) {
      var form = picker.closest('form');
      var lat = form.querySelector('[name=lat]');
      var lng = form.querySelector('[name=lng]');
      var addr = form.querySelector('[name=address]');
      var map = baseMap(picker, { scrollWheelZoom: true });
      var marker = null;
      var place = function (ll, zoom) {
        if (marker) marker.setLatLng(ll); else {
          marker = L.marker(ll, { draggable: true }).addTo(map);
          marker.on('dragend', function () { place(marker.getLatLng()); });
        }
        lat.value = ll.lat.toFixed(6);
        lng.value = ll.lng.toFixed(6);
        if (zoom) map.setView(ll, zoom);
        reverseGeocode(ll);
      };
      var reverseGeocode = function (ll) {
        if (!addr || addr.dataset.touched) return;
        fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=18&accept-language=it&lat=' + ll.lat + '&lon=' + ll.lng)
          .then(function (r) { return r.json(); })
          .then(function (d) {
            if (!d || !d.address || addr.dataset.touched) return;
            var a = d.address;
            var parts = [a.road || a.pedestrian || a.square || '', a.house_number || ''].join(' ').trim();
            var town = a.city || a.town || a.village || '';
            addr.value = [parts, town].filter(Boolean).join(', ');
          }).catch(function () {});
      };
      if (addr) addr.addEventListener('input', function () { addr.dataset.touched = '1'; });
      if (lat.value && lng.value) place(L.latLng(+lat.value, +lng.value), 17);
      map.on('click', function (ev) { place(ev.latlng); });
      var btn = form.querySelector('[data-locate]');
      if (btn) {
        if (!navigator.geolocation) btn.hidden = true;
        btn.addEventListener('click', function () {
          btn.disabled = true; btn.textContent = 'Ricerca posizione…';
          navigator.geolocation.getCurrentPosition(function (pos) {
            place(L.latLng(pos.coords.latitude, pos.coords.longitude), 18);
            btn.disabled = false; btn.textContent = '📍 Usa la mia posizione';
          }, function () {
            btn.disabled = false; btn.textContent = '📍 Posizione non disponibile: tocca la mappa';
          }, { enableHighAccuracy: true, timeout: 10000 });
        });
      }
      form.addEventListener('submit', function (ev) {
        if (!lat.value) { ev.preventDefault(); alert('Indica il punto sulla mappa.'); picker.scrollIntoView({ behavior: 'smooth' }); }
      });
    }
  }

  /* ---------- Petizioni formali ---------- */

  function initPetition() {
    var box = document.querySelector('[data-petition-box]');
    if (!box) return;
    var sel = box.closest('form').querySelector('[name=comune_id]');
    var sync = function () {
      var o = sel.options[sel.selectedIndex];
      var rif = o && o.getAttribute('data-statuto');
      box.hidden = !rif;
      if (!rif) { box.querySelector('[value=proposta]').checked = true; return; }
      box.querySelector('[data-petition-rif]').textContent = rif;
      var f = +o.getAttribute('data-firme'), g = +o.getAttribute('data-giorni');
      box.querySelector('[data-petition-info]').textContent =
        (f ? 'Servono ' + f + ' firme. ' : '') + (g ? 'Il Comune deve rispondere entro ' + g + ' giorni dalla consegna.' : '');
    };
    sel.addEventListener('change', sync); sync();
  }

  /* ---------- FOIA multipla ---------- */

  function initFoiaMulti() {
    var toggle = document.querySelector('[data-foia-multi]');
    if (!toggle) return;
    var single = document.querySelector('[data-foia-single]');
    var multi = document.querySelector('[data-foia-multibox]');
    var sync = function () {
      multi.hidden = !toggle.checked;
      single.hidden = toggle.checked;
    };
    toggle.addEventListener('change', sync); sync();
    var all = document.querySelector('[data-foia-all]');
    if (all) all.addEventListener('change', function () {
      multi.querySelectorAll('input[name="comuni[]"]').forEach(function (c) { c.checked = all.checked; });
    });
  }

  /* ---------- Modulo FOIA ---------- */

  function initFoia() {
    var sel = document.querySelector('[data-foia-comune]');
    var enteBox = document.querySelector('[data-foia-ente]');
    if (sel && enteBox) {
      var sync = function () { enteBox.hidden = sel.value !== ''; };
      sel.addEventListener('change', sync); sync();
    }
    var ai = document.querySelector('[data-foia-ai]');
    if (!ai) return;
    var status = document.querySelector('[data-foia-ai-status]');
    var form = ai.closest('form');
    ai.addEventListener('click', function () {
      var need = document.getElementById('foia-need').value.trim();
      if (need.length < 15) { status.textContent = 'Scrivi qualche parola in più su cosa vuoi sapere.'; return; }
      var ente = sel && sel.value ? sel.options[sel.selectedIndex].text : (form.querySelector('[name=ente]').value || 'Comune');
      var body = new FormData();
      body.append('_csrf', form.querySelector('[name=_csrf]').value);
      body.append('need', need);
      body.append('ente', ente);
      ai.disabled = true; status.textContent = 'Sto scrivendo la richiesta…';
      fetch(ai.getAttribute('data-url'), { method: 'POST', body: body, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (d.error) { status.textContent = d.error; return; }
          form.querySelector('[name=subject]').value = d.subject;
          form.querySelector('[name=body]').value = d.items;
          status.textContent = 'Fatto: rileggi oggetto ed elenco e correggili se serve.';
        })
        .catch(function () { status.textContent = 'Assistente non raggiungibile: scrivi la richiesta a mano.'; })
        .finally(function () { ai.disabled = false; });
    });
  }
})();
