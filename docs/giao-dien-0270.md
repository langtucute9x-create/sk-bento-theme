# 0.27.1 (22/12/2026): gắn ảnh và gói qua REST, llms.txt tự sinh

Phục vụ việc viết lại toàn bộ bài mẫu xe (hạn 25/12/2026).

## Thay đổi
- Tệp mới `inc/rest-mau-xe.php`, nạp trong `functions.php`.
- Mở trong `/wp-json/wp/v2/mau_xe` (chỉ người có quyền sửa bài đó):
  - meta `_skb_gallery`, `_skb_tam_op`, `_skb_dc_anh_s2pro`, `_skb_dc_anh_s3pro`: ID ảnh cách nhau dấu phẩy, tự bỏ ID không phải ảnh trong Thư viện;
  - meta `_skb_catalog`: đường dẫn trong catalog.sklight.vn;
  - trường `skb_goi`: danh sách gói, ghi qua `skb_goi_luu()` nên giá "từ" tự cập nhật.
- `/llms.txt`: tóm tắt cho các nền tảng AI theo nội dung chủ duyệt 11/11/2026, thêm danh sách mẫu xe đang đăng theo hãng. Không ghi giá. Lưu đệm 1 ngày, đăng hoặc sửa mẫu xe thì sinh lại.
- Các khung trong trang sửa mẫu xe giữ nguyên cách lưu.

## Đưa lên hosting
Web đang chạy 0.26.8 (mốc `3d5d38b`), nhánh này đã gộp tới 0.26.9. Tải lên `wp-content/themes/sk-bento`: `functions.php`, `inc/goi-san-pham.php` (REST album 0.26.9), `inc/rest-mau-xe.php` (mới). So `functions.php` và `inc/goi-san-pham.php` trên hosting với mốc `3d5d38b` trước khi ghi đè. Rồi xoá bộ nhớ đệm máy chủ. Kiểm: mở `https://sklight.vn/llms.txt` thấy tiếng Việt đúng dấu.

Không có tệp `public_html/llms.txt` thật thì theme trả nội dung; nếu sau này đặt tệp thật ở gốc web, máy chủ sẽ trả tệp đó thay cho theme.

**Đã đưa lên hosting 22/12/2026, 21:00**: cả 3 tệp khớp mã kiểm với mốc `a4e4c05`, đã xoá bộ nhớ đệm, `/llms.txt` chạy. Mẫu xe đầu tiên gắn album và tấm ốp 3D qua REST: Camry (ID 102).

## Quay lại
Đưa `functions.php` và `inc/goi-san-pham.php` ở mốc 0.26.8 (`3d5d38b`) lên và xoá `inc/rest-mau-xe.php`.
