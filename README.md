# Do_An_Chuyen_Nganh_Web_TMDT

Website Thương mại điện tử **bán sách**, thanh toán khi nhận hàng (COD).  
Đồ án chuyên ngành – Nhóm 09.

- **Repo:** https://github.com/buivantin/Do_An_Chuyen_Nganh_Web_TMDT
- **Trello:** https://trello.com/b/mLdq6ncl/da-tmdt-bookstore
- **Video demo:** https://drive.google.com/drive/folders/1GMMaSSXy6Trt30DX-MQM5nT3AiCWTZeZ

## 1. Giới thiệu

Đề tài: Website Thương mại điện tử (Bán sách), phạm vi gồm các chức năng bắt buộc TM-01 → TM-15 theo đặc tả yêu cầu 6 đề tài mẫu.  
Kiến trúc: **Controller – Service – Repository**.  
Phân quyền: Khách vãng lai, Khách hàng, Quản trị viên.

### Chức năng chính

| Mã | Chức năng | Phụ trách |
| :--- | :--- | :--- |
| TM-01 | Trang chủ | TV3 |
| TM-02 | Tìm kiếm, lọc sản phẩm | TV3 |
| TM-03 | Chi tiết sách | TV3 |
| TM-04 | Đăng ký, đăng nhập, phân quyền | TV2 |
| TM-05 | Giỏ hàng | TV5 |
| TM-06 | Đặt hàng (COD, transaction) | TV2 |
| TM-07 | Đơn hàng của tôi | TV5 |
| TM-08 | Hồ sơ cá nhân | TV1 |
| TM-11 | Quản lý danh mục | TV4 |
| TM-12 | Quản lý sản phẩm | TV4 |
| TM-13 | Quản lý đơn hàng (Admin) | TV5 |
| TM-14 | Quản lý người dùng (Admin) | TV1 |

## 2. Cài đặt Backend

1. Clone repo: `git clone https://github.com/buivantin/Do_An_Chuyen_Nganh_Web_TMDT`
2. Cài thư viện: `composer install`
3. Tạo file môi trường: `copy .env.example .env` (Windows) hoặc `cp .env.example .env` (Mac/Linux)
4. Sinh khóa: `php artisan key:generate`
5. Cấu hình DB trong `.env`: `DB_DATABASE=bookstore`, `DB_USERNAME=root`, `DB_PASSWORD=`
6. Tạo bảng: `php artisan migrate`
7. Nạp dữ liệu mẫu: `php artisan db:seed`
8. Chạy dự án: `php artisan serve`

## 3. Cài đặt Frontend
```bash
cd frontend
npm install
npm run dev