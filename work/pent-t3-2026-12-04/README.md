# Pent Tháp 3 - live 04/12/2026

- Thêm 2 căn tầng 35: T3-35-01 (River view, cột 5-4-3) và T3-35-02 (City view, cột 2-1-6), tạo tự động lần đầu admin mở trang (`bk_ensure_extra_units` trong `admin_data`), trạng thái ban đầu `l` (Chưa mở).
- Căn trên tầng dải (bands có nhãn) ở trạng thái `l` bị lọc khỏi `data.php` công khai; phiên admin hợp lệ (cookie PALM_BOOKING) vẫn thấy. Đổi sang `a`/`s` thì public thấy.
- Lưới (`index.html`, `admin.php`): căn trên tầng dải trải hết cột của bên đó, ẩn dải PENT bên đó.
- File sửa: booking-lib.php, booking-api.php, data.php, index.html, admin.php. Bản gốc trong `live/` (hash ở `live.sha256`), bản mới ở `build/`.
- Đã kiểm: FTPS hash khớp; public data.php 379 căn, không có tầng 35, cookie giả không lộ; admin_data chưa login 401. Admin sau đăng nhập (04/12 22:51): 2 căn đã tạo trong DB (381 căn admin), lưới hiện 2 ô xám trải 3 cột, mở trang sửa T3-35-01 đủ form, không lỗi console; public vẫn 379. Lần tạo đầu cần F5 admin mới thấy trên lưới.
- R2 04/12 22:53 (Hải: giữ tên PENT): ô hiển thị "PENT" qua trường tên hiển thị u[7] trong unit_json; mã căn nội bộ vẫn T3-35-01/02. Chỉ sửa booking-lib.php (bản trước ở `booking-lib.v1.php`, r2/). Đã kiểm admin hiện PENT, public 379.
- R3 04/12 22:55 (Hải: áp dụng Tháp 4): thêm T4-35-01 (River) / T4-35-02 (City), tên PENT. Luật ẩn public mở rộng cho mọi tầng dải (kể cả dải không nhãn của Tháp 4). Bản trước `booking-lib.v2.php`, r3/. Đã kiểm admin Tháp 4 hiện PENT, public 379. Dải tầng 35 Tháp 4 trên public vẫn trống chữ như cũ.
- R4 05/12 (chị Tuyết): đổi vị trí Tháp 3 - River view = T3-35-02 (cột 5), City view = T3-35-01 (cột 2). Helper giờ đồng bộ cả u[2] và u[7]. Bản trước `booking-lib.v3.php`, r4/. Đã kiểm: 2 căn chưa có chi tiết/booking nên không phải chuyển dữ liệu; lưới admin đúng bên; public 379. Tháp 4 giữ nguyên (01 River, 02 City).
- R5 05/12 (Hải): Tháp 4 đổi giống Tháp 3 - River = T4-35-02, City = T4-35-01. Bản trước `booking-lib.v4.php`, r5/. T4 chưa có chi tiết/booking. Lúc này T3-35-01 đã được nhân viên chuyển Còn trống + nhập giá nên public 380 căn.
- Rollback: upload lại 5 file trong `live/` (2 dòng bk_units mới vô hại nếu giữ, chỉ public không thấy khi `l`).
