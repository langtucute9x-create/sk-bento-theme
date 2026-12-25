# 0.27.2 (22/12/2026): bỏ Thử màu đèn, ảnh S2Pro và S3Pro theo catalog mới

## Thay đổi
- Bỏ "Thử màu đèn" ở đầu trang chủ và trang mẫu xe (nút, script, CSS, bản dịch).
- Ảnh S2Pro, S3Pro: bộ mới trong `assets/img/dc-2612/`, làm từ catalog mới. Thư mục đổi tên để trình duyệt không dùng lại ảnh cũ. `assets/img/dc/` bỏ khỏi kho.
- Mẫu xe chưa có ảnh S2Pro, S3Pro lắp trên xe: cột ảnh hiện đủ ảnh catalog từng gói, thay cho một ảnh chung.

## Đã đổi trong nội dung web (qua REST, không cần tải tệp)
- 33 bài mẫu xe: tờ catalog S2Pro cũ trong bài thay bằng tờ mới cùng số chi tiết. Chữ, giá giữ nguyên.
- Camry (ID 102): album từ 3 lên 19 ảnh trên xe.

## Đưa lên hosting
Web đang chạy 0.27.1. Tải theo thứ tự:
1. Cả thư mục `assets/img/dc-2612/` (ảnh trước, để trang không bị thiếu ảnh).
2. `style.css`, `assets/main.js`, `inc/dung-chung.php`, `inc/tam-op-xe.php`, `inc/da-ngu-tu-dien.php`, `front-page.php`, `single-mau_xe.php`.
3. `functions.php` sau cùng, rồi xoá bộ nhớ đệm máy chủ.

Trước khi ghi đè, so từng tệp với mốc `970e7f1`. Giữ `assets/img/dc/` trên hosting một thời gian cho trang còn trong bộ nhớ đệm.

## Quay lại
Đưa 8 tệp ở mốc `970e7f1` lên; ảnh cũ vẫn còn trên hosting.

## Tình trạng đưa lên web (22/12/2026)
- Đã đưa lên hosting 26 ảnh `assets/img/dc-2612/` và 7 tệp mã, so lại khớp từng tệp. Web đang chạy 0.27.2.
- `inc/da-ngu-tu-dien.php` **chưa đưa lên**: bản trên hosting có chữ mới của hộp link catalog (commit `1851353`, ở nhánh khác, chưa gộp vào nhánh này). Đừng ghi đè tệp này trên hosting bằng bản trong kho trước khi gộp. Các dòng dịch thừa còn trên hosting vô hại.
- `assets/img/dc/` cũ vẫn còn trên hosting để quay lại khi cần.

## Ảnh S2Pro trong nội dung (ngoài theme)
- Thư viện có 9 tờ mới, mã 1665-1673 (18, 19, 20, 24, 22, 26, 28, 30, 32 chi tiết).
- Đã thay tờ cũ trong thân bài của 33 xe; trong ảnh gói, album và ảnh đại diện của 44 xe. Tên gói, giá, chữ trong bài giữ nguyên.
- Hai gói "22 chi tiết" của Santa Fe 2013-2017 và 2017-2019 trước đây gắn nhầm tờ 20 chi tiết, nay đúng tờ 22.

## 0.27.3 (22/12/2026): tờ catalog S2Pro, S3Pro hiện nguyên tờ
- Khung ảnh lớn ở trang mẫu xe dùng ảnh nguyên tờ (1200x1727) thay cho bản cắt phần trên; khung cao theo ảnh, chú thích nằm dưới ảnh. Ảnh trên xe vẫn giữ khung 4:3.
- Tệp phải đưa lên: `style.css`, `assets/main.js`, `inc/dung-chung.php`, `single-mau_xe.php`, rồi `functions.php`.

## 0.27.4 (22/12/2026): bảng chữ trong bài viết
- Bảng có hàng tiêu đề trong bài xe và tin tức có khung, đường kẻ, chữ 14px trên điện thoại. Bảng ghép 2 ảnh (không có tiêu đề) giữ nguyên.
- Tệp phải đưa lên: `style.css`, rồi `functions.php`.
- 0.27.5: cột thứ ba chỉ tô nổi trong bài xe (`.dc-xe-bai`), vì bài tin cũ đặt cột SK ở giữa. Bài xe có bảng so sánh 3 cột thì luôn để cột SK sau cùng.

## 0.27.6 (24/12/2026): số chi tiết tối đa của S2Pro, S3Pro theo từng xe
- Trước đây mọi xe đều hiện đủ S2Pro 18 đến 32 và S3Pro 18 đến 24. Nay trang chỉ hiện các gói xe đó lắp được (nút chọn, khoảng giá, ảnh tờ catalog, danh sách món, bảng so sánh).
- Giới hạn 24/24: XL7, Camry 2018-2024, Camry 2025, Corolla Altis, Corolla Cross, Yaris Cross. Giới hạn 22/22: Vios, VF5. Các xe khác hiện đủ.
- Đổi số ở trang sửa mẫu xe, khung "Dòng dùng chung trên xe này", ô "Số chi tiết tối đa" (qua REST: meta `_skb_dc_toi_da_s2pro`, `_skb_dc_toi_da_s3pro`). Bảng có sẵn nằm ở `skb_dc_toi_da_mac_dinh()`.
- Tệp phải đưa lên: `inc/dung-chung.php`, rồi `functions.php`, sau đó xoá bộ nhớ đệm máy chủ.
