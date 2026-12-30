# 0.28.0 (25/12/2026): link bộ sưu tập TikTok

- Trang mẫu xe: nút "Xem video xe thật trên TikTok" dưới nút Đặt lịch và Gọi, mở bộ sưu tập của đúng dòng xe. Xe chưa có bộ riêng thì mở bộ S2Pro và ghi rõ "Các dòng xe đã lắp LED S2Pro".
- Trang chủ (cả 7 ngôn ngữ): khối "Xem mẫu lắp thực tế", có đủ 47 bộ sưu tập công khai, chia theo dòng xe và theo sản phẩm.
- Dữ liệu nằm ở `inc/tiktok.php`: `skb_tt_bo()` là danh sách bộ sưu tập (số là dãy cuối của link), `skb_tt_theo_xe()` nối đường dẫn mẫu xe với bộ sưu tập.
- 0.28.1 (26/12/2026): bộ "Hyundai Elantra" là đời mới (chủ web xác nhận), nối thêm vào trang Elantra 2022-2027. Trang Elantra 2015-2020 chưa có bộ riêng nên dùng bộ S2Pro.
- 0.28.2 (30/12/2026): sửa trang chủ bị dạt ra sát mép trên màn rộng. Nguyên nhân: thừa một thẻ đóng `</div>` ở cuối khối đầu trang trong `front-page.php` (có từ mốc `7e0a306`), làm mọi khối phía dưới rơi ra ngoài khung 1320px. Khối "Từ chọn xe đến sáng đèn" từ 1100px trở lên xếp 4 thẻ một hàng, không ghim, để hết hai khoảng đen lớn; dưới 1100px giữ hiệu ứng trượt ngang. Tệp phải đưa lên: `front-page.php`, `style.css`, `assets/main.js`, `functions.php`.

Tệp phải đưa lên (0.28.0): `inc/tiktok.php` (mới) trước, rồi `style.css`, `inc/da-ngu-tu-dien.php`, `front-page.php`, `single-mau_xe.php`, `functions.php`, sau đó xoá bộ nhớ đệm máy chủ. Nâng `functions.php` trước khi có `inc/tiktok.php` sẽ làm web lỗi.
So với mốc trước: `7e0a306`.

## Tình trạng đưa lên web (26/12/2026)
- Đã đưa lên đủ 6 tệp, đọc lại khớp từng tệp. Web đang chạy 0.28.0.
- Trước đó hosting có chữ mới của ô catalog (bỏ chữ "3D") mà kho chưa có, ở `inc/catalog.php`, `footer.php`, `inc/da-ngu-tu-dien.php`. Kho đã chép lại theo hosting, từ nay hai bên giống nhau ở ba tệp này.
