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

## Làm trên Mac 02/12 (GHI-CHU.md - đọc file này khi bắt đầu chat)
- Đã set 02/12: EDGE (FB nhóm "Real estate x Green Building - HCM" 185k, IG 50k), Golf/Tennis (FB 185k mỗi nhóm, IG 50k mỗi nhóm), Garden/Palmtone vào Lifestyle. TikTok Golf mô phỏng 200k trần tổng. FB Normal 3.942.000/ngày; FB thường 7.322.400/7.500.000 đã duyệt; IG tổng 800k.
- TikTok "Khai mở ánh sáng" bật lại 200k/ngày, trần 400k tổng; `integrations/tt_cap_guard.py` tắt khi ≥390k (chạy 14h/17h/22h).
- Bài VIDEO FB: gắn CTA bằng API (POST /{video_id} call_to_action) thì API báo LEARN_MORE nhưng TRÊN PAGE KHÔNG HIỆN thanh "Tìm hiểu thêm" (Hải phát hiện 02/12, bài Hành trình 1777746496655995). KHÔNG dùng cách này. Kiểm CTA phải nhìn trên page (thanh PALM-CITY.COM.VN + nút Tìm hiểu thêm dưới video), không chỉ tin GET API. Gắn CTA bằng Ads Manager > Cập nhật bài viết. Dấu hiệu API đúng: call_to_action.value có link_format=VIDEO_LPP và attachments.type=video_direct_response (sai: video_inline, không có link_format). Nếu bài đã có CTA kiểu API, nút "Cập nhật bài viết" bị mờ → đổi tạm sang "Xem chi tiết" cập nhật, rồi đổi về "Tìm hiểu thêm" cập nhật (đã làm 02/12 bài Hành trình).
- TikTok campaign Normal 1882313690394658 đã đủ 30 nhóm (giới hạn Smart+). Hải 02/12: KHÔNG xóa adgroup camp cũ - camp đầy thì nhân bản camp mới. Post Normal mới đặt vào **Normal 2 = 1883473367368145** (tạo 02/12 21:05, đang 5/30 nhóm). Camp đầy tiếp → tạo Normal 3, tương tự Giải mã.
- TikTok schedule_start_time là giờ UTC (KHÔNG cộng 7), đặt >= 15-20 phút sau lúc gửi. 02/12 lỗi +7 làm Golf + Hành trình trễ, đã sửa (tt_create_spark.py cũng đã sửa).
- TikTok post ẢNH: identity/video/get KHÔNG trả về → lấy item_id từ trang profile (link /photo/<id>), tạo Smart+ ad ad_format CAROUSEL_ADS bằng API được (02/12). Kiểm post mới TikTok phải gồm cả ảnh.
- TikTok ngân sách trọn đời (BUDGET_MODE_TOTAL) bị từ chối: tối thiểu 5.800.000đ → dùng daily 200k + canh tắt khi chạm 200k tổng.
- API KHÔNG gắn được CTA lên bài ẢNH FB (#100) → gắn qua Ads Manager rồi tạo ad bằng API. Reel IG lỗi 1815279 → upload video vào thư viện ad account bằng API rồi chọn lại.
- Script Python ở `integrations/` đọc token `~/.palmcity/secrets.env` (Mac). Máy Windows dùng .dpapi + PowerShell.
- Change Log Mac ghi tới FB 1003, TikTok 195.

## Lịch
8h - 11h - 14h - 17h - 22h: kiểm post mới FB/IG/TikTok và set theo rule.
