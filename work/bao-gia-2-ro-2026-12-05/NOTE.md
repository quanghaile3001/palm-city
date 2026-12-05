# Bảng báo giá 2 rổ - đọc yêu cầu chị Tuyết (05/12/2026)

Nguồn: tin nhắn Zalo + `Palm River_Bảng tính Giá_up 261205.xlsx` (bản sao ở `src/up261205.xlsx`).
So với bản đang chạy trên web: `quote-policy-r12.json` (Excel 261112).

## Chị muốn gì

Tab "Bảng báo giá" trên rổ hàng tách thành 2 nút:

| Nút | Căn áp dụng | Phương án thanh toán (PTTT) |
|---|---|---|
| Bảng báo giá_Rổ hàng chung | Căn thường (không Garden/Duplex/Penthouse) | PATC chuẩn, PATC vay, PATC đặc biệt_Rổ thường (6,5%), PATC nhanh_Rổ thường (13%) |
| Bảng báo giá_Rổ đặc biệt | Duplex, Penthouse (+ Garden?) | PATC chuẩn, PATC vay, PATC đặc biệt_Rổ đặc biệt (6,5%), Nhanh 1 (13%), Nhanh 2 (15%) |

"2 PTTT này áp dụng cho cả 2 rổ" = PATC chuẩn + PATC vay dùng chung. "5 cái sau mới khác" = 5 sheet còn lại chia theo rổ.

## Excel mới so với web hiện tại

- Không đổi: % chiết khấu 7 PATC, tiến độ thanh toán, VAT 10%, PBT 2%, Early Birds, mua sỉ, khách thân thiết, VBTT.
- MỚI - "Ưu đãi Chương trình đặc quyền trải nghiệm", số tiền cố định trừ vào giá, **chỉ áp dụng 05-06/12/2026**, không áp dụng Shoplots:
  - Căn hộ thường <100 m²: 236 triệu - >100 m²: 356 triệu
  - Garden <100 m²: 268 triệu - >100 m²: 468 triệu
  - Penthouse: 2,5 tỷ
  - Sheet rổ thường chỉ chọn được 2 mức căn hộ thường; sheet rổ đặc biệt chỉ chọn Garden/Penthouse; PATC chuẩn/vay chọn được cả 5.
- Nhanh 1/2 rổ đặc biệt: tổng ưu đãi giờ cộng cả dòng 12 (bản cũ bỏ dòng này).
- Sheet rổ thường ghi rõ "không áp dụng căn sân vườn (Garden), Duplex, Penthouse". Web hiện chỉ loại Duplex/Penthouse - **Garden đang được chọn PATC rổ thường, lệch Excel**.

## Cần chị Tuyết chốt trước khi làm

1. Rổ đặc biệt gồm loại căn nào: Duplex + Penthouse + Garden? (PATC đặc biệt ghi có Garden, Nhanh 1/2 ghi chỉ Duplex/Penthouse.) Hay là danh sách căn cụ thể?
2. Duplex có được ưu đãi trải nghiệm không, mức bao nhiêu? (Excel không có dòng Duplex.)
3. Ưu đãi trải nghiệm chỉ 05-06/12: có cần lên web kịp trong 2 ngày này không, hay bỏ qua?
4. VBTT nằm ở nút nào - cả 2 hay chỉ rổ chung?
5. Nút trong chi tiết căn ("Xem bảng báo giá") tự mở đúng rổ theo loại căn - ok?

## Đã làm 05/12 - ưu đãi trải nghiệm (live)

- Chương trình `tiered-trai-nghiem-261205` "Ưu đãi đặc quyền trải nghiệm (không áp dụng Shoplots)", 05-06/12/2026, 5 mức VNĐ cố định; sale tự chọn mức. Quản lý/tắt ở admin > Quản lý ưu đãi.
- File: quote-programs-lib.php (bk_program_tiered + bk_ensure_experience_program), booking-api.php (gọi ensure trong admin_data), booking-quote-promotions-r10.js (mới), admin.php (r9 -> r10). Bản trước ở `base/`.
- Kiểm: node so 7 PATC khớp Excel; live T3-27-04 PATC chuẩn + mức >100 m²: thuần 19.297.926.070 = 22.083.063.000 - 11% - 356tr. Không lỗi console.
- Chưa làm: tự chọn mức theo loại căn/diện tích, chặn Shoplots, Duplex chưa có mức. "Sự kiện mở đặc quyền" vẫn bật.

## Next action

1. Gửi chị Tuyết 5 câu hỏi trên (bản rút gọn trong tin nhắn trả lời Hải).
2. Nếu cần ưu đãi trải nghiệm ngay: làm riêng phần này trước (thêm dòng ưu đãi + bảng mức, tự khóa sau 06/12).
3. Làm 2 nút báo giá: lọc căn + lọc PTTT theo rổ, giữ công thức hiện tại; cập nhật quote-policy sang bản 261205.
4. Test so số với Excel (vài căn thường/Garden/Duplex/Penthouse, đủ 8 phương án), rồi mới đưa lên host.
