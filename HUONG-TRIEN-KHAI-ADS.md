# Palm City - Hướng triển khai setup ads (Claude Code)

Cập nhật: 01/12/2026 23:20 VN

## 1. Hiện trạng đã kiểm

| Hạng mục | Kết quả |
|---|---|
| Meta API | OK 23:16 - token USER valid, có `ads_management`, account PALM CITY, VND, Asia/Ho_Chi_Minh, 5 campaign whitelist đều ACTIVE |
| TikTok API | OK 23:18 - advertiser Palm City, VND, Asia/Ho_Chi_Minh, STATUS_ENABLE; 2 campaign Normal + Giải mã ENABLE |
| Sheet rule | "Palm City \| Set up ads" đọc được: Hướng dẫn FB, FB Change Log, TikTok, TikTok Change Log, Theo dõi setup, Adname Convert, UTM Tracking, RawKPI |
| Mutation | 0 - chỉ GET |

Nguồn cũ (giữ nguyên, không copy secret):
- Project: `C:\Users\pc\Documents\ChatGPT\Palm City 2`
- Token DPAPI: `.secrets\meta-token.dpapi`, `.secrets\tiktok-credentials.dpapi` (chỉ giải mã được bằng Windows user hiện tại)
- Script: `integrations\meta-ads\*.ps1`, `integrations\tiktok-ads\*.ps1`
- Docs lịch sử: `docs\` (~170 file), `AGENTS.md` 80KB, `project.md` 55KB

Lưu ý kỹ thuật:
- Máy không có PowerShell 7 (`pwsh`). `Read-PalmTikTok.ps1` dùng `ConvertTo-Json -AsArray` nên lỗi ở PS 5.1 - cần sửa nhỏ hoặc cài PS7.
- Script TikTok cần `Add-Type -AssemblyName System.Security` khi chạy PS 5.1.

## 2. Quy trình mỗi lượt setup

1. Đọc Sheet (đọc hẹp, xem mục 3): bảng ngân sách + feedback mới + đuôi Change Log.
2. Đọc live API theo whitelist (campaign/adgroup/ad + budget/status).
3. Đối chiếu: post mới đủ điều kiện chưa có ad, mốc Like, room ngân sách.
4. Đề xuất ngắn: việc sẽ làm + trước/sau/chênh lệch tiền. Tăng tiền đáng ngờ - dừng hỏi.
5. Ghi qua API (POST) - không retry mù; lỗi code 17 thì backoff.
6. Readback bằng GET, so với dự kiến.
7. Append Change Log (1 dòng / 1 ad hoặc 1 thay đổi), cập nhật cột D/E bảng ngân sách nếu đổi.

Quy tắc giữ nguyên từ Sheet: ABO, 1 ad = 1 Post ID, naming theo Adname Convert, 4 UTM, CTA Tìm hiểu thêm trên bài gốc FB, mốc Like FB 90/100-400, IG 20-50, báo trước khi OFF, không đụng camp cũ, không lưu token vào Sheet.

## 3. Tối ưu token

Nguyên tắc: token tốn nhất ở việc đọc lại tài liệu dài và JSON thô. Đẩy việc nặng sang script, Claude chỉ đọc kết quả tóm tắt.

### 3.1 Bộ nhớ dự án gọn
- Tạo `CLAUDE.md` ~3-5KB trong thư mục này: rule cốt lõi, ID whitelist, đường dẫn script/secret, cách xưng hô. Tự nạp mỗi chat - thay cho việc đọc AGENTS.md 80KB + project.md 55KB.
- Không đọc `docs\` cũ trừ khi cần tra một sự kiện cụ thể (dùng Grep theo Post ID/ngày, không mở cả file).

### 3.2 Đọc Sheet hẹp
- Tab hướng dẫn hiện ~60 dòng chữ dài, đọc cả tab tốn nhiều token. Chia vùng:
  - Mỗi lượt: chỉ `A4:G12` (bảng ngân sách) + cột G feedback.
  - Rule `A13:G35`: chỉ đọc lại khi Hải báo đổi rule, hoặc khi hash vùng này thay đổi (script lưu hash local).
- Change Log: chỉ đọc 10-20 dòng cuối (biết số dòng qua `COUNTA` hoặc lưu lại dòng cuối lần trước), không đọc cả 800+ dòng.
- Ghi log bằng 1 lệnh `append_values` gộp nhiều dòng.

### 3.3 Script trả tóm tắt, không trả JSON thô
- Mỗi script ghi JSON đầy đủ ra file local, chỉ in ra 10-30 dòng tóm tắt (bảng nhóm/budget/status/diff so với lần trước).
- Một script "snapshot" duy nhất cho cả Meta + TikTok: Graph batch + `fields=` hẹp, lọc whitelist, trả diff so với snapshot trước. Không thay đổi = in "không lệch".
- Insights: `level=adset`, chỉ field cần (spend, impressions, reach, ThruPlay, post engagement), `date_preset=today`.

### 3.4 Chia việc theo model
- Kiểm định kỳ (hourly check, đọc Like, so ngân sách): dùng subagent model rẻ (Haiku/Sonnet) chạy script và trả 5-10 dòng kết luận.
- Quyết định ngân sách, setup mới, xử lý lỗi: chat chính.
- Có thể đặt scheduled task cho lượt kiểm giờ - chỉ báo khi có lệch.

### 3.5 Thói quen chat
- Một chat cho một đợt việc; khi chat dài thì mở chat mới - CLAUDE.md + Sheet đã đủ ngữ cảnh.
- Ưu tiên API, hạn chế browser/screenshot (ảnh rất tốn token). Chỉ dùng UI khi API không hỗ trợ (vd. Like IG gốc).
- Hải gửi brief ngắn theo mẫu: Post ID/link - kênh - objective - nhóm - ngân sách.

## 4. Lịch tự động (Hải chốt 01/12/2026)

- 5 lượt/ngày: giờ hành chính 08:00 - 11:00 - 14:00 - 17:00 (3 tiếng/lượt) + 22:00 kiểm và set bài đăng sau giờ hành chính.
- Mỗi lượt Claude tự chạy (scheduled task trong app Claude), không chờ Hải mở chat:
  1. Chạy script snapshot (0 token) - in tóm tắt: post mới chưa có ad, mốc Like, budget lệch, ad lỗi.
  2. Không có việc - dừng ngay, không ghi log.
  3. Có post mới đủ điều kiện - đọc Sheet vùng hẹp, ghi spec, chạy script setup (validate rồi apply), readback, append Change Log.
  4. Việc cần Hải quyết (OFF theo mốc Like, tăng tiền ngoài room, lỗi API) - không tự làm, ghi vào Change Log/feedback và báo Hải.
- Điều kiện: máy bật và app Claude mở trong giờ chạy.

## 5. Quyết định và vướng mắc (01/12/2026)

- CTA Facebook: token không có quyền sửa bài Page, nên gắn CTA Tìm hiểu thêm + URL 4 UTM trên creative, giữ đúng Post ID gốc. Preview đã có nút.
- CTA Instagram: Hải chốt IG không cần set CTA.
- CTA Facebook: Hải chốt lại 02/12 - BẮT BUỘC CTA cho cả Reach và Video View (bỏ ghi chú "không cần CTA" trước đó).
- Instagram qua API bị chặn lỗi 100/1885183, có hay không CTA đều bị: app Meta 1931839291309081 đang ở chế độ phát triển. Không thiếu quyền token. Cần Hải chuyển app sang Live; sau đó kiểm token rồi set IG bằng API.
- Đã ghi vào Sheet hướng dẫn, mục 09 CTA / URL (C22:F22).
- Hải lưu ý 02/12: bài đã có ads thì thường không gắn thêm CTA lên bài gốc được, phải xóa ads rồi mới gắn. Vì vậy phải gắn CTA lên bài gốc TRƯỚC khi tạo ad đầu tiên.

## 6. Việc cần làm tiếp

- [ ] Tạo `CLAUDE.md` gọn (rule + ID + đường dẫn)
- [ ] Sửa script TikTok chạy được PS 5.1 (hoặc cài PS7)
- [ ] Gộp script snapshot Meta + TikTok trả diff tóm tắt
- [ ] Helper đọc Sheet hẹp + append Change Log
- [ ] Kiểm hạn token Meta (debug_token trả expires 0) và TikTok định kỳ
