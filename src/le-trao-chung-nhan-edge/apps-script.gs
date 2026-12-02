/**
 * Backend đăng ký Lễ trao chứng nhận EDGE · Công trình xanh quốc tế - Palm River (10.12.2026)
 * Sheet: "Data list_Website: https://palm-city.com.vn/", tab "Sales Training Chứng nhận EDGE"
 *        https://docs.google.com/spreadsheets/d/1eaukp8tpyM07JXy3DTNo4-TC70vJ_w4BGr5P9luwCOY/edit#gid=490576114
 * Trang:  https://palm-city.com.vn/le-trao-chung-nhan-edge/
 *
 * Cài đặt (1 lần) - dùng DỰ ÁN RIÊNG để không đụng code đăng ký của các sự kiện cũ:
 *  1. Vào https://script.google.com > Dự án mới, đặt tên "Đăng ký EDGE", xóa code mẫu, dán toàn bộ file này, bấm Lưu.
 *  2. Triển khai > Tùy chọn triển khai mới > loại "Ứng dụng web".
 *     Thực thi dưới dạng: Tôi. Người có quyền truy cập: Bất kỳ ai. Bấm Triển khai, cấp quyền.
 *  3. Copy "URL ứng dụng web" (.../exec) gửi lại để gắn vào trang.
 * Sửa code sau này: Triển khai > Quản lý bản triển khai > sửa > Phiên bản mới (giữ nguyên URL).
 */
var SHEET_ID = "1eaukp8tpyM07JXy3DTNo4-TC70vJ_w4BGr5P9luwCOY";
var SHEET_GID = 490576114;   // tab "Sales Training Chứng nhận EDGE" (tìm theo gid nên đổi tên tab vẫn chạy)
var EVENT_DAY = "10.12.2026";
var CODE_PREFIX = "10";      // Mã ĐK dạng 10-001, giống kiểu 28-009 của sự kiện trước
var UTM_KEYS = ["utm_source", "utm_medium", "utm_campaign", "utm_term", "utm_content"];

function sheet_() {
  var all = SpreadsheetApp.openById(SHEET_ID).getSheets();
  for (var i = 0; i < all.length; i++) if (all[i].getSheetId() === SHEET_GID) return all[i];
  throw new Error("Không tìm thấy tab Sales Training Chứng nhận EDGE");
}
function json_(o) { return ContentService.createTextOutput(JSON.stringify(o)).setMimeType(ContentService.MimeType.JSON); }
function str_(v, max) { return String(v == null ? "" : v).trim().slice(0, max || 200); }
// Chặn công thức trong ô (=, +, -, @ ở đầu)
function cell_(v) { v = String(v); return /^[=+\-@]/.test(v) ? "'" + v : v; }

function doGet() {
  var sh = sheet_(), n = Math.max(sh.getLastRow() - 1, 0);
  var counts = {}; counts[EVENT_DAY] = n;
  return json_({ ok: true, counts: counts });
}

function doPost(e) {
  var d;
  try { d = JSON.parse(e.postData.contents); } catch (err) { return json_({ ok: false, error: "Dữ liệu gửi lên không hợp lệ." }); }

  var phone = str_(d.phone, 20).replace(/[\s.\-()]/g, "").replace(/^\+?84/, "0");
  var reg = {
    partner: str_(d.partner, 60), title: str_(d.title, 10), name: str_(d.name, 120),
    phone: phone, email: str_(d.email, 160), day: EVENT_DAY
  };
  if (!reg.partner || ["Ông", "Bà"].indexOf(reg.title) < 0 || reg.name.length < 2 ||
      !/^0(3|5|7|8|9)\d{8}$/.test(phone) ||
      (reg.email && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(reg.email))) {   // email không bắt buộc (trang đã bỏ ô email)
    return json_({ ok: false, error: "Thiếu hoặc sai thông tin, vui lòng kiểm tra lại." });
  }

  var lock = LockService.getScriptLock();
  try { lock.waitLock(20000); } catch (err) { return json_({ ok: false, error: "Hệ thống đang bận, vui lòng bấm Gửi đăng ký lần nữa." }); }
  try {
    var sh = sheet_(), last = sh.getLastRow();
    if (last > 1) {
      var rows = sh.getRange(2, 1, last - 1, 8).getDisplayValues();
      for (var i = 0; i < rows.length; i++) {
        if (rows[i][6].replace(/^'/, "") === phone) {
          sh.getRange(i + 2, 15).setValue(new Date());   // ghi lại lần đăng ký lặp gần nhất
          return json_({ ok: true, duplicate: true, reg: {
            code: rows[i][1], day: rows[i][2], partner: rows[i][3], title: rows[i][4], name: rows[i][5], phone: phone, email: rows[i][7]
          } });
        }
      }
    }
    var n = Math.max(last - 1, 0) + 1;
    reg.code = CODE_PREFIX + "-" + ("00" + n).slice(-3);
    var row = [new Date(), reg.code, EVENT_DAY, cell_(reg.partner), reg.title, cell_(reg.name), "'" + phone, cell_(reg.email)];
    UTM_KEYS.forEach(function (k) { row.push(cell_(str_(d[k], 200))); });
    row.push(cell_(str_(d.page, 500)), "", "");
    sh.appendRow(row);
    return json_({ ok: true, reg: reg });
  } finally {
    lock.releaseLock();
  }
}
