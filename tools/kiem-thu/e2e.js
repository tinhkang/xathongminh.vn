/* Kiểm thử toàn luồng Xã Thông Minh trên trình duyệt thật.
 * Chạy: node tools/kiem-thu/e2e.js  (máy chủ thử: php -S 0.0.0.0:8080 tools/dev-router.php, config BASE_DOMAIN=localhost, SUBDOMAIN_MODE=true)
 */
const path = require('path');
const fs = require('fs');
const { execSync } = require('child_process');
const { chromium } = require(process.env.PW_PATH || 'playwright');

const ROOT = 'http://localhost:8080';
const XA = (slug) => `http://${slug}.localhost:8080`;
const OUT = path.join(__dirname, 'ket-qua');
fs.mkdirSync(OUT, { recursive: true });
const ADMIN = { user: 'quantri', pass: process.env.ADMIN_PASS || 'Admin2026x' };

let pass = 0, fail = 0;
const results = [];
function check(name, cond, extra) {
  if (cond) { pass++; results.push('✓ ' + name); }
  else { fail++; results.push('✗ ' + name + (extra ? ' — ' + extra : '')); }
}
async function shot(page, name) { await page.screenshot({ path: path.join(OUT, name + '.png'), fullPage: true }); }
async function login(page, base, user, pw) {
  await page.goto(base + '/dang-nhap');
  await page.fill('input[name=ten_dang_nhap]', user);
  await page.fill('input[name=mat_khau]', pw);
  await Promise.all([page.waitForLoadState('load'), page.click('button[type=submit]')]);
}
async function changePw(page, oldPw, newPw) {
  await page.fill('input[name=mat_khau_cu]', oldPw);
  await page.fill('input[name=mat_khau_moi]', newPw);
  await page.fill('input[name=mat_khau_moi2]', newPw);
  await Promise.all([page.waitForLoadState('load'), page.click('.adm-content form button[type=submit]')]);
}
async function secrets(page) { return page.$$eval('.secret', (els) => els.map((e) => e.textContent.trim())); }
function sql(q) { return execSync(`mysql --default-character-set=utf8mb4 -uroot xtm -N -e "${q.replace(/"/g, '\\"')}"`).toString().trim(); }

