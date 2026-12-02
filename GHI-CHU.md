# Ghi chú làm việc – Palm City

> File này tóm tắt các cuộc trò chuyện với Claude để máy khác (hoặc chat mới) nắm lại bối cảnh.
> **Không ghi mật khẩu, token hay API key vào đây.** Giờ ghi theo giờ Việt Nam.

## 02/12/2026 (làm trên MacBook)

### 1. Set up ads FB / IG / TikTok (chat "Ads setup", 09:40–15:15)
- **Token trên Mac:** Meta + TikTok token lưu ở `~/.palmcity/secrets.env` (quyền 600, ngoài repo). Script trong `integrations/` chỉ đọc token từ file đó (`palm_api.py`). Máy Windows vẫn dùng file `.dpapi` riêng.
- **Bài mới đã set ads hôm nay:**
  - *EDGE – công trình chuẩn xanh quốc tế*: nhóm FB Reach Normal mới "Real estate x Green Building – HCM" 185k/ngày; nhóm IG Green Building 50k/ngày (lấy 50k từ Lifestyle HCM).
  - *Garden – Chạm khoảnh khắc tĩnh tại*: vào nhóm Garden đang chạy (Lifestyle HCM), không thêm tiền.
  - *Golf mô phỏng*, *VCP Finals 2026 (Tennis)*: nhóm FB mới Golf/Tennis 185k/ngày mỗi nhóm; nhóm IG Golf/Tennis 50k/ngày mỗi nhóm (lấy từ 4 nhóm IG đắt nhất). *Palmtone*, *Garden – A touch of leisure*: vào nhóm Lifestyle dùng chung.
  - TikTok: *Golf mô phỏng* nhóm mới "Real estate x Golf – HCM" 200k, trần 200k tổng/post.
