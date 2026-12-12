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
})();
