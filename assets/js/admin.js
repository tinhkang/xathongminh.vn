/* Xã Thông Minh — tiện ích giao diện quản trị */
(function () {
  var side = document.getElementById('adm-side');
  var burger = document.querySelector('.adm-burger');
  if (side && burger) {
    var shade = document.createElement('div');
    shade.className = 'side-shade';
    document.body.appendChild(shade);
    var toggle = function (open) {
      side.classList.toggle('open', open);
      shade.classList.toggle('on', open);
      burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    burger.addEventListener('click', function () { toggle(!side.classList.contains('open')); });
    shade.addEventListener('click', function () { toggle(false); });
  }

  // Xác nhận trước khi thực hiện thao tác quan trọng: <button data-confirm="...">
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-confirm]');
    if (b && !window.confirm(b.getAttribute('data-confirm'))) { e.preventDefault(); e.stopPropagation(); }
  }, true);

  // Đóng menu tài khoản khi bấm ra ngoài
  document.addEventListener('click', function (e) {
    document.querySelectorAll('details.adm-menu[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
  });

  // Lọc nhanh bảng: <input data-filter="#id-bang">
  document.querySelectorAll('[data-filter]').forEach(function (inp) {
    var table = document.querySelector(inp.getAttribute('data-filter'));
    if (!table) return;
    var norm = function (s) { return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd'); };
    inp.addEventListener('input', function () {
      var k = norm(inp.value).trim();
      table.querySelectorAll('tbody tr').forEach(function (tr) { tr.hidden = k !== '' && norm(tr.textContent).indexOf(k) === -1; });
    });
  });

  // Cảnh báo rời trang khi biểu mẫu số liệu có thay đổi chưa lưu
  var dirtyForm = document.querySelector('form[data-dirty-guard]');
  if (dirtyForm) {
    var dirty = false;
    dirtyForm.addEventListener('input', function () { dirty = true; });
    dirtyForm.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  }

  // Tự tính tỷ lệ cơ cấu đất: các ô có data-land
  var lands = document.querySelectorAll('input[data-land]');
  if (lands.length) {
    var parse = function (s) {
      s = (s || '').replace(/\s/g, '');
      if (/^\d{1,3}(\.\d{3})+(,\d+)?$/.test(s)) s = s.replace(/\./g, '').replace(',', '.');
      else s = s.replace(',', '.');
      var v = parseFloat(s); return isNaN(v) ? 0 : v;
    };
    var calc = function () {
      var total = 0;
      lands.forEach(function (i) { total += parse(i.value); });
      lands.forEach(function (i) {
        var out = document.getElementById(i.id + '-pct');
        if (out) out.textContent = total > 0 && i.value.trim() !== '' ? 'Chiếm ' + (parse(i.value) / total * 100).toFixed(1).replace('.', ',') + '% tổng diện tích 3 loại đất' : '';
      });
    };
    lands.forEach(function (i) { i.addEventListener('input', calc); });
    calc();
  }

  // Sao chép nội dung: <button data-copy="#id">
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var el = document.querySelector(b.getAttribute('data-copy'));
      if (!el) return;
      var text = el.innerText;
      var done = function () { var t = b.textContent; b.textContent = 'Đã sao chép'; setTimeout(function () { b.textContent = t; }, 1600); };
      if (navigator.clipboard) navigator.clipboard.writeText(text).then(done); else { var r = document.createRange(); r.selectNode(el); getSelection().removeAllRanges(); getSelection().addRange(r); document.execCommand('copy'); done(); }
    });
  });

  // Chọn tất cả: <input type=checkbox data-check-all="name">
  document.querySelectorAll('[data-check-all]').forEach(function (all) {
    all.addEventListener('change', function () {
      document.querySelectorAll('input[name="' + all.getAttribute('data-check-all') + '"]').forEach(function (c) { if (!c.closest('tr') || !c.closest('tr').hidden) c.checked = all.checked; });
    });
  });

  // Điền giá trị gợi ý: <button data-fill="#id" data-value="...">
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-fill]');
    if (!b) return;
    var el = document.querySelector(b.getAttribute('data-fill'));
    if (el && !el.readOnly) { el.value = b.getAttribute('data-value'); el.dispatchEvent(new Event('input', { bubbles: true })); el.focus(); }
  });
  // Xem trước ảnh trước khi tải lên: <input type="file" data-preview="#id">
  document.querySelectorAll('input[type=file][data-preview]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var box = document.querySelector(inp.getAttribute('data-preview'));
      if (!box) return;
      box.innerHTML = '';
      Array.prototype.slice.call(inp.files || [], 0, 20).forEach(function (f) {
        if (!/^image\//.test(f.type)) return;
        var img = document.createElement('img'); img.src = URL.createObjectURL(f); img.alt = ''; box.appendChild(img);
      });
    });
  });
})();
