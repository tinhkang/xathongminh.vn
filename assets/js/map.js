/* Xã Thông Minh — bản đồ (Leaflet). Nguồn ô bản đồ lấy từ window.XTM_MAP (config.php). */
(function () {
  var VN = [16.2, 106.3];
  var COLORS = { thon: '#7b4a12', diem_den: '#b12a32', ocop: '#b45f06', du_an: '#0068df', co_so: '#2e7d32' };
  var LABELS = { thon: 'Thôn, tổ dân phố', diem_den: 'Nét riêng – điểm đến', ocop: 'Sản phẩm OCOP', du_an: 'Dự án – công trình', co_so: 'Cơ sở – thiết chế' };

  function base(el, center) {
    var cfg = window.XTM_MAP || {};
    var map = L.map(el, { scrollWheelZoom: false, tap: true });
    L.tileLayer(cfg.tile || 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: cfg.maxZoom || 19, attribution: cfg.attr || '&copy; OpenStreetMap' }).addTo(map);
    if (center) map.setView([center[0], center[1]], center[2] || 14); else map.setView(VN, 5);
    map.on('focus', function () { map.scrollWheelZoom.enable(); });
    map.on('blur', function () { map.scrollWheelZoom.disable(); });
    return map;
  }

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  function dot(loai) {
    var c = COLORS[loai] || '#24313a';
    return L.divIcon({ className: 'xtm-pin', html: '<span style="background:' + c + '"></span>', iconSize: [22, 22], iconAnchor: [11, 11], popupAnchor: [0, -10] });
  }

  /** Bản đồ xem: el, danh sách điểm {loai, ten, mo_ta, lat, lng, url, anh}, tâm [lat,lng,zoom] hoặc null, tùy chọn {legend:true} */
  function view(el, points, center, opts) {
    if (!el || !window.L) return null;
    opts = opts || {};
    var map = base(el, center);
    var groups = {}, all = [];
    points.forEach(function (p) {
      if (!groups[p.loai]) groups[p.loai] = L.layerGroup().addTo(map);
      var html = '<div class="xtm-pop">' + (p.anh ? '<img src="' + esc(p.anh) + '" alt="">' : '') + '<small>' + esc(p.phan_loai || LABELS[p.loai] || '') + '</small><b>' + esc(p.ten) + '</b>' + (p.mo_ta ? '<p>' + esc(p.mo_ta) + '</p>' : '') + (p.url ? '<a href="' + esc(p.url) + '">Xem chi tiết »</a>' : '') + '</div>';
      var m = L.marker([p.lat, p.lng], { icon: dot(p.loai), title: p.ten, alt: p.ten }).bindPopup(html, { maxWidth: 260 });
      m.addTo(groups[p.loai]);
      all.push([p.lat, p.lng]);
    });
    if (!center && all.length) {
      if (all.length === 1) map.setView(all[0], 15); else map.fitBounds(all, { padding: [30, 30], maxZoom: 16 });
    }
    if (opts.legend && Object.keys(groups).length) {
      var overlays = {};
      Object.keys(groups).forEach(function (k) { overlays['<span class="xtm-leg" style="background:' + (COLORS[k] || '#333') + '"></span>' + esc(LABELS[k] || k)] = groups[k]; });
      L.control.layers(null, overlays, { collapsed: window.innerWidth < 700 }).addTo(map);
    }
    el._xtmMap = map;
    return map;
  }

  /** Bộ chọn tọa độ: bấm lên bản đồ hoặc kéo ghim để điền vào 2 ô vĩ độ/kinh độ. */
  function picker(el, latInput, lngInput, center) {
    if (!el || !window.L) return null;
    var parse = function (v) { v = String(v || '').trim().replace(',', '.'); var n = parseFloat(v); return isNaN(n) ? null : n; };
    var lat = parse(latInput.value), lng = parse(lngInput.value);
    var map = base(el, lat !== null && lng !== null ? [lat, lng, 16] : center);
    var marker = null;
    var set = function (ll, pan) {
      if (!marker) { marker = L.marker(ll, { draggable: true }).addTo(map); marker.on('dragend', function () { set(marker.getLatLng(), false); }); }
      else marker.setLatLng(ll);
      latInput.value = ll.lat.toFixed(6); lngInput.value = ll.lng.toFixed(6);
      latInput.dispatchEvent(new Event('input', { bubbles: true }));
      if (pan) map.panTo(ll);
    };
    if (lat !== null && lng !== null) set(L.latLng(lat, lng), false);
    map.on('click', function (e) { set(e.latlng, false); });
    var sync = function () { var a = parse(latInput.value), b = parse(lngInput.value); if (a !== null && b !== null && Math.abs(a) <= 90 && Math.abs(b) <= 180) set(L.latLng(a, b), true); };
    latInput.addEventListener('change', sync); lngInput.addEventListener('change', sync);
    el._xtmMap = map;
    return map;
  }

  window.XTMMap = { view: view, picker: picker };

  // Tự khởi tạo: <div data-map-view data-points='[...]' data-center='[lat,lng,zoom]'> và <div data-map-picker data-lat="#id" data-lng="#id">
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-map-view]').forEach(function (el) {
      var pts = []; try { pts = JSON.parse(el.getAttribute('data-points') || '[]'); } catch (e) {}
      var c = null; try { c = JSON.parse(el.getAttribute('data-center') || 'null'); } catch (e) {}
      view(el, pts, c, { legend: el.hasAttribute('data-legend') });
    });
    document.querySelectorAll('[data-map-picker]').forEach(function (el) {
      var la = document.querySelector(el.getAttribute('data-lat')), ln = document.querySelector(el.getAttribute('data-lng'));
      var c = null; try { c = JSON.parse(el.getAttribute('data-center') || 'null'); } catch (e) {}
      if (la && ln) picker(el, la, ln, c);
    });
  });
})();