- **Ngân sách sau khi set:** FB Normal 3.942.000đ/ngày; FB thường (Normal + Giải mã) 7.322.400 / 7.500.000đ đã duyệt; IG giữ tổng 800k/ngày.
- **TikTok post key "Khai mở ánh sáng":** bật lại 200k/ngày (tối thiểu của TikTok), trần 400k tổng. Script `integrations/tt_cap_guard.py` tự tắt khi chi trọn đời ≥ 390k – chạy ở các lượt kiểm 14h / 17h / 22h.
- **Hạn chế API cần nhớ:**
  - API không gắn được nút CTA lên bài ảnh FB (lỗi #100) → phải gắn qua Ads Manager (Chrome profile "via ads Ngân Vy"), rồi tạo ad bằng API.
  - Tạo ad IG từ bài mới bị chặn (lỗi 1885183, app Meta còn ở chế độ phát triển) → làm qua Ads Manager.
  - Reel IG báo lỗi 1815279 → tải video vào thư viện video của tài khoản quảng cáo bằng API rồi chọn lại bài.
  - Từ 03/12 rule bắt buộc dùng API; 2 bước trên vẫn cần Chrome tới khi app Meta chuyển sang Live.
- Change Log đã ghi: FB dòng 992–1003, TikTok dòng 194–195. Report ads ngày: `report-ads-02-12-2026.md`.
- Script mới: `integrations/tt_create_spark.py` (tạo ad TikTok từ post bằng 1 lệnh), `tt_report.py`, `report_status.py`, `snapshot_new_posts.py`.

### 2. Trang Lễ trao chứng nhận EDGE (chat "Landing Page | Lễ trao chứng chỉ Edge")
- **Link hiện tại:** https://palm-city.com.vn/le-trao-chung-nhan-edge/ (link cũ `/le-trao-chung-chi-edge/` tự chuyển sang, giữ UTM). Code: `src/le-trao-chung-nhan-edge/`.
- Ngày sự kiện **Thứ Năm 10.12.2026**, KV mới, tiêu đề 3 dòng "Lễ trao chứng nhận công nhận Palm River đạt chuẩn công trình xanh quốc tế EDGE". Đã bỏ hết nội dung sự kiện cũ (28.10), bỏ mục "Nhu cầu đăng ký", bỏ ô email.
- **Data:** tab "Sales Training Chứng chỉ EDGE" trong Sheet "Data list_Website", qua Apps Script riêng (`apps-script.gs`). Mã ĐK dạng `10-001`, đủ 5 cột UTM, giữ số 0 đầu SĐT, đăng ký trùng SĐT trả lại thư mời cũ.
- **Upload:** FTP bị Imunify360 chặn file `index.html` (lỗi 451) → phải upload qua **File Manager của cPanel**. Đã thêm đúng file này vào Ignore list của Imunify (nên giữ).
- **Còn chờ quyết:** dòng `10-001` (VHD, tên "test") trong tab EDGE có phải test không – nếu phải thì xóa; sheet thừa tạo lúc đầu (ID bắt đầu `1od147m`) có bỏ vào thùng rác không; xác nhận lại cách viết "chứng nhận công nhận" (bị lặp chữ) với bên yêu cầu.

### 3. Trang Chuẩn mực tinh tuyển Palm River
- **Link:** https://palm-city.com.vn/chuan-muc-tinh-tuyen-palm-river/ (link `/chuan-muc-tinh-tuyen/` tự chuyển sang). Code: `src/chuan-muc-tinh-tuyen-palm-river/`.
- Nhân bản từ trang EDGE, tông vàng champagne/nâu, KV mới "08 & 10.12.2026".
- Form có **chọn khung giờ**: 10h30–12h00 Thứ Ba 08.12; 14h00–14h30 Thứ Ba 08.12; 10h30–11h30 Thứ Năm 10.12. Mã ĐK đánh riêng theo ngày (`08-001`, `10-001`). Một SĐT đăng ký được nhiều buổi.
- **Data:** tab "Chuẩn mực tinh tuyển Palm River" trong Sheet "Data list_Website", Apps Script riêng.

### 4. Landing page The Flow of Time (PR x Robb)
- **Link:** https://palm-city.com.vn/the-flow-of-time/ – Code: `src/the-flow-of-time/` (có video KV `kv.mp4`).
- Sự kiện dự kiến 14:30–17:30 Thứ Bảy 12.12.2026 tại Palm River – **chưa xác nhận địa chỉ cụ thể và ngày với khách**.
- Form: khách (họ tên, công việc, sở thích) + CVKD (tên, mã đại lý, email, SĐT). Có **hàng chờ** "Bạn đang đứng sau N người", mã dạng `TF-001`.
- **Data:** tab "PR x Robb – The Flow of Time". Tư vấn xong khách nào thì tick cột Q "Đã tư vấn". **Không xóa dòng khách thật** (hàng chờ tính theo thứ tự dòng).
- Có feedback "video hơi mờ" – chưa thấy ghi nhận đã xử lý.

### 5. Website Rổ hàng Palm City (chat "Website | Rổ hàng")
- Trang live: https://palm-city.com.vn/ro-hang-palm-city/ (+ `admin.php`). Đã tải `index.html`, `bao-gia.html` về `src/ro-hang-palm-city/`.
- Đã viết **`api.php`** cho đối tác lấy riêng bảng rổ hàng (379 căn, lọc theo `status`/`tower`/`code`), mỗi đối tác 1 key riêng (lưu dạng băm ngoài `public_html`), giới hạn 60 lần/phút. **Chưa upload lên host.**
- Cần xác nhận mã trạng thái: `a` còn hàng, `b` giữ chỗ, `s` đã bán, `l` khóa.
- Kết nối host bằng FTPS qua file `~/.netrc-palm` trên Mac (mật khẩu không nằm trong chat/repo). Luôn backup trước khi ghi đè; nếu Imunify chặn (451) thì khôi phục backup, không lách.

### 6. GREENFOOD – trang báo giá (chat "Gfood")
- gfood.com.vn: hosting/DNS/email ở **Mắt Bão**; `gfood.com.vn/admin` chỉ là admin nội dung web, không phải hosting.
- Đã làm trang Google Sites: **https://sites.google.com/view/greenfood-baogia** (thuộc tài khoản quanghaile3001). Dựng bằng khối có sẵn của Sites + nhúng Google Form gốc của GREENFOOD (do khung HTML nhúng bị kẹt cuộn trên mobile). Màu theo logo: xanh #007E12 / #00A818, vàng #FCD200.
- QR code cho link trên: `src/greenfood-bao-gia/QR-greenfood-baogia.png` (xanh), `...-den.png` (đen), `.svg` (vector để in). In tối thiểu 2,5 × 2,5 cm.
- Gợi ý chưa làm: thêm GREENFOOD làm editor / chuyển quyền sở hữu site; nhờ GREENFOOD xóa dòng test "TEST - xoa giup" trong Responses.

### ⚠️ Việc bảo mật nên làm
Trong các chat hôm nay đã dán thẳng một số mật khẩu/token. Nên **đổi** các mục sau rồi cập nhật lại file bí mật trên máy:
- Mật khẩu FTP `dev@palm-city.com.vn`
- Mật khẩu cPanel `palmcomma` và wp-admin `adminPalmCity`
- Meta access token và TikTok App Secret (sau khi đổi, cập nhật `~/.palmcity/secrets.env`)
