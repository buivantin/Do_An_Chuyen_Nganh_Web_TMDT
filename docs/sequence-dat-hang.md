# Biểu đồ tuần tự (Sequence Diagram) - Luồng Đặt hàng

## 1. Sơ đồ
![Sequence Diagram Đặt hàng](./sequence-dat-hang.png)

## 2. Mô tả luồng hoạt động

Sơ đồ mô tả quá trình Khách hàng thực hiện đặt hàng trên hệ thống. Điểm cốt lõi của luồng này là đảm bảo **tính toàn vẹn dữ liệu** thông qua việc sử dụng Database Transaction, xử lý **Mã giảm giá (Voucher)** chặt chẽ và đặc biệt là cơ chế **trì hoãn trừ tồn kho** (chỉ trừ khi Admin xác nhận đơn).

### Các thành phần tham gia:
- **Khách hàng:** Người thao tác trên giao diện.
- **Giao diện Checkout (React):** Hiển thị form, bắt lỗi đầu vào (validation) và hiển thị Modal xác nhận.
- **OrderController (Backend):** Tiếp nhận request, thực hiện validate phía Server, xử lý logic Transaction và giao tiếp với CSDL.
- **Database (MySQL):** Nơi lưu trữ dữ liệu (Orders, Order_Items, Products, Cart_Items, Vouchers).

### Luồng chính (Thành công):
1. Khách hàng nhập thông tin giao nhận, chọn Voucher, Phương thức thanh toán và nhấn "Xác nhận đặt hàng".
2. Giao diện hiển thị **Modal (Popup) xác nhận** để tránh khách bấm nhầm. Khách hàng phải nhấn "Xác nhận" lần 2 thì mới thực sự gửi đi.
3. Giao diện gửi request `POST /api/orders` (kèm thông tin giao hàng, voucher_id, payment_method) đến Controller.
4. Controller kiểm tra dữ liệu hợp lệ (Tên, SĐT, Địa chỉ).
5. Controller truy vấn CSDL để lấy danh sách `cart_items` và kiểm tra tồn kho (`products`).
6. **Nếu giỏ hàng trống hoặc có sản phẩm hết hàng:** Controller trả về HTTP 422 (Báo lỗi) và giao diện hiển thị thông báo cho khách (Luồng dừng lại).
7. **Nếu hợp lệ:** Controller bắt đầu **Transaction (BEGIN TRANSACTION)**.
8. **(Tùy chọn) Nếu có sử dụng Voucher:** 
   - Controller tìm Voucher trong CSDL và dùng lệnh `lockForUpdate()` (khóa dòng dữ liệu để tránh 2 người dùng cùng lúc làm vượt quá số lượng Voucher).
   - Kiểm tra điều kiện Voucher (Hạn dùng, Đơn tối thiểu, Hạng thành viên).
   - Tính toán số tiền được giảm giá (`discount`).
9. Controller tính `total_amount` = (Tổng tiền sách - Tiền giảm giá) + Phí vận chuyển.
10. Controller thực hiện chuỗi lệnh ghi dữ liệu:
    - `INSERT` vào bảng `orders` (tạo đơn hàng mới với trạng thái `pending`).
    - `UPDATE` bảng `vouchers` (tăng số lượt đã sử dụng) và cập nhật bảng `user_vouchers`.
    - `INSERT` vào bảng `order_items` (lưu lại giá tại thời điểm mua).
    - `DELETE` bảng `cart_items` (xóa giỏ hàng của khách).
11. **LƯU Ý QUAN TRỌNG (Khối Note màu vàng):** Hệ thống **KHÔNG TRỪ TỒN KHO (stock)** của sách ở bước này. Tồn kho chỉ bị trừ khi Admin xác nhận đơn hàng (chuyển trạng thái sang Đang xử lý/Giao hàng).
12. Controller **COMMIT Transaction** để lưu vĩnh viễn các thay đổi vào CSDL.
13. Controller trả về HTTP 201 (Thành công kèm mã đơn hàng).
14. Giao diện hiển thị trang "Đặt hàng thành công" cùng mã đơn để khách hàng biết.

### Luồng ngoại lệ (Thất bại / Lỗi hệ thống):
- Nếu bất kỳ lỗi nào xảy ra trong chuỗi lệnh từ bước 8 đến bước 10 (Ví dụ: Lỗi mất kết nối CSDL, Voucher vừa bị đổi trạng thái):
- Controller sẽ gọi lệnh **ROLLBACK Transaction** để hủy bỏ toàn bộ các thay đổi vừa thực hiện (đảm bảo không tạo ra đơn hàng rác, không bị trừ lượt Voucher oan uổng, và giỏ hàng của khách vẫn được giữ nguyên).
- Hệ thống trả về thông báo lỗi cho Khách hàng.