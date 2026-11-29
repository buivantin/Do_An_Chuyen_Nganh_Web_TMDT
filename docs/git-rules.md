# Quy tắc làm việc với Git & GitHub - Nhóm 09

Tài liệu này quy định các nguyên tắc bắt buộc khi làm việc với mã nguồn của dự án để tránh xung đột (conflict) và đảm bảo tiến độ.

## 1. Mô hình phân nhánh (Branching Model)
- `main`: Nhánh chứa sản phẩm chính thức (bản release). **Tuyệt đối không commit trực tiếp lên main.**
- `develop`: Nhánh phát triển chính, nơi tích hợp các chức năng mới.
- `feature/<ten-chuc-nang>`: Nhánh làm tính năng mới (VD: `feature/TM-04-dang-ky`).
- `fix/<ten-loi>`: Nhánh sửa lỗi (VD: `fix/TM-05-loi-gio-hang`).
- `docs/<ten-tai-lieu>`: Nhánh viết tài liệu (VD: `docs/bao-cao-final`).

## 2. Quy tắc viết Commit (Conventional Commits)
Cấu trúc: `<type>(<mã TM>): <mô tả ngắn>`
- `feat`: Thêm tính năng mới (VD: `feat(TM-06): them chuc nang dat hang`)
- `fix`: Sửa lỗi (VD: `fix(TM-04): sua loi mat token`)
- `docs`: Viết tài liệu (VD: `docs: cap nhat README`)
- `chore`: Các việc lặt vặt, cấu hình (VD: `chore(db): them du lieu mau`)

## 3. Quy trình Pull Request (PR)
1. Trước khi code: `git pull origin develop` để lấy code mới nhất.
2. Làm xong: Push nhánh của mình lên GitHub.
3. Tạo PR từ nhánh của mình vào `develop`.
4. Điền đầy đủ mô tả theo **PR Template** (link Trello, ảnh chụp màn hình, mục "Phần có AI hỗ trợ").
5. **Bắt buộc:** Cần ít nhất 1 thành viên khác (TV5 - QA) review và bấm Approve thì mới được Merge.

## 4. Quy tắc ghi log AI
- Mỗi khi dùng AI để sinh mã nguồn, phải ghi lại vào thư mục `ai-logs/` (đúng định dạng mẫu).
- Trong PR, phải đánh dấu rõ đoạn code nào là do AI sinh ra để tiện cho việc kiểm chứng sau này.