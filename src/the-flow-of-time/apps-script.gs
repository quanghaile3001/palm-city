/**
 * Backend đăng ký "PR x Robb - The Flow of Time" (14:30 - 17:30, Thứ Bảy 12.12.2026)
 * Sheet: "Data list_Website: https://palm-city.com.vn/", tab "PR x Robb - The Flow of Time"
 *        https://docs.google.com/spreadsheets/d/1eaukp8tpyM07JXy3DTNo4-TC70vJ_w4BGr5P9luwCOY/edit#gid=1212202612
 * Trang:  https://palm-city.com.vn/the-flow-of-time/
 *
 * Hàng chờ: tick cột Q "Đã tư vấn" khi đã tư vấn xong khách. Vị trí chờ của 1 khách
 * = số khách đăng ký TRƯỚC họ mà cột Q chưa tick.
 *
 * Cài đặt (1 lần) - DỰ ÁN RIÊNG:
 *  1. https://script.google.com > Dự án mới, đặt tên "Đăng ký The Flow of Time", xóa code mẫu, dán toàn bộ file này, Lưu.
 *  2. Triển khai > Tùy chọn triển khai mới > loại "Ứng dụng web".
 *     Thực thi dưới dạng: Tôi. Người có quyền truy cập: Bất kỳ ai. Triển khai, cấp quyền.
 *  3. Copy "URL ứng dụng web" (.../exec) gửi lại để gắn vào trang.
 * Sửa code sau này: Triển khai > Quản lý bản triển khai > sửa > Phiên bản mới (giữ nguyên URL).
 */
var SHEET_ID = "1eaukp8tpyM07JXy3DTNo4-TC70vJ_w4BGr5P9luwCOY";
var SHEET_GID = 1212202612;   // tìm theo gid nên đổi tên tab vẫn chạy
var CODE_PREFIX = "TF";       // Mã ĐK dạng TF-001
var UTM_KEYS = ["utm_source", "utm_medium", "utm_campaign", "utm_term", "utm_content"];
// Cột: A Thời gian, B Mã ĐK, C Họ tên KH, D Công việc, E Sở thích, F Tên CVKD, G Mã đại lý, H Email CVKD,
//      I SĐT CVKD, J-N UTM, O Trang gửi, P Đăng ký lại lúc, Q Đã tư vấn (checkbox), R Kết quả, S Ghi chú
var COL_DONE = 17, NCOL = 19;

function sheet_() {
  var all = SpreadsheetApp.openById(SHEET_ID).getSheets();
  for (var i = 0; i < all.length; i++) if (all[i].getSheetId() === SHEET_GID) return all[i];
  throw new Error("Không tìm thấy tab PR x Robb - The Flow of Time");
}
function json_(o) { return ContentService.createTextOutput(JSON.stringify(o)).setMimeType(ContentService.MimeType.JSON); }
function str_(v, max) { return String(v == null ? "" : v).trim().slice(0, max || 200); }
// Chặn công thức trong ô (=, +, -, @ ở đầu)
function cell_(v) { v = String(v); return /^[=+\-@]/.test(v) ? "'" + v : v; }
function norm_(s) { return String(s).toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "").replace(/đ/g, "d").replace(/\s+/g, " ").trim(); }
function isDone_(v) { return v === true || String(v).toUpperCase() === "TRUE"; }

// Đọc các dòng đã có mã ĐK (cột B), bỏ qua dòng trống ở cuối (checkbox làm getLastRow dài ra)
function rows_(sh) {
  var last = sh.getLastRow();
  if (last < 2) return [];
  var v = sh.getRange(2, 1, last - 1, NCOL).getValues(), out = [];
  for (var i = 0; i < v.length; i++) if (String(v[i][1]).trim()) out.push({ r: i + 2, v: v[i] });
  return out;
}
// Vị trí chờ của dòng thứ idx trong danh sách
function ahead_(rows, idx) {
  var n = 0;
  for (var i = 0; i < idx; i++) if (!isDone_(rows[i].v[COL_DONE - 1])) n++;
  return n;
}

function doGet(e) {
  var code = str_(e && e.parameter && e.parameter.code, 12).toUpperCase();
  if (!code) return json_({ ok: true });
  var rows = rows_(sheet_());
  for (var i = 0; i < rows.length; i++) {
    if (String(rows[i].v[1]).trim().toUpperCase() === code) {
      return json_({ ok: true, found: true, done: isDone_(rows[i].v[COL_DONE - 1]), ahead: ahead_(rows, i) });
    }
  }
  return json_({ ok: true, found: false });
}

function doPost(e) {
  var d;
  try { d = JSON.parse(e.postData.contents); } catch (err) { return json_({ ok: false, error: "Dữ liệu gửi lên không hợp lệ." }); }

  var phone = str_(d.phone, 20).replace(/[\s.\-()]/g, "").replace(/^\+?84/, "0");
  var reg = {
    name: str_(d.name, 120), job: str_(d.job, 200), hobby: str_(d.hobby, 300),
    sale: str_(d.sale, 120), agency: str_(d.agency, 60), email: str_(d.email, 120), phone: phone
  };
  if (reg.name.length < 2 || reg.job.length < 2 || !reg.hobby || reg.sale.length < 2 || !reg.agency ||
      !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(reg.email) || !/^0(3|5|7|8|9)\d{8}$/.test(phone)) {
    return json_({ ok: false, error: "Thiếu hoặc sai thông tin, vui lòng kiểm tra lại." });
  }

  var lock = LockService.getScriptLock();
  try { lock.waitLock(20000); } catch (err) { return json_({ ok: false, error: "Hệ thống đang bận, vui lòng bấm Gửi đăng ký lần nữa." }); }
  try {
    var sh = sheet_(), rows = rows_(sh), key = norm_(reg.name);
    // Trùng = cùng tên khách + cùng SĐT CVKD
    for (var i = 0; i < rows.length; i++) {
      var v = rows[i].v;
      if (norm_(v[2]) === key && String(v[8]).replace(/^'/, "") === phone) {
        sh.getRange(rows[i].r, 16).setValue(new Date());
        return json_({ ok: true, duplicate: true, reg: { code: String(v[1]) }, ahead: ahead_(rows, i), done: isDone_(v[COL_DONE - 1]) });
      }
    }
    var code = CODE_PREFIX + "-" + ("00" + (rows.length + 1)).slice(-3);
    var row = [new Date(), code, cell_(reg.name), cell_(reg.job), cell_(reg.hobby), cell_(reg.sale), cell_(reg.agency), cell_(reg.email), "'" + phone];
    UTM_KEYS.forEach(function (k) { row.push(cell_(str_(d[k], 200))); });
    row.push(cell_(str_(d.page, 500)), "", false, "", "");
    var at = rows.length ? rows[rows.length - 1].r + 1 : 2;
    sh.getRange(at, 1, 1, NCOL).setValues([row]);
    return json_({ ok: true, reg: { code: code }, ahead: ahead_(rows, rows.length) });
  } finally {
    lock.releaseLock();
  }
}
