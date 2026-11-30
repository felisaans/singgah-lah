/* Singgah Lah: klien API. Mendefinisikan window.SLAPP dengan nama metode dan bentuk hasil yang dipakai ui.js.
   Semua data akun dan ulasan ada di server (sesi + CSRF). Teks pengguna tidak pernah disisipkan sebagai HTML di sini. */
(function () {
  var BOOT = window.SL_BOOT || { routes: { etape: {} }, user: null, mine: null };
  var R = BOOT.routes || {};
  var P = (R.home || '/').replace(/\/$/, '');
  var NAMES = { medan: 'Medan', lawang: 'Bukit Lawang', karo: 'Tanah Karo', toba: 'Danau Toba', nias: 'Nias' };
  var ETAPES = Object.keys(NAMES).map(function (s) { return { slug: s, name: NAMES[s], page: (R.etape || {})[s] || (P + '/etape/' + s) }; });

  var state = { user: BOOT.user || null, mine: {} };
  if (BOOT.mine && document.body && document.body.dataset.etape) state.mine[document.body.dataset.etape] = BOOT.mine;

  function meta() { return document.querySelector('meta[name="csrf-token"]'); }
  function setCsrf(t) { var m = meta(); if (t && m) m.setAttribute('content', t); }

  /* Galat selalu berbentuk {status, message, errors} (sama dengan kontrak lama) */
  function call(method, url, body, isForm) {
    var m = meta(), h = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': m ? m.getAttribute('content') : '' };
    var opt = { method: method, headers: h, credentials: 'same-origin' };
    if (body != null) { if (isForm) opt.body = body; else { h['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); } }
    return fetch(url, opt).then(function (res) {
      return res.text().then(function (t) {
        var j = null; try { j = t ? JSON.parse(t) : null; } catch (e) { j = null; }
        if (res.ok) return j || {};
        var errs = j && j.errors && !Array.isArray(j.errors) ? j.errors : {};
        return Promise.reject({ status: res.status, message: (j && j.message) || '', errors: errs });
      });
    }, function () { return Promise.reject({ status: 0, message: 'network', errors: {} }); });
  }

  function toBlob(u) {
    var m = /^data:([^;]+);base64,(.*)$/.exec(u || ''); if (!m) return null;
    var b = atob(m[2]), a = new Uint8Array(b.length); for (var i = 0; i < b.length; i++) a[i] = b.charCodeAt(i);
    return new Blob([a], { type: m[1] });
  }
  function setUser(d) { setCsrf(d.csrf); state.user = d.user || null; return state.user; }
  function validSlug(s) { return !!NAMES[s]; }
  function etapeUrl(slug) { return (R.etape && R.etape[slug]) || (P + '/etape/' + slug); }

  var SLAPP = {
    ETAPES: ETAPES,
    ready: Promise.resolve(),
    safeNext: function (n) { var m = /^\/etape\/(medan|lawang|karo|toba|nias)(#ulasan)?$/.exec(typeof n === 'string' ? n : ''); return m ? n : (R.home || '/'); },
    me: function () { return state.user; },
    myReview: function (slug) { return state.mine[slug] || null; },
    register: function (d) { return call('POST', P + '/register', { name: d.name, email: d.email, password: d.password }).then(setUser); },
    login: function (d) { return call('POST', P + '/login', { email: d.email, password: d.password }).then(setUser); },
    logout: function () { return call('POST', P + '/logout').then(function (d) { setCsrf(d.csrf); state.user = null; state.mine = {}; }); },
    updateName: function (name) { return call('PUT', P + '/akun', { name: name }).then(function (d) { state.user = d.user; return d.user; }); },
    changePassword: function (oldPw, newPw) { return call('PUT', P + '/akun/password', { old: oldPw, password: newPw }).then(function (d) { setCsrf(d.csrf); return true; }); },
    reviews: function (slug, page) {
      if (!validSlug(slug)) return Promise.reject({ status: 404, message: '', errors: {} });
      return call('GET', etapeUrl(slug) + '/reviews?page=' + (page || 1)).then(function (d) { state.mine[slug] = d.mine || null; return d; });
    },
    saveReview: function (slug, d) {
      if (!validSlug(slug)) return Promise.reject({ status: 404, message: '', errors: {} });
      var f = new FormData();
      f.append('rating', d.rating == null ? '' : d.rating); f.append('comment', d.comment || '');
      (d.photos || []).forEach(function (u, i) { var b = toBlob(u); if (b) f.append('photos[]', b, 'foto' + i + '.jpg'); });
      (d.removePhotos || []).forEach(function (id) { f.append('remove_photos[]', id); });
      return call('POST', etapeUrl(slug) + '/review', f, true).then(function (res) { state.mine[slug] = res.review; return res; });
    },
    adminReviews: function (f) {
      f = f || {}; var q = []; if (f.etape) q.push('etape=' + encodeURIComponent(f.etape)); if (f.hidden) q.push('hidden=1');
      return call('GET', (R.admin || (P + '/admin')) + '/reviews' + (q.length ? '?' + q.join('&') : ''));
    },
    adminToggle: function (id) { return call('PATCH', (R.admin || (P + '/admin')) + '/reviews/' + id).then(function () { return true; }); },
    adminDeletePhoto: function (id) { return call('DELETE', (R.admin || (P + '/admin')) + '/review-photos/' + id).then(function () { return true; }); }
  };
  window.SLAPP = SLAPP;
})();