(async () => {
  const browser = await chromium.launch({ executablePath: process.env.CHROME || '/usr/bin/google-chrome', args: ['--no-sandbox'] });
  const ctx = await browser.newContext({ acceptDownloads: true, viewport: { width: 1360, height: 900 } });
  const page = await ctx.newPage();
  page.on('dialog', (d) => d.accept());
  const errors = [];
  page.on('pageerror', (e) => errors.push(e.message));

  /* ===== 1. Nền tảng ===== */
  await page.goto(ROOT + '/');
  check('Trang chủ nền tảng hiển thị', (await page.title()).includes('Xã Thông Minh'));
  await page.fill('#q', 'Thạch Hà');
  await page.waitForSelector('.pf-r', { timeout: 5000 });
  check('Tìm xã trên trang chủ trả kết quả', (await page.textContent('#kq')).includes('Xã Thạch Hà'));
  await shot(page, '01-nen-tang-trang-chu');

  // Đăng ký tham gia (Cẩm Bình)
  await page.goto(ROOT + '/dang-ky');
  await page.selectOption('#dk-tinh', '42');
  await page.waitForFunction(() => document.querySelector('#dk-xa').options.length > 10);
  await page.selectOption('#dk-xa', '18685');
  await page.fill('input[name=ho_ten]', 'Trần Thị Đầu Mối');
  await page.fill('input[name=dien_thoai]', '0912 000 111');
  await page.click('button[type=submit]');
  check('Gửi đăng ký tham gia thành công', (await page.textContent('body')).includes('Đã nhận đăng ký'));

  await login(page, ROOT, ADMIN.user, ADMIN.pass);
  check('Quản trị nền tảng đăng nhập được', page.url().endsWith('/quan-tri'));
  await page.goto(ROOT + '/quan-tri/xa?tao=1&tinh=42&ma=18562');
  check('Gợi ý tên miền con thachha', (await page.inputValue('input[name=slug]')) === 'thachha');
  await page.fill('input[name=ho_ten]', 'Nguyễn Văn Quản Trị');
  await Promise.all([page.waitForLoadState('load'), page.click('form:has(input[name=hanh_dong][value=tao]) button[type=submit]')]);
  let s = await secrets(page);
  check('Khởi tạo xã Thạch Hà, cấp tài khoản', s.length === 2 && s[0] === 'thachha.quantri', s.join(','));
  const xaUser = s[0], xaTmp = s[1];
  // Khởi tạo Cẩm Bình từ đăng ký
  await page.goto(ROOT + '/quan-tri/dang-ky');
  check('Danh sách đăng ký có Cẩm Bình', (await page.textContent('body')).includes('Xã Cẩm Bình'));
  await Promise.all([page.waitForLoadState('load'), page.click('a.btn-primary:has-text("Khởi tạo")')]);
  check('Form khởi tạo điền sẵn từ đăng ký', (await page.inputValue('input[name=ho_ten]')) === 'Trần Thị Đầu Mối');
  await Promise.all([page.waitForLoadState('load'), page.click('form:has(input[name=hanh_dong][value=tao]) button[type=submit]')]);
  const cb = await secrets(page);
  check('Khởi tạo Cẩm Bình từ đăng ký', cb[0] === 'cambinh.quantri');
  check('Đăng ký được đánh dấu đã khởi tạo', sql("SELECT trang_thai FROM xtm_dang_ky ORDER BY id DESC LIMIT 1") === '1');

  /* ===== 2. Xã Thạch Hà: thiết lập ===== */
  const X = XA('thachha');
  const p2 = await ctx.newPage(); p2.on('dialog', (d) => d.accept()); p2.on('pageerror', (e) => errors.push(e.message));
  await login(p2, X, xaUser, xaTmp);
  check('Lần đầu bị yêu cầu đổi mật khẩu', p2.url().includes('/quan-tri/mat-khau'));
  await changePw(p2, xaTmp, 'ThachHa2026');
  check('Đổi mật khẩu xong về tổng quan', p2.url().endsWith('/quan-tri'));
  check('Tổng quan có checklist bắt đầu', (await p2.textContent('body')).includes('Bắt đầu sử dụng'));

  await p2.goto(X + '/quan-tri/thon');
  await p2.fill('textarea[name=ten]', 'Thôn Hồng Phú\nThôn Nam Phố\nThôn Trung Hà\nThôn Tân Phố\nThôn Sơn Phố\nThôn Hồng Phú');
  await Promise.all([p2.waitForLoadState('load'), p2.click('form:has(input[value=them]) button[type=submit]')]);
  const body = await p2.textContent('body');
  check('Thêm 5 thôn (bỏ trùng tên)', body.includes('Đã thêm 5') && body.includes('đã có trong danh sách'));
  check('Slug thôn bỏ tiền tố "Thôn"', sql("SELECT slug FROM xtm_thon WHERE ten='Thôn Hồng Phú'") === 'hong-phu');

  await p2.goto(X + '/quan-tri/cai-dat');
  await p2.fill('input[name=khau_hieu]', 'Vùng quê đáng sống bên sông Nghèn');
  await p2.fill('textarea[name=gioi_thieu]', 'Xã Thạch Hà được thành lập trên cơ sở sắp xếp các đơn vị hành chính. Người dân cần cù, hiếu học, phát triển nông nghiệp và dịch vụ.');
  await p2.fill('input[name=dien_thoai]', '0239 3845 123');
  await p2.fill('input[name=dien_tich]', '3.456,7');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Lưu thông tin")')]);
  check('Lưu thông tin trang xã', (await p2.textContent('body')).includes('Đã lưu thông tin trang xã') && sql("SELECT dien_tich FROM xtm_xa WHERE slug='thachha'") === '3456.70');

  // Danh bạ
  const people = [
    ['Lê Văn Bí Thư', 'Bí thư Đảng ủy; Chủ tịch HĐND xã', 'Đảng ủy xã', 'dang', '0912000001', true],
    ['Phạm Thị Chủ Tịch', 'Chủ tịch UBND xã', 'UBND xã', 'cq', '0912000002', true],
    ['Hoàng Văn Phó', 'Phó Chủ tịch UBND xã', 'UBND xã', 'cq', '0912000003', true],
    ['Võ Văn Công An', 'Trưởng Công an xã', 'Công an xã', 'an', '0912000004', false],
    ['Đinh Thị Hành Chính', 'Giám đốc Trung tâm Hành chính công', 'Trung tâm Hành chính công', 'cq', '0912000005', false],
    ['Bùi Văn Mặt Trận', 'Chủ tịch Ủy ban MTTQ Việt Nam xã', 'Ủy ban MTTQ xã', 'mt', '0912000006', false],
  ];
  for (const p of people) {
    await p2.goto(X + '/quan-tri/can-bo');
    await p2.fill('input[name=ho_ten]', p[0]); await p2.fill('input[name=chuc_vu]', p[1]); await p2.fill('input[name=don_vi]', p[2]);
    await p2.selectOption('select[name=khoi]', p[3]); await p2.fill('input[name=dien_thoai]', p[4]);
    if (p[5]) await p2.check('input[name=lanh_dao]');
    await Promise.all([p2.waitForLoadState('load'), p2.click('form:has(input[value=luu]) button[type=submit]')]);
  }
  check('Thêm 6 cán bộ vào danh bạ', sql("SELECT COUNT(*) FROM xtm_can_bo") === '6');
  await p2.goto(X + '/quan-tri/can-bo');
  const lhSelects = await p2.$$('#lien-he select');
  const ids = { hc: sql("SELECT id FROM xtm_can_bo WHERE ho_ten='Đinh Thị Hành Chính'"), ca: sql("SELECT id FROM xtm_can_bo WHERE ho_ten='Võ Văn Công An'") };
  await lhSelects[0].selectOption(ids.hc); await lhSelects[1].selectOption(ids.ca);
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Lưu liên hệ theo lĩnh vực")')]);
  check('Gán liên hệ theo lĩnh vực', sql("SELECT COUNT(*) FROM xtm_lien_he WHERE can_bo_id IS NOT NULL") === '2');

  // Chỉ tiêu riêng + ẩn chỉ tiêu lõi
  await p2.goto(X + '/quan-tri/chi-tieu');
  await p2.fill('input[name=ten]', 'Số hộ dùng nước sạch');
  await p2.selectOption('select[name=nhom]', 'ha_tang');
  await p2.fill('input[name=don_vi]', 'hộ');
  await Promise.all([p2.waitForLoadState('load'), p2.click('form:has(input[value=luu]) button[type=submit]')]);
  check('Thêm chỉ tiêu riêng của xã', sql("SELECT COUNT(*) FROM xtm_chi_tieu WHERE xa_id IS NOT NULL") === '1');
  const ctId = sql("SELECT id FROM xtm_chi_tieu WHERE ma='truong_ban_mat_tran'");
  await Promise.all([p2.waitForLoadState('load'), p2.click(`form:has(input[name=id][value="${ctId}"]) button[value=an]`)]);
  check('Ẩn chỉ tiêu lõi không dùng', sql("SELECT COUNT(*) FROM xtm_chi_tieu_an") === '1');

  // Tài khoản thôn
  await p2.goto(X + '/quan-tri/tai-khoan');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Cấp tài khoản")')]);
  s = await secrets(p2);
  check('Cấp 5 tài khoản thôn hàng loạt', s.length === 10, String(s.length));
  const tk = {}; for (let i = 0; i < s.length; i += 2) tk[s[i]] = s[i + 1];
  const thonUser = 'thachha.hongphu';
  check('Tên đăng nhập thôn đúng mẫu', !!tk[thonUser], Object.keys(tk).join(','));
  await shot(p2, '02-xa-tai-khoan');

  /* ===== 3. Thôn nhập số liệu ===== */
  const ctxThon = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
  const p3 = await ctxThon.newPage(); p3.on('dialog', (d) => d.accept()); p3.on('pageerror', (e) => errors.push(e.message));
  await login(p3, X, thonUser, tk[thonUser]);
  await changePw(p3, tk[thonUser], 'HongPhu2026');
  check('Cán bộ thôn vào tổng quan', (await p3.textContent('body')).includes('Thôn Hồng Phú'));
  await p3.goto(X + '/quan-tri/ho-so');
  const f = async (ma, v) => { const id = sql(`SELECT id FROM xtm_chi_tieu WHERE ma='${ma}' AND xa_id IS NULL`); await p3.fill(`[name="v[${id}]"]`, v); };
  await f('truong_thon', 'Nguyễn Văn Trưởng'); await f('truong_thon_sdt', '0987 111 222');
  await f('tong_so_ho', '312'); await f('tong_nhan_khau', '1.205'); await f('ty_le_nam', '49,5'); await f('ty_le_nu', '50,5');
  await f('dat_nong_nghiep', '120,5'); await f('dat_phi_nong_nghiep', '40'); await f('dat_chua_su_dung', '3,5');
  await f('so_ho_ngheo', 'abc'); await f('ty_le_bhyt', '120');
  check('Tự tính tỷ lệ đất trên giao diện', (await p3.textContent('[id$="-pct"]')).includes('73,5%'));
  await Promise.all([p3.waitForLoadState('load'), p3.click('button[value=luu]')]);
  let t3 = await p3.textContent('body');
  check('Báo lỗi ô nhập sai, vẫn lưu ô đúng', t3.includes('Phải là số') && t3.includes('Tỷ lệ không quá 100%') && sql("SELECT COUNT(*) FROM xtm_gia_tri") === '9', sql("SELECT COUNT(*) FROM xtm_gia_tri"));
  check('Số kiểu Việt Nam 1.205 lưu thành 1205', sql("SELECT g.so FROM xtm_gia_tri g JOIN xtm_chi_tieu c ON c.id=g.chi_tieu_id WHERE c.ma='tong_nhan_khau'") === '1205.0000');
  await f('so_ho_ngheo', '12'); await f('ty_le_bhyt', '95');
  await shot(p3, '03-thon-nhap-so-lieu-dien-thoai');
  await Promise.all([p3.waitForLoadState('load'), p3.click('button[value=luu_gui]')]);
  check('Thôn gửi xã duyệt', sql("SELECT trang_thai FROM xtm_ho_so LIMIT 1") === '2');
  check('Sau khi gửi thôn không sửa được', (await p3.$$('input[name^="v["]')).length === 0);

  // Phân quyền thôn
  let r = await p3.goto(X + '/quan-tri/duyet');
  check('Thôn không vào được trang duyệt (403)', r.status() === 403);
  const otherThon = sql("SELECT id FROM xtm_thon WHERE ten='Thôn Nam Phố'");
  r = await p3.goto(X + '/quan-tri/thon/sua?id=' + otherThon);
  check('Thôn không sửa được thôn khác', (await p3.textContent('body')).includes('Thôn Hồng Phú') && !(await p3.textContent('body')).includes('Thôn Nam Phố'));

  /* ===== 4. Xã duyệt ===== */
  await p2.goto(X + '/quan-tri/duyet');
  check('Hàng đợi duyệt có Hồng Phú', (await p2.textContent('body')).includes('Thôn Hồng Phú'));
  await Promise.all([p2.waitForLoadState('load'), p2.click('text=Xem & duyệt')]);
  await p2.fill('input[name=ghi_chu]', 'Bổ sung số hộ cận nghèo và tên bí thư chi bộ');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button[value=tra_lai]')]);
  check('Xã yêu cầu bổ sung kèm ghi chú', sql("SELECT trang_thai FROM xtm_ho_so LIMIT 1") === '3');
  await p3.goto(X + '/quan-tri');
  check('Thôn thấy nội dung cần bổ sung', (await p3.textContent('body')).includes('Bổ sung số hộ cận nghèo'));
  await p3.goto(X + '/quan-tri/ho-so');
  await f('so_ho_can_ngheo', '20'); await f('bi_thu_chi_bo', 'Trần Thị Bí Thư');
  await Promise.all([p3.waitForLoadState('load'), p3.click('button[value=luu_gui]')]);
  await p2.goto(X + '/quan-tri/duyet');
  await Promise.all([p2.waitForLoadState('load'), p2.click('text=Duyệt lần lượt')]);
  check('So sánh kỳ trước chưa có (kỳ đầu)', !(await p2.textContent('body')).includes('Kỳ trước:'));
  await Promise.all([p2.waitForLoadState('load'), p2.click('button[value=duyet]')]);
  check('Xã duyệt thành công', sql("SELECT trang_thai FROM xtm_ho_so LIMIT 1") === '4');
  check('Duyệt lần lượt hết hồ sơ về hàng đợi', p2.url().includes('/quan-tri/duyet'));
  check('Lịch sử ghi đủ chuyển trạng thái', Number(sql("SELECT COUNT(*) FROM xtm_lich_su WHERE loai='trang_thai'")) === 4);
  await p2.goto(X + '/quan-tri/lich-su?ho_so=' + sql("SELECT id FROM xtm_ho_so LIMIT 1"));
  check('Trang lịch sử hiển thị giá trị cũ/mới', (await p2.textContent('body')).includes('Yêu cầu bổ sung'));

  /* ===== 5. Nhập Excel ===== */
  const [dl] = await Promise.all([p2.waitForEvent('download'), p2.goto(X + '/quan-tri/nhap-excel?mau=so_lieu').catch(() => {})]);
  const tpl = path.join(OUT, 'mau-so-lieu.xlsx'); await dl.saveAs(tpl);
  check('Tải được mẫu số liệu Excel', fs.statSync(tpl).size > 2000);
  // Điền mẫu bằng PHP (đọc → sửa → ghi) để mô phỏng người dùng điền Excel
  const filled = path.join(OUT, 'mau-da-dien.xlsx');
  execSync(`php -r '
    require "includes/bootstrap.php";
    $rows = XaThongMinh\\Xlsx::read("${tpl}");
    $code = $rows[2]; $col = array_flip($code);
    foreach ($rows as $i => &$r) { if ($i < 3) continue; $r = array_pad($r, count($code), "");
      if ($r[1] === "Thôn Hồng Phú") continue;
      $r[$col["#tong_so_ho"]] = 200 + $i; $r[$col["#tong_nhan_khau"]] = 800 + $i * 3; $r[$col["#dat_nong_nghiep"]] = "55.5"; $r[$col["#truong_thon"]] = "Trưởng " . $r[1];
      if ($r[1] === "Thôn Sơn Phố") $r[$col["#ty_le_bhyt"]] = "150"; }
    file_put_contents("${filled}", XaThongMinh\\Xlsx::build(array(array("name"=>"S", "rows"=>array_values($rows)))));'`, { cwd: path.join(__dirname, '..', '..') });
  await p2.goto(X + '/quan-tri/nhap-excel');
  await p2.setInputFiles('form:has(input[value=xem_truoc]) input[type=file]', filled);
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Tải lên & xem trước")')]);
  t3 = await p2.textContent('body');
  check('Xem trước nhập Excel, báo lỗi ô sai', t3.includes('Xem trước dữ liệu') && t3.includes('Tỷ lệ không quá 100%') && t3.includes('Đã duyệt — bỏ qua'));
  await p2.check('input[name=duyet_luon]');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Xác nhận ghi")')]);
  check('Ghi Excel và duyệt luôn 4 thôn', sql("SELECT COUNT(*) FROM xtm_ho_so WHERE trang_thai=4") === '5', sql("SELECT COUNT(*) FROM xtm_ho_so WHERE trang_thai=4"));
  check('Hồ sơ đã duyệt không bị ghi đè', sql("SELECT g.so FROM xtm_gia_tri g JOIN xtm_chi_tieu c ON c.id=g.chi_tieu_id JOIN xtm_ho_so h ON h.id=g.ho_so_id JOIN xtm_thon t ON t.id=h.thon_id WHERE c.ma='tong_so_ho' AND t.ten='Thôn Hồng Phú'") === '312.0000');

  /* ===== 6. Tổng hợp ===== */
  await p2.goto(X + '/quan-tri/tong-hop');
  const expectHo = Number(sql("SELECT SUM(g.so) FROM xtm_gia_tri g JOIN xtm_chi_tieu c ON c.id=g.chi_tieu_id WHERE c.ma='tong_so_ho'"));
  check('Tổng hợp tổng số hộ đúng', (await p2.textContent('body')).includes(expectHo.toLocaleString('de-DE')), String(expectHo));
  await shot(p2, '04-xa-tong-hop');
  const [dl2] = await Promise.all([p2.waitForEvent('download'), p2.click('a:has-text("Xuất Excel")')]);
  const ex = path.join(OUT, 'tong-hop.xlsx'); await dl2.saveAs(ex);
  const readBack = execSync(`php -r 'require "includes/bootstrap.php"; $r = XaThongMinh\\Xlsx::read("${ex}", 1); echo json_encode(array(count($r), end($r)[1]), JSON_UNESCAPED_UNICODE);'`, { cwd: path.join(__dirname, '..', '..') }).toString();
  check('Xuất Excel tổng hợp đọc lại được', readBack.includes('TOÀN XÃ') && readBack.startsWith('[8'), readBack);
  await p2.goto(X + '/quan-tri/tong-hop?xem=bang&nhom=dan_so');
  check('Bảng chi tiết theo nhóm', (await p2.textContent('tfoot')).includes(expectHo.toLocaleString('de-DE')));

  /* ===== 7. Trang công khai ===== */
  const pub = await browser.newContext({ viewport: { width: 1360, height: 900 } });
  const p4 = await pub.newPage(); p4.on('pageerror', (e) => errors.push(e.message));
  await p4.goto(X + '/');
  t3 = await p4.textContent('body');
  check('Trang công khai: khẩu hiệu & thống kê', t3.includes('Vùng quê đáng sống') && t3.includes(expectHo.toLocaleString('de-DE')));
  check('Trang công khai: lãnh đạo trước lĩnh vực', t3.indexOf('Lãnh đạo xã') < t3.indexOf('Liên hệ theo lĩnh vực') && t3.indexOf('Liên hệ theo lĩnh vực') > 0);
  check('Trang công khai: 3 lãnh đạo, 2 lĩnh vực + góp ý', (await p4.$$('.hsd-card')).length === 3 && (await p4.$$('.hsd-need')).length === 3);
  await p4.click('.hsd-all summary'); await p4.fill('#hsd-q', 'cong an');
  check('Tìm danh bạ không dấu', (await p4.$$eval('.hsd-list li:not([hidden])', (e) => e.length)) === 1);
  await p4.fill('#hsd-q', ''); await p4.click('.hsd-chips button[data-g=dang]');
  check('Lọc danh bạ theo khối', (await p4.$$eval('.hsd-list li:not([hidden])', (e) => e.length)) === 1);
  await shot(p4, '05-cong-khai-trang-chu');
  await p4.goto(X + '/thon/hong-phu');
  t3 = await p4.textContent('body');
  check('Trang thôn: số liệu đã duyệt & cán bộ', t3.includes('312') && t3.includes('Nguyễn Văn Trưởng') && t3.includes('Trần Thị Bí Thư'));
  check('Trang thôn: ẩn chỉ tiêu bị xã ẩn', !t3.includes('Trưởng ban công tác Mặt trận'));
  await shot(p4, '06-cong-khai-trang-thon');
  r = await p4.goto(ROOT + '/x/thachha/thon/hong-phu');
  check('Đường dẫn dạng /x/thachha chạy song song', r.status() === 200 && (await p4.textContent('h1')).includes('Hồng Phú'));
  sql("UPDATE xtm_thon SET ma_cu='2219' WHERE slug='hong-phu'");
  r = await p4.goto(X + '/CongKhai/2219');
  check('QR cũ /CongKhai/{id} chuyển đúng thôn', p4.url().endsWith('/thon/hong-phu'));

  // Góp ý
  await p4.goto(X + '/gop-y');
  await p4.click('label.radio:has-text("Kiến nghị")');
  await p4.fill('input[name=tieu_de]', 'Đề nghị sửa đèn đường liên thôn');
  await p4.fill('textarea[name=noi_dung]', 'Đèn chiếu sáng đoạn từ nhà văn hóa Hồng Phú ra quốc lộ hỏng hai tuần nay.');
  await p4.selectOption('select[name=thon]', { label: 'Thôn Hồng Phú' });
  await p4.fill('input[name=lien_he]', '0909 123 456');
  await p4.check('input[name=dong_y]');
  await Promise.all([p4.waitForLoadState('load'), p4.click('button:has-text("Gửi thư")')]);
  const ma = (await p4.textContent('.code-big')).trim();
  check('Gửi góp ý, nhận mã tra cứu', /^[A-Z0-9]{8}$/.test(ma), ma);
  await p4.reload();
  check('Tải lại trang không tạo thư trùng', sql("SELECT COUNT(*) FROM xtm_gop_y") === '1');
  await p2.goto(X + '/quan-tri/gop-y');
  await Promise.all([p2.waitForLoadState('load'), p2.click(`text=${ma}`)]);
  await p2.selectOption('select[name=trang_thai]', '2');
  await p2.fill('textarea[name=phan_hoi]', 'Xã đã giao điện lực thay bóng ngày 15/12.');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Lưu xử lý")')]);
  await p4.goto(X + '/gop-y/tra-cuu?ma=' + ma);
  check('Người dân tra cứu thấy phản hồi', (await p4.textContent('body')).includes('thay bóng ngày 15/12'));

  /* ===== 8. Bảo mật & cô lập xã ===== */
  r = await p4.goto(X + '/quan-tri');
  check('Khách bị chuyển về đăng nhập', p4.url().includes('/dang-nhap'));
  const tepId = null;
  r = await p2.goto(XA('cambinh') + '/quan-tri');
  check('Phiên Thạch Hà không dùng được ở Cẩm Bình', p2.url().includes('/dang-nhap'));
  await login(p2, XA('cambinh'), xaUser, 'ThachHa2026');
  check('Tài khoản Thạch Hà không đăng nhập được Cẩm Bình', (await p2.textContent('body')).includes('không thuộc'));
  let csrfStatus = 0;
  try { const resp = await p4.request.post(ROOT + '/x/thachha/gop-y', { form: { tieu_de: 'x' }, maxRedirects: 0 }); csrfStatus = resp.status(); } catch (e) { csrfStatus = 'lỗi: ' + e.message.split('\n')[0]; }
  check('POST thiếu CSRF bị chặn (400)', csrfStatus === 400, String(csrfStatus));
  r = await p4.goto(ROOT + '/x/khongco');
  check('Xã chưa tham gia báo 404', r.status() === 404);
  for (const u of ['/config.php', '/includes/db.php', '/storage/tep/', '/data/dvhc.json']) { r = await p4.goto(ROOT + u); check('Chặn truy cập ' + u, r.status() === 403 || r.status() === 404, String(r.status())); }

  // Tệp đính kèm (thôn tải lên, khách không tải được)
  await p3.goto(X + '/quan-tri/ho-so');
  fs.writeFileSync(path.join(OUT, 'bien-ban.pdf'), '%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF');
  check('Hồ sơ đã duyệt: thôn không tải thêm tệp được', (await p3.$$('input[name=tep]')).length === 0);
  fs.writeFileSync(path.join(OUT, 'gia-mao.pdf'), '<?php echo 1;');

  const hsNP = sql("SELECT id FROM xtm_thon WHERE ten='Thôn Nam Phố'");
  await p2.goto(X + '/quan-tri/ho-so?thon=' + hsNP);
  await p2.setInputFiles('input[name=tep]', path.join(OUT, 'gia-mao.pdf'));
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Tải lên")')]);
  check('Chặn tệp giả mạo đuôi .pdf', (await p2.textContent('body')).includes('không khớp'));
  await p2.setInputFiles('input[name=tep]', path.join(OUT, 'bien-ban.pdf'));
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Tải lên")')]);
  const fid2 = sql("SELECT id FROM xtm_dinh_kem ORDER BY id DESC LIMIT 1");
  check('Xã tải tệp PDF hợp lệ', !!fid2);
  r = await p4.goto(X + '/tep/' + fid2);
  check('Khách không tải được tệp đính kèm', p4.url().includes('/dang-nhap'));
  r = await p3.goto(X + '/tep/' + fid2);
  check('Thôn khác không tải được tệp của thôn khác', r.status() === 404);

  /* ===== 9. Tiện ích khác ===== */
  await p2.goto(X + '/quan-tri/qr');
  check('Trang QR tạo mã SVG cho từng thôn', (await p2.$$('.qr svg')).length === 5);
  await shot(p2, '07-xa-ma-qr');
  const [dl3] = await Promise.all([p2.waitForEvent('download'), (async () => { await p2.goto(X + '/quan-tri/sao-luu'); await p2.click('button:has-text("Tải bản sao lưu")'); })()]);
  const bk = path.join(OUT, 'sao-luu.xlsx'); await dl3.saveAs(bk);
  check('Tải bản sao lưu dữ liệu xã', fs.statSync(bk).size > 3000);
  await p2.goto(X + '/quan-tri/nhat-ky');
  check('Nhật ký ghi thao tác', (await p2.$$('tbody tr')).length > 10);
  await p2.goto(X + '/quan-tri/ky');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button[value=khoa]')]);
  await p2.goto(X + '/quan-tri/ho-so?thon=' + hsNP);
  check('Khóa kỳ: không còn ô nhập', (await p2.$$('input[name^="v["]')).length === 0);
  await p2.goto(X + '/quan-tri/ky');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button[value=mo]')]);

  // Kỳ mới: so sánh với kỳ trước
  const y = new Date().getFullYear(), dot = new Date().getMonth() < 6 ? 2 : 1, ny = dot === 1 ? y + 1 : y;
  await p2.goto(X + '/quan-tri/ky');
  await p2.selectOption('select[name=nam]', String(ny)); await p2.selectOption('select[name=dot]', String(dot));
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Tạo kỳ")')]);
  await p3.goto(X + '/quan-tri/ho-so');
  check('Kỳ mới hiển thị số liệu kỳ trước để đối chiếu', (await p3.textContent('body')).includes('Kỳ trước: 312'));

  /* ===== v1.1 — Hồ sơ xã, bản đồ, OCOP, dự án, album, trợ lý ảo, chuyển dữ liệu ===== */
  const IMG = path.join(__dirname, '..', '..', 'assets', 'img', 'xtm-logo-512.png');
  // Số liệu cấp xã + kiểm tra logic TTHC
  const kyDuyet = sql("SELECT h.ky_id FROM xtm_ho_so h JOIN xtm_xa x ON x.id=h.xa_id WHERE x.slug='thachha' AND h.trang_thai=4 LIMIT 1");
  await p2.goto(X + '/quan-tri/so-lieu-xa?ky=' + kyDuyet);
  await p2.fill('#so_HO_SO_TIEP_NHAN', '100'); await p2.fill('#so_HO_SO_GIAI_QUYET', '95');
  await p2.fill('#so_HO_SO_TRUOC_HAN', '60'); await p2.fill('#so_HO_SO_DUNG_HAN', '40'); await p2.fill('#so_HO_SO_QUA_HAN', '5');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Lưu số liệu cấp xã")')]);
  check('Số liệu cấp xã: chặn trước+đúng+quá hạn > đã giải quyết', (await p2.textContent('body')).includes('lớn hơn số hồ sơ đã giải quyết'));
  await p2.fill('#so_HO_SO_TRUOC_HAN', '50');
  await p2.fill('input[name=nguon_HO_SO_TIEP_NHAN]', 'Báo cáo một cửa');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Lưu số liệu cấp xã")')]);
  check('Lưu số liệu cấp xã', sql("SELECT COUNT(*) FROM xtm_xa_so_lieu s JOIN xtm_xa x ON x.id=s.xa_id WHERE x.slug='thachha' AND s.so IS NOT NULL") === '5');
  check('Gợi ý số liệu cấp xã từ thôn đã duyệt', (await p2.$$('button[data-fill]')).length > 0);

  // Cài đặt: tâm bản đồ + trợ lý ảo
  await p2.goto(X + '/quan-tri/cai-dat');
  await p2.fill('input[name=chatbot_url]', 'http://khong-an-toan.example');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Lưu thông tin")')]);
  check('Trợ lý ảo: chỉ nhận liên kết https', (await p2.textContent('body')).includes('phải là liên kết https'));
  await p2.fill('input[name=chatbot_url]', 'https://example.org/tro-ly');
  await p2.fill('#vi_do', '18,52'); await p2.fill('#kinh_do', '105.44');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Lưu thông tin")')]);
  check('Lưu tâm bản đồ và trợ lý ảo', sql("SELECT CONCAT(vi_do,'|',chatbot_url) FROM xtm_xa WHERE slug='thachha'") === '18.5200000|https://example.org/tro-ly');
  await p2.click('.map-box[data-map-picker]', { position: { x: 120, y: 90 } });
  check('Bấm bản đồ chọn tọa độ', (await p2.inputValue('#vi_do')) !== '18.52');

  // Nét riêng – điểm đến (ảnh + tọa độ)
  await p2.goto(X + '/quan-tri/noi-dung/sua?loai=diem_den');
  await p2.fill('input[name=tieu_de]', 'Đình làng Hồng Phú');
  await p2.fill('textarea[name=tom_tat]', 'Ngôi đình cổ, nơi tổ chức lễ hội đầu xuân.');
  await p2.fill('textarea[name=noi_dung]', 'Đoạn thứ nhất.\n\nĐoạn thứ hai.');
  await p2.selectOption('select[name=tt_phan_loai]', 'Di tích lịch sử – văn hóa');
  await p2.fill('#vi_do', '18.51'); await p2.fill('#kinh_do', '105.43');
  await p2.setInputFiles('input[name=anh]', IMG);
  await p2.check('input[name=noi_bat]');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Lưu")')]);
  const ddId = sql("SELECT id FROM xtm_noi_dung WHERE tieu_de='Đình làng Hồng Phú'");
  check('Thêm điểm đến có ảnh và tọa độ', ddId !== '' && sql(`SELECT anh IS NOT NULL AND vi_do IS NOT NULL FROM xtm_noi_dung WHERE id=${ddId}`) === '1');
  await p2.setInputFiles('input[name="anh_moi[]"]', [IMG, IMG]);
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Tải ảnh lên")')]);
  check('Thư viện ảnh của điểm đến', sql(`SELECT COUNT(*) FROM xtm_anh WHERE noi_dung_id=${ddId}`) === '2');

  // OCOP: liên kết mua phải https
  await p2.goto(X + '/quan-tri/noi-dung/sua?loai=ocop');
  await p2.fill('input[name=tieu_de]', 'Cam Thạch Hà');
  await p2.selectOption('select[name=tt_so_sao]', '4 sao');
  await p2.fill('input[name=tt_chu_the]', 'HTX Cam Thạch Hà');
  await p2.fill('input[name=tt_lien_ket_mua]', 'javascript:alert(1)');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Lưu")')]);
  check('OCOP: chặn liên kết mua không phải https', (await p2.textContent('body')).includes('phải bắt đầu bằng https://'));
  await p2.fill('input[name=tt_lien_ket_mua]', 'https://shop.example/cam');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Lưu")')]);
  check('Thêm sản phẩm OCOP', sql("SELECT COUNT(*) FROM xtm_noi_dung WHERE loai='ocop' AND tieu_de='Cam Thạch Hà'") === '1');

  // Dự án + tiến độ
  await p2.goto(X + '/quan-tri/noi-dung/sua?loai=du_an');
  await p2.fill('input[name=tieu_de]', 'Nhà văn hóa thôn Nam Phố');
  await p2.fill('input[name=tt_tong_muc_dau_tu]', '2.000.000.000');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Lưu")')]);
  await p2.fill('input[name=tien_do]', '60'); await p2.fill('input[name=giai_ngan]', '1.000.000.000');
  await p2.fill('#tien-do textarea[name=ghi_chu]', 'Xong phần thô');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Ghi nhận tiến độ")')]);
  check('Ghi nhận tiến độ dự án', sql("SELECT d.tien_do FROM xtm_du_an_tien_do d JOIN xtm_noi_dung n ON n.id=d.noi_dung_id WHERE n.tieu_de='Nhà văn hóa thôn Nam Phố'") === '60');

  // Album
  await p2.goto(X + '/quan-tri/album');
  await p2.setInputFiles('input[name="anh[]"]', [IMG, IMG, IMG]);
  await p2.fill('input[name=chu_thich]', 'Lễ hội đầu xuân');
  await Promise.all([p2.waitForLoadState('load'), p2.click('button:has-text("Tải ảnh lên")')]);
  check('Album: tải nhiều ảnh một lần', sql("SELECT COUNT(*) FROM xtm_anh a JOIN xtm_xa x ON x.id=a.xa_id WHERE x.slug='thachha' AND a.noi_dung_id IS NULL") === '3');

  // Phân quyền: thôn và khách không vào được quản trị hồ sơ xã
  const rThon = await p3.goto(X + '/quan-tri/noi-dung?loai=ocop');
  check('Cán bộ thôn không vào được quản trị nội dung xã', rThon.status() === 403);

  // Trang công khai
  const pv = await ctx.newPage(); pv.on('pageerror', (e) => errors.push(e.message));
  await pv.goto(X + '/');
  const homeHtml = await pv.content();
  check('Trang chủ có Nét riêng, OCOP, Dự án, Bản đồ', ['id="net-rieng"', 'id="ocop"', 'id="du-an"', 'id="ban-do"'].every((s) => homeHtml.includes(s)));
  check('Trang chủ có khối Phục vụ người dân (95% đúng hạn)', (await pv.textContent('#phuc-vu')).includes('94,7%') || (await pv.textContent('#phuc-vu')).includes('94.7%'));
  check('Bản đồ trang chủ có điểm', (await pv.$$('.xtm-pin')).length >= 1);
  await shot(pv, '09-trang-chu-ho-so-xa');
  await pv.click('#bot-fab');
  check('Trợ lý ảo mở khung chatbot khi bấm', (await pv.getAttribute('#bot-panel iframe', 'src')) === 'https://example.org/tro-ly');
  await pv.goto(X + '/noi-dung/' + ddId);
  check('Trang chi tiết điểm đến', (await pv.textContent('h1')).includes('Đình làng Hồng Phú') && (await pv.$$('.prose p')).length === 2);
  await pv.click('[data-gallery] a');
  check('Xem ảnh phóng to (lightbox)', await pv.isVisible('.lightbox img'));
  await pv.keyboard.press('Escape');
  await pv.goto(X + '/du-an');
  check('Trang dự án hiện tiến độ 60%', (await pv.textContent('main')).includes('60%'));
  await pv.goto(X + '/ban-do');
  check('Trang bản đồ có lớp và điểm', (await pv.$$('.xtm-pin')).length >= 1 && (await pv.$$('.leaflet-control-layers')).length === 1);
  await shot(pv, '10-ban-do');
  await pv.goto(X + '/album');
  check('Album công khai', (await pv.$$('.gallery a')).length === 3);
  await pv.goto(X + '/net-rieng?loai=' + encodeURIComponent('Di tích lịch sử – văn hóa'));
  check('Lọc nét riêng theo phân loại', (await pv.$$('.nd-card')).length === 1);
  const hidden = await pv.goto(X + '/noi-dung/999999');
  check('Nội dung không tồn tại trả 404', hidden.status() === 404);
  const noEmblem = [await pv.goto(X + '/'), await pv.goto(X + '/dang-nhap'), await pv.goto(ROOT + '/')];
  let emblem = false;
  for (const u of [X + '/', X + '/dang-nhap', ROOT + '/', X + '/quan-tri']) { await p2.goto(u); if (/quoc-huy|quốc huy/i.test(await p2.content())) emblem = true; }
  check('Không dùng Quốc huy trên trang nền tảng / xã', !emblem && noEmblem.every((r) => r.status() === 200));

  // Chuyển dữ liệu hệ thống cũ (quản trị nền tảng) vào Cẩm Bình
  const FIX = path.join(__dirname, 'mau-he-thong-cu.sql');
  await page.goto(ROOT + '/quan-tri/chuyen-du-lieu');
  await page.setInputFiles('input[name=tep]', FIX);
  await Promise.all([page.waitForLoadState('load'), page.click('button:has-text("Tải lên và xem trước")')]);
  check('Xem trước dữ liệu cũ', (await page.textContent('body')).includes('Thôn Đông Mẫu'));
  const cbId = sql("SELECT id FROM xtm_xa WHERE slug='cambinh'");
  await page.selectOption('select[name=xa_id]', cbId);
  await page.check('input[name=xac_nhan]');
  await Promise.all([page.waitForLoadState('load'), page.click('button:has-text("Chuyển dữ liệu")')]);
  check('Chuyển dữ liệu: báo cáo kết quả', (await page.textContent('body')).includes('Đã chuyển dữ liệu vào'));
  check('Chuyển dữ liệu: thôn giữ mã cũ + tọa độ', sql(`SELECT CONCAT(ma_cu,'|',vi_do) FROM xtm_thon WHERE xa_id=${cbId} AND ten='Thôn Đông Mẫu'`) === '101|18.4950890');
  check('Chuyển dữ liệu: số liệu + trạng thái kỳ', sql(`SELECT CONCAT(h.trang_thai,'|',CAST(g.so AS UNSIGNED)) FROM xtm_gia_tri g JOIN xtm_ho_so h ON h.id=g.ho_so_id JOIN xtm_chi_tieu c ON c.id=g.chi_tieu_id JOIN xtm_thon t ON t.id=h.thon_id WHERE t.ma_cu='101' AND t.xa_id=${cbId} AND c.ma='tong_so_ho'`) === '4|300');
  check('Chuyển dữ liệu: cán bộ thôn (trưởng thôn)', sql(`SELECT g.chu FROM xtm_gia_tri g JOIN xtm_ho_so h ON h.id=g.ho_so_id JOIN xtm_chi_tieu c ON c.id=g.chi_tieu_id JOIN xtm_thon t ON t.id=h.thon_id WHERE t.ma_cu='101' AND t.xa_id=${cbId} AND c.ma='truong_thon'`) === 'Trần Thị Thử');
  check('Chuyển dữ liệu: hồ sơ xã (điểm đến, dự án, OCOP, số liệu xã)', sql(`SELECT COUNT(*) FROM xtm_noi_dung WHERE xa_id=${cbId}`) === '3' && sql(`SELECT COUNT(*) FROM xtm_xa_so_lieu WHERE xa_id=${cbId}`) === '3' && sql(`SELECT COUNT(*) FROM xtm_du_an_tien_do d JOIN xtm_noi_dung n ON n.id=d.noi_dung_id WHERE n.xa_id=${cbId}`) === '1');
  // chạy lại: không tạo trùng
  await page.goto(ROOT + '/quan-tri/chuyen-du-lieu');
  await page.setInputFiles('input[name=tep]', FIX);
  await Promise.all([page.waitForLoadState('load'), page.click('button:has-text("Tải lên và xem trước")')]);
  await page.selectOption('select[name=xa_id]', cbId); await page.check('input[name=xac_nhan]');
  await Promise.all([page.waitForLoadState('load'), page.click('button:has-text("Chuyển dữ liệu")')]);
  check('Chuyển dữ liệu lần 2 không tạo trùng', sql(`SELECT COUNT(*) FROM xtm_thon WHERE xa_id=${cbId} AND ma_cu IN ('101','102')`) === '2' && sql(`SELECT COUNT(*) FROM xtm_noi_dung WHERE xa_id=${cbId}`) === '3');
  const pq = await browser.newContext(); const pqp = await pq.newPage();
  const r1 = await pqp.goto(XA('cambinh') + '/CongKhai/101'); const u1 = pqp.url();
  const r2 = await pqp.goto(XA('cambinh') + '/thon-dong-mau'); const u2 = pqp.url();
  const st = (r) => { const f = r.request().redirectedFrom(); return f ? f.response().then((x) => x.status()) : Promise.resolve(0); };
  check('Mã QR cũ (/CongKhai/101, /thon-dong-mau) chuyển 301 đúng thôn', u1.endsWith('/thon/dong-mau') && u2.endsWith('/thon/dong-mau') && (await st(r1)) === 301 && (await st(r2)) === 301, u1 + ' ' + u2);
  await pq.close();

  // Mobile công khai
  const mob = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
  const p5 = await mob.newPage(); p5.on('pageerror', (e) => errors.push(e.message));
  await p5.goto(X + '/');
  await shot(p5, '08-cong-khai-dien-thoai');
  const overflow = await p5.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
  check('Trang công khai không tràn ngang trên điện thoại', !overflow);
  await p5.click('.menu');
  check('Menu điện thoại mở được', await p5.isVisible('#links a:has-text("Góp ý")'));
  await p5.goto(X + '/quan-tri');

  check('Không có lỗi JavaScript', errors.length === 0, errors.join(' | '));
  await browser.close();
  console.log(results.join('\n'));
  console.log(`\nKẾT QUẢ: ${pass} đạt, ${fail} chưa đạt`);
  process.exit(fail ? 1 : 0);
})().catch((e) => { console.error(e); console.log(results.join('\n')); process.exit(2); });
