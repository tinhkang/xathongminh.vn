/* Xã Thông Minh — tiện ích trang công khai */
(function () {
  var norm = function (s) { return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd'); };

  // Menu điện thoại
  var menu = document.querySelector('.menu'), links = document.getElementById('links');
  if (menu && links) {
    menu.addEventListener('click', function () { var o = links.classList.toggle('open'); menu.setAttribute('aria-expanded', o ? 'true' : 'false'); });
    links.addEventListener('click', function (e) { if (e.target.closest('a')) { links.classList.remove('open'); menu.setAttribute('aria-expanded', 'false'); } });
  }

  // Tìm thôn
  var q = document.getElementById('tim-thon');
  if (q) {
    var cards = document.querySelectorAll('#ds-thon .village-card'), empty = document.getElementById('thon-empty');
    q.addEventListener('input', function () {
      var k = norm(q.value).trim(), n = 0;
      cards.forEach(function (c) { var ok = norm(c.getAttribute('data-name')).indexOf(k) !== -1; c.hidden = !ok; if (ok) n++; });
      if (empty) empty.hidden = n !== 0;
    });
  }

  // Danh bạ đầy đủ: tìm + lọc theo khối
  var root = document.getElementById('danh-ba');
  if (root) {
    var box = root.querySelector('.hsd-all'), dq = root.querySelector('#hsd-q'), chips = root.querySelectorAll('.hsd-chips button'),
      rows = root.querySelectorAll('.hsd-list li'), emp = root.querySelector('#hsd-empty'), g = 'all';
    if (dq) {
      var run = function () {
        var k = norm(dq.value).trim(), c = 0;
        rows.forEach(function (r) { var ok = (g === 'all' || r.getAttribute('data-g') === g) && norm(r.getAttribute('data-s')).indexOf(k) !== -1; r.hidden = !ok; if (ok) c++; });
        if (emp) emp.hidden = c !== 0;
      };
      dq.addEventListener('input', run);
      chips.forEach(function (b) {
        b.addEventListener('click', function () {
          g = b.getAttribute('data-g');
          chips.forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
          run();
        });
      });
      if (location.hash === '#danh-ba-day-du' && box) box.open = true;
    }
  }

  // Xem ảnh phóng to: <div data-gallery><a href="ảnh" data-cap="chú thích">…</a></div>
  document.querySelectorAll('[data-gallery]').forEach(function (g) {
    var items = Array.prototype.slice.call(g.querySelectorAll('a[href]'));
    items.forEach(function (a, i) {
      a.addEventListener('click', function (e) {
        if (e.ctrlKey || e.metaKey) return;
        e.preventDefault();
        var idx = i, prevFocus = document.activeElement;
        var box = document.createElement('div');
        box.className = 'lightbox'; box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true');
        box.innerHTML = '<img alt=""><p></p><button type="button" class="lb-x" aria-label="Đóng">✕</button>' + (items.length > 1 ? '<button type="button" class="lb-p" aria-label="Ảnh trước">‹</button><button type="button" class="lb-n" aria-label="Ảnh sau">›</button>' : '');
        var img = box.querySelector('img'), cap = box.querySelector('p');
        var show = function () { img.src = items[idx].getAttribute('href'); var c = items[idx].getAttribute('data-cap') || ''; cap.textContent = c; img.alt = c; };
        var close = function () { box.remove(); document.removeEventListener('keydown', key); if (prevFocus) prevFocus.focus(); };
        var go = function (d) { idx = (idx + d + items.length) % items.length; show(); };
        var key = function (ev) { if (ev.key === 'Escape') close(); if (ev.key === 'ArrowLeft') go(-1); if (ev.key === 'ArrowRight') go(1); };
        box.addEventListener('click', function (ev) { if (ev.target === box || ev.target.classList.contains('lb-x')) close(); if (ev.target.classList.contains('lb-p')) go(-1); if (ev.target.classList.contains('lb-n')) go(1); });
        document.addEventListener('keydown', key);
        document.body.appendChild(box); show(); box.querySelector('.lb-x').focus();
      });
    });
  });
  // Trợ lý ảo: chỉ tải khung chatbot khi người dân bấm mở
  var fab = document.getElementById('bot-fab'), panel = document.getElementById('bot-panel');
  if (fab && panel) {
    var toggle = function (open) {
      panel.hidden = !open; fab.setAttribute('aria-expanded', open ? 'true' : 'false');
      var fr = panel.querySelector('iframe');
      if (open && fr && !fr.getAttribute('src')) fr.setAttribute('src', fr.getAttribute('data-src'));
    };
    fab.addEventListener('click', function () { toggle(panel.hidden); });
    document.getElementById('bot-close').addEventListener('click', function () { toggle(false); fab.focus(); });
  }
})();
