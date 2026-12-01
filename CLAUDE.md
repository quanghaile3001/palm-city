# Palm City ads - rule nạp mỗi chat

Người dùng: Hải. Xưng "mình", gọi "Hải". Trả lời ngắn, tiếng Việt, dùng "-" thay gạch dài.

## BẮT BUỘC trước MỖI lần set ads, kể cả chỉnh tiền/bật/tắt (Hải chốt 02/12/2026)
Sheet "Palm City | Set up ads" (ID 1uPEWphrwCkzWkzs4ZBz6WEnf4-pn5DjOcxj0mDndhbk), tab `FACEBOOK | PALM CITY | 1726961838479335`. Đọc vùng hẹp để tiết kiệm token:
1. Ô G3 "Ngày cập nhật rule". Mốc đã đồng bộ vào file này: **02/12/2026 03:15**. Nếu G3 khác mốc này → đọc lại toàn bộ rule A13:G35, cập nhật CLAUDE.md và sửa mốc ở đây. Nếu giống → không đọc phần rule dài.
2. Luôn đọc: bảng ngân sách A4:G12 + cột G feedback G13:G35.
3. Luôn đọc: 10-20 dòng cuối `FACEBOOK | CHANGE LOG` và `TIKTOK | CHANGE LOG`.
4. Khi tạo ad mới: `Adname Convert`, `UTM Tracking`.
5. Khi chính mình sửa rule trong Sheet: đổi G3 sang thời điểm mới và cập nhật mốc ở mục 1.
Sau khi set: readback bằng API, ghi Change Log 1 dòng / 1 ad hoặc thay đổi. Không ghi đè cột feedback của Hải.

## ⚠ CỰC KỲ QUAN TRỌNG - nhớ mãi (Hải 02/12/2026)
Bài FB đã có ad publish mà bài gốc chưa có CTA thì KHÔNG gắn CTA được nữa - phải xóa ads của bài đó rồi set lại. Vì vậy mỗi bài FB mới: GET bài gốc → gắn CTA lên bài gốc → GET xác nhận có nút → RỒI MỚI tạo ad. Chưa xác nhận có nút thì không publish ad.
CHỈ Facebook cần CTA. Instagram, TikTok và nền tảng khác: không cần CTA, không cần kiểm.

## Rule CTA (Sheet mục 09)
- Facebook Reach + Video View: BẮT BUỘC nút Tìm hiểu thêm + URL palm-city.com.vn kèm 4 UTM, nằm trên CHÍNH bài Page gốc.
- Gắn CTA lên bài gốc TRƯỚC khi tạo ad đầu tiên (qua Ads Manager: bài có sẵn + chọn CTA). Bài đã có ads thì phải xóa ads ở level ad (giữ nhóm), gắn CTA, rồi tạo lại. CTA chỉ trên creative = không đạt.
- Instagram: không cần CTA.

## Cách làm (Hải chốt 02/12/2026)
- Từ 03/12/2026 BẮT BUỘC dùng API. Ads Manager/Chrome chỉ là ngoại lệ đã dùng ngày 02/12.
- Gắn CTA lên bài gốc FB: Ads Manager > tạo ad > Dùng bài viết hiện có > Thêm nút > Cập nhật bài viết (lưu ngay lên bài, không cần đăng ad). Mục tiêu: chuyển sang API khi token có pages_manage_posts.
- IG: API không tạo được creative mới (1885183), nhưng tạo ad bằng API DÙNG LẠI creative_id có sẵn thì được.
- Vướng chỗ nào thì xử lý chỗ đó, không dừng giữa chừng.

## Audience (Hải 02/12/2026, Sheet mục 06)
- Linh động THEO NỘI DUNG POST, cả FB/IG/TikTok: tên tệp "Real estate x <Chủ đề> - <Vùng>" (vd. Giáng sinh → Real estate x Christmas - HCM).
- Targeting = sở thích theo chủ đề + nhóm liên quan, LUÔN KÈM nhóm Bất động sản. Bài cùng chủ đề gom chung tệp; cùng bài 3 kênh dùng chung tên tệp.

## Mục tiêu Facebook (Hải 02/12/2026)
- FB Normal + Giải mã: CHỈ Reach. 2 campaign FB Video View (120252094472420256, 120252059868500256) đã PAUSED. Không set Video View mới cho FB.
- 2 campaign Partnership (Reach 120252201024960256, VV 120252201026390256) giữ nguyên.
- IG Video View (120252059163800256) cũng PAUSED 02/12. IG chỉ còn Engagement.
- 1.010.000đ VV đã chuyển sang Reach (Normal 3.387.000, Giải mã 3.380.400).
- Meta code 17 (giới hạn API) gặp lúc 01:28 02/12: gom lệnh, tránh đọc lặp; gặp thì dừng/backoff.

## TikTok (Hải 02/12/2026)
- Hải chốt 02/12: post TikTok MỚI set đúng 200.000đ TỔNG mỗi post, chi đủ 200k là ngừng. Ưu tiên ngân sách trọn đời (lifetime/total budget) 200k ở cấp nhóm để TikTok tự dừng; nếu không được thì daily + theo dõi rồi tắt khi chạm 200k.
- (Hiểu lại 02/12) Trần là TỔNG CHI CẢ VÒNG ĐỜI mỗi post: tắt khi post chi >150k (tối đa ~200k). Post key CPM tốt có thể tới 400-600k tổng. 02/12 đã tắt 59 ad >150k (TikTok Change Log 192).
- Ads TikTok là Upgraded Smart+: bật/tắt dùng smart_plus/adgroup/status/update (adgroup_ids); ad/status/update và adgroup/status/update thường bị 40002.
- "Post key" = top CPM thấp nhất (Hải chọn 02/12). 02/12 đã nâng 400k: Khám phá màu sắc, Khai mở ánh sáng, Santa gõ cửa (TikTok Change Log 185-191).
- Phần lớn adgroup TikTok là 1 post/nhóm; đổi tiền bằng adgroup/update (fallback smart_plus/adgroup/update nếu 40002).

## Kết nối
- Project cũ + secret DPAPI + script: `C:\Users\pc\Documents\ChatGPT\Palm City 2` (`.secrets\`, `integrations\`). Không copy token ra ngoài.
- Meta: app 1931839291309081, account act_1726961838479335, Page 879135681956336, IG 17841436803626242. TikTok advertiser 7641041856029196305.
- App Meta đang Development: IG qua API bị chặn (1885183). Token mới 02/12/2026 ĐÃ có pages_manage_posts (data access tới 02/03/2027); chưa thử gắn CTA bài gốc bằng API - thử ở bài FB mới đầu tiên (trước khi tạo ad). Bản token cũ: .secrets\meta-token.backup-20261202-0218.dpapi. Chi tiết: `HUONG-TRIEN-KHAI-ADS.md`.
- Máy chỉ có PowerShell 5.1: biến không phân biệt hoa thường; không dùng `$pid`; set TLS 1.2.
- Chrome: dùng profile "via ads Ngân Vy".

## Lịch
8h - 11h - 14h - 17h - 22h: kiểm post mới FB/IG/TikTok và set theo rule.
