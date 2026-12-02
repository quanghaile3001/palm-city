/**
 * Backend đăng ký sự kiện "Chuẩn mực tinh tuyển Palm River" - 3 khung giờ ngày 08.12 và 10.12.2026
 * Sheet: "Data list_Website: https://palm-city.com.vn/", tab "Chuẩn mực tinh tuyển Palm River"
 *        https://docs.google.com/spreadsheets/d/1eaukp8tpyM07JXy3DTNo4-TC70vJ_w4BGr5P9luwCOY/edit#gid=1858976359
 * Trang:  https://palm-city.com.vn/chuan-muc-tinh-tuyen-palm-river/
 *
 * Cài đặt (1 lần) - DỰ ÁN RIÊNG, không dùng chung với dự án "Đăng ký EDGE":
 *  1. Vào https://script.google.com > Dự án mới, đặt tên "Đăng ký Chuẩn mực tinh tuyển", xóa code mẫu, dán toàn bộ file này, bấm Lưu.
 *  2. Triển khai > Tùy chọn triển khai mới > loại "Ứng dụng web".
 *     Thực thi dưới dạng: Tôi. Người có quyền truy cập: Bất kỳ ai. Bấm Triển khai, cấp quyền.
 *  3. Copy "URL ứng dụng web" (.../exec) gửi lại để gắn vào trang.
 * Sửa code sau này: Triển khai > Quản lý bản triển khai > sửa > Phiên bản mới (giữ nguyên URL).
 */
var SHEET_ID = "1eaukp8tpyM07JXy3DTNo4-TC70vJ_w4BGr5P9luwCOY";
var SHEET_GID = 1858976359;  // tab "Chuẩn mực tinh tuyển Palm River" (tìm theo gid nên đổi tên tab vẫn chạy)
// Khung giờ: id (trang gửi lên) -> nhãn ghi vào cột C. Mã ĐK theo ngày: 08-001, 10-001
var SLOTS = {
  "08.12-1030": "08.12 | 10h30 - 12h00 | Vật liệu bàn giao, thiết kế xây dựng & nội thất",
  "08.12-1400": "08.12 | 14h00 - 14h30 | Vật liệu bàn giao",
  "10.12-1030": "10.12 | 10h30 - 11h30 | Vật liệu bàn giao & xây dựng"
};
var UTM_KEYS = ["utm_source", "utm_medium", "utm_campaign", "utm_term", "utm_content"];
// Cột: A Thời gian, B Mã ĐK, C Khung giờ, D Mã đối tác, E Danh xưng, F Họ và tên, G SĐT, H-L UTM, M Trang gửi, N Đăng ký lại lúc, O Ghi chú

function sheet_() {
  var all = SpreadsheetApp.openById(SHEET_ID).getSheets();
  for (var i = 0; i < all.length; i++) if (all[i].getSheetId() === SHEET_GID) return all[i];
  throw new Error("Không tìm thấy tab Chuẩn mực tinh tuyển Palm River");
}
function json_(o) { return ContentService.createTextOutput(JSON.stringify(o)).setMimeType(ContentService.MimeType.JSON); }
function str_(v, max) { return String(v == null ? "" : v).trim().slice(0, max || 200); }
// Chặn công thức trong ô (=, +, -, @ ở đầu)
function cell_(v) { v = String(v); return /^[=+\-@]/.test(v) ? "'" + v : v; }

function doGet() {
  var sh = sheet_(), last = sh.getLastRow(), counts = {};
  Object.keys(SLOTS).forEach(function (k) { counts[k] = 0; });
  if (last > 1) sh.getRange(2, 3, last - 1, 1).getDisplayValues().forEach(function (r) {
    for (var k in SLOTS) if (SLOTS[k] === r[0]) counts[k]++;
  });
  return json_({ ok: true, counts: counts });
}

function doPost(e) {
  var d;
  try { d = JSON.parse(e.postData.contents); } catch (err) { return json_({ ok: false, error: "Dữ liệu gửi lên không hợp lệ." }); }

  var phone = str_(d.phone, 20).replace(/[\s.\-()]/g, "").replace(/^\+?84/, "0");
  var slot = str_(d.slot, 20), label = SLOTS[slot];
  var reg = { slot: slot, partner: str_(d.partner, 60), title: str_(d.title, 10), name: str_(d.name, 120), phone: phone };
  if (!label) return json_({ ok: false, error: "Vui lòng chọn khung giờ tham dự." });
  if (!reg.partner || ["Ông", "Bà"].indexOf(reg.title) < 0 || reg.name.length < 2 || !/^0(3|5|7|8|9)\d{8}$/.test(phone)) {
    return json_({ ok: false, error: "Thiếu hoặc sai thông tin, vui lòng kiểm tra lại." });
  }

  var lock = LockService.getScriptLock();
  try { lock.waitLock(20000); } catch (err) { return json_({ ok: false, error: "Hệ thống đang bận, vui lòng bấm Gửi đăng ký lần nữa." }); }
  try {
    var sh = sheet_(), last = sh.getLastRow();
    var prefix = slot.slice(0, 2), sameDay = 0;
    if (last > 1) {
      var rows = sh.getRange(2, 1, last - 1, 7).getDisplayValues();
      for (var i = 0; i < rows.length; i++) {
        if (rows[i][1].indexOf(prefix + "-") === 0) sameDay++;
        // Trùng = cùng SĐT + cùng khung giờ (1 người được đăng ký nhiều khung giờ)
        if (rows[i][6].replace(/^'/, "") === phone && rows[i][2] === label) {
          sh.getRange(i + 2, 14).setValue(new Date());   // ghi lại lần đăng ký lặp gần nhất
          return json_({ ok: true, duplicate: true, reg: {
            code: rows[i][1], slot: slot, partner: rows[i][3], title: rows[i][4], name: rows[i][5], phone: phone
          } });
        }
      }
    }
    reg.code = prefix + "-" + ("00" + (sameDay + 1)).slice(-3);
    var row = [new Date(), reg.code, label, cell_(reg.partner), reg.title, cell_(reg.name), "'" + phone];
    UTM_KEYS.forEach(function (k) { row.push(cell_(str_(d[k], 200))); });
    row.push(cell_(str_(d.page, 500)), "", "");
    sh.appendRow(row);
    return json_({ ok: true, reg: reg });
  } finally {
    lock.releaseLock();
  }
}
