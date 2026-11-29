# AI log – TV5 – Bùi Văn Tín

| Mục | Thông tin |
| :---- | :---- |
| Họ tên, MSSV | Bùi Văn Tín – 0306241414 |
| Nhóm, đề tài | Nhóm 09 – Thương mại điện tử (Website bán sách) |
| Vai trò | TV5 – Git & QA (Kiểm thử) |
| Công cụ AI dùng | Gemini / ChatGPT |

## Bảng tổng hợp

| Mã | Ngày | Giai đoạn | Nội dung | Commit / PR |
| :---- | :---- | :---- | :---- | :---- |
| AI-01 | 10/11 | Khởi tạo | Cấu hình .gitignore cho Laravel + React | PR #2 |
| AI-02 | 10/11 | Quy trình | Thiết lập Branch Protection và PR Template | PR #3 |
| AI-03 | 11/11 | Gỡ lỗi | Xử lý lỗi Git "not a git repository" | Commit trực tiếp |
| AI-04 | 11/11 | Kiểm thử | Tạo mẫu Test Case cho chức năng TM-05 | PR #4 |
| AI-05 | 12/11 | Kiểm thử | Tạo Test Case cho chức năng TM-04 (Đăng ký) | PR #5 |
| AI-06 | 17/11 | Gỡ lỗi Git | Xử lý xung đột (Conflict) khi pull nhánh develop | PR #76 |
| AI-07 | 17/11 | Gỡ lỗi BE | Sửa lỗi API 500 cho chức năng Giỏ hàng (TM-05) | PR #76 |
| AI-08 | 27/11 | Gỡ lỗi FE | Đồng bộ trạng thái tìm kiếm, phân trang trên URL | PR #108 |
| AI-09 | 28/11 | Quản lý mã nguồn | Xử lý conflict phức tạp khi Merge code tuần cuối | PR #76 |

---

### [AI-01] Cấu hình file .gitignore cho dự án kết hợp Laravel và React
- Ngày / Người dùng: 10/11/2026 / Bùi Văn Tín
- Công cụ: Gemini / ChatGPT
- Giai đoạn: Khởi tạo dự án
- Task / Commit / PR: Tạo file .gitignore / [Mã commit] / PR #2
- Mục đích: Ngăn chặn việc commit nhầm các thư mục rác (`vendor`, `node_modules`) và các file chứa thông tin bảo mật (`.env`).
- Prompt chính: "Viết file .gitignore cho dự án kết hợp Laravel 10+ (backend) và React (frontend). Giải thích từng mục."
- Kết quả AI trả về: Cung cấp đầy đủ các file cần ignore cho cả PHP và Node.js, kèm chú thích rõ ràng.
- Đánh giá: Đúng hoàn toàn. AI hiểu rõ cấu trúc thư mục của cả hai framework.
- Đã chỉnh sửa gì: Giữ nguyên nội dung, chỉ gộp lại thành một file chung cho gọn.
- Cách kiểm chứng: Đối chiếu với file mẫu .gitignore chính thức trên GitHub của Laravel và Vite/React.
- Tỷ lệ nội dung AI còn giữ lại: 70%
- Điều học được: AI rất giỏi trong việc tạo các file cấu hình boilerplate nhanh chóng.

### [AI-02] Thiết lập quy tắc bảo vệ nhánh (Branch Protection) và mẫu PR
- Ngày / Người dùng: 10/11/2026 / Bùi Văn Tín
- Công cụ: Gemini / ChatGPT
- Giai đoạn: Quản lý dự án
- Task / Commit / PR: Tạo file pull_request_template.md / PR #3
- Mục đích: Đảm bảo mọi thành viên không push trực tiếp vào nhánh `main`/`develop`, bắt buộc phải tạo Pull Request (PR) và có người review.
- Prompt chính: "Làm thế nào để thiết lập Git Flow cơ bản cho nhóm 5 người mới làm quen, kết hợp với thẻ Trello để tránh xung đột code? Cách viết mẫu PR."
- Kết quả AI trả về: Hướng dẫn bật tính năng "Require a pull request before merging" trên GitHub Settings. Gợi ý nội dung mẫu PR.
- Đánh giá: Đúng ý tưởng. Tuy nhiên, AI chưa tính đến việc Trưởng nhóm (Admin) sẽ bị chặn nếu tự merge PR của mình.
- Đã chỉnh sửa gì: Áp dụng quy tắc đặt tên nhánh theo mã chức năng. Thêm tùy chọn **Bypass list** cho tài khoản Admin trên GitHub.
- Cách kiểm chứng: Đọc lại file `Huong_dan_Trello_01_ThuongMaiDienTu.pdf` và thử nghiệm tạo PR thực tế.
- Tỷ lệ nội dung AI còn giữ lại: 75%
- Điều học được: Việc bảo vệ nhánh giúp lịch sử commit sạch sẽ, nhưng cần linh hoạt cấp quyền Admin để không bị kẹt công việc.

### [AI-03] Gỡ lỗi Git "not a git repository"
- Ngày / Người dùng: 11/11/2026 / Bùi Văn Tín
- Công cụ: Gemini / ChatGPT
- Giai đoạn: Lập trình
- Task / Commit / PR: Sửa lỗi Terminal / Commit trực tiếp
- Mục đích: Khắc phục lỗi không thể chạy lệnh `git pull` hoặc `git checkout` khi mới mở Terminal trong VS Code.
- Prompt chính: "Terminal báo lỗi `fatal: not a git repository (or any of the parent directories): .git` khi chạy lệnh git checkout develop. Cách sửa?"
- Kết quả AI trả về: Giải thích lỗi do Terminal đang đứng ở thư mục cha. Hướng dẫn dùng lệnh `cd` để di chuyển vào đúng thư mục dự án.
- Đánh giá: Đúng hoàn toàn.
- Đã chỉnh sửa gì: Chạy lệnh `cd Do_An_Chuyen_Nganh_Web_TMDT` để trỏ đúng vào thư mục gốc của dự án.
- Cách kiểm chứng: Chạy lại lệnh `git status` và thấy thông báo đang ở nhánh `develop`.
- Tỷ lệ nội dung AI còn giữ lại: 65%
- Điều học được: Luôn kiểm tra đường dẫn hiện tại của Terminal trước khi chạy các lệnh Git.

### [AI-04] Tạo mẫu Test Case cho chức năng TM-05
- Ngày / Người dùng: 11/11/2026 / Bùi Văn Tín
- Công cụ: Gemini
- Giai đoạn: Kiểm thử
- Task / Commit / PR: Tạo file test-cases.md / PR #4
- Mục đích: Tạo 5 test case mẫu cho chức năng Giỏ hàng (TM-05) dựa trên tiêu chí chấp nhận.
- Prompt chính: "Tạo 5 test case mẫu cho chức năng Giỏ hàng trong website thương mại điện tử..."
- Kết quả AI trả về: AI đưa ra 5 kịch bản (thêm thành công, thêm vượt tồn kho, sửa số lượng, sửa vượt tồn kho, xóa).
- Đánh giá: Đúng ý tưởng, nhưng cần điều chỉnh lại cột "Dữ liệu" để khớp với đặc tả của nhóm.
- Đã chỉnh sửa gì: Thêm dữ liệu giả định cụ thể, sửa lại các bước cho rõ ràng hơn.
- Cách kiểm chứng: Đối chiếu với tiêu chí chấp nhận của TM-05 trong file `01_Dac_ta_yeu_cau...pdf`.
- Tỷ lệ nội dung AI còn giữ lại: 80%
- Điều học được: AI tạo kịch bản test rất nhanh, nhưng người test (QA) phải là người cung cấp dữ liệu đầu vào thực tế.

### [AI-05] Tạo Test Case cho chức năng TM-04 (Đăng ký)
- Ngày / Người dùng: 12/11/2026 / Bùi Văn Tín
- Công cụ: Gemini
- Giai đoạn: Kiểm thử (QA)
- Task / Commit / PR: Cập nhật file test-cases.md / PR #5
- Mục đích: Viết các kịch bản kiểm thử (Test Case) cho chức năng Đăng ký tài khoản, bao phủ các trường hợp biên và bảo mật.
- Prompt chính: "Hãy tạo 5 test case cho chức năng Đăng ký tài khoản... Nhớ có trường hợp nhập email đã tồn tại và mật khẩu quá ngắn."
- Kết quả AI trả về: 5 kịch bản test rất chi tiết.
- Đánh giá: Đúng, bao quát được các trường hợp cơ bản.
- Đã chỉnh sửa gì: Thêm bước kiểm tra "Mật khẩu phải được băm (bcrypt) dưới CSDL" vào kết quả mong đợi để tăng tính bảo mật.
- Cách kiểm chứng: Đối chiếu với danh sách tiêu chí chấp nhận của TM-04.
- Tỷ lệ nội dung AI còn giữ lại: 85%
- Điều học được: Vai trò của QA là phải bổ sung các góc nhìn về bảo mật mà AI có thể bỏ sót.

### [AI-06] Xử lý xung đột (Conflict) khi gộp nhánh develop
- Ngày / Người dùng: 17/11/2026 / Bùi Văn Tín
- Công cụ: ChatGPT
- Giai đoạn: Quản lý mã nguồn (Git)
- Task / Commit / PR: Merge nhánh `feature/TM-05-gio-hang` / cf15798 / PR #76
- Mục đích: Giải quyết lỗi xung đột (CONFLICT) ở các file `app.jsx`, `Account.jsx` khi kéo code mới nhất.
- Prompt chính: "Git báo lỗi CONFLICT (content) ở file app.jsx và Account.jsx sau khi chạy git pull. Làm sao để gộp code an toàn?"
- Kết quả AI trả về: Hướng dẫn mở file, tìm các dấu `<<<<<<<`, giữ lại code hợp lệ của cả 2 bên và xóa các dấu này đi.
- Đánh giá: Đúng quy trình. AI cung cấp các bước xử lý conflict chuẩn xác.
- Đã chỉnh sửa gì: Tự mở VS Code, so sánh code của mình và code của TV3, gộp các component lại với nhau logic nhất.
- Cách kiểm chứng: Chạy `npm run dev` không báo lỗi cú pháp, giao diện hiển thị đầy đủ và push lên GitHub thành công.
- Tỷ lệ nội dung AI còn giữ lại: 90% (AI chỉ hướng dẫn lý thuyết, việc gộp code thực tế do mình tự quyết định).
- Điều học được: Bình tĩnh đọc hiểu code của cả 2 bên trước khi gộp.

### [AI-07] Sửa lỗi API 500 (Internal Server Error) của chức năng Giỏ hàng
- Ngày / Người dùng: 17/11/2026 / Bùi Văn Tín
- Công cụ: Gemini
- Giai đoạn: Gỡ lỗi Backend (TM-05)
- Task / Commit / PR: Cập nhật CartController / de6f158 / PR #76
- Mục đích: Khắc phục lỗi không thể lấy dữ liệu giỏ hàng, khiến số lượng trên icon Giỏ hàng luôn hiển thị sai hoặc bị trống.
- Prompt chính: "Gọi API GET /api/cart bị lỗi 500. Kiểm tra log thấy báo 'Method App\Http\Controllers\Api\CartController::index does not exist'. Cách sửa?"
- Kết quả AI trả về: AI giải thích rằng Controller được khai báo trong Route nhưng chưa hề viết hàm `index()` để xử lý dữ liệu trả về. Cung cấp code mẫu hàm `index()` gọi tới `CartService`.
- Đánh giá: Chỉ ra chính xác nguyên nhân gốc rễ (thiếu hàm).
- Đã chỉnh sửa gì: Bổ sung hàm `index()` và hàm `update()`, `destroy()` vào `CartController`. Viết thêm các hàm tương ứng trong `CartService`.
- Cách kiểm chứng: Bấm thêm sách vào giỏ, icon Giỏ hàng lập tức cập nhật số lượng. Vào trang `/cart` hiển thị đúng danh sách và tổng tiền.
- Tỷ lệ nội dung AI còn giữ lại: 85%
- Điều học được: Luôn kiểm tra đầy đủ các hàm của Controller khi khai báo Route.

### [AI-08] Gỡ lỗi và đồng bộ trạng thái tìm kiếm, phân trang trên URL
- Ngày / Người dùng: 27/11/2026 / Bùi Văn Tín
- Công cụ: Gemini
- Giai đoạn: Gỡ lỗi Frontend (TM-02)
- Task / Commit / PR: Sửa lỗi tìm kiếm, lọc / d914550 / PR #108
- Mục đích: Khắc phục lỗi khi F5 trang tìm kiếm thì bộ lọc bị mất, đồng thời đồng bộ các tham số (keyword, category, sort, page) lên URL.
- Prompt chính: "Làm sao để giữ lại trạng thái bộ lọc khi tải lại trang trong React? Hướng dẫn dùng useSearchParams của react-router-dom."
- Kết quả AI trả về: Hướng dẫn sử dụng hook `useSearchParams` để đọc/ghi các tham số trực tiếp trên URL, kết hợp với `useEffect` để gọi lại API mỗi khi URL thay đổi.
- Đánh giá: Rất chính xác. Giải pháp URL state giúp trải nghiệm người dùng tốt hơn hẳn.
- Đã chỉnh sửa gì: Áp dụng vào component `ProductList.jsx`, cấu hình lại Axios để gửi đúng params. Sửa lại logic hàm `debounce` cho ô tìm kiếm.
- Cách kiểm chứng: Gõ tìm kiếm, chọn danh mục -> F5 lại trang, thấy bộ lọc vẫn giữ nguyên. Copy link gửi sang tab ẩn danh vẫn ra đúng kết quả.
- Tỷ lệ nội dung AI còn giữ lại: 85%
- Điều học được: AI rất giỏi xử lý các logic liên quan đến routing và state trong React.

### [AI-09] Xử lý xung đột (Conflict) phức tạp khi Merge code tuần cuối
- Ngày / Người dùng: 28/11/2026 / Bùi Văn Tín
- Công cụ: ChatGPT
- Giai đoạn: Quản lý mã nguồn (Git)
- Task / Commit / PR: Fix conflict `app.jsx`, `routes/api.php` / cf15798 / PR #76
- Mục đích: Giải quyết xung đột khi gộp code của TV4 (Dashboard), TV2 (Voucher, Order) và code của bản thân (Giỏ hàng, Hồ sơ) vào nhánh develop.
- Prompt chính: "File app.jsx bị conflict rất nhiều dấu <<<<<<<. Có cách nào để gộp code của nhiều nhánh mà không bị mất tính năng không?"
- Kết quả AI trả về: Khuyên dùng giao diện Merge Editor của VS Code để dễ nhìn. Hướng dẫn đọc hiểu Current Change (của mình) và Incoming Change (của người khác) để chọn Accept Both hoặc tự chỉnh sửa.
- Đánh giá: Rất thực tế. AI hướng dẫn cách xử lý conflict an toàn, tránh ghi đè code của đồng đội.
- Đã chỉnh sửa gì: Mở VS Code, gộp toàn bộ các Route và Import của cả 3 người. Kiểm tra lại từng dòng xem có bị trùng lặp không.
- Cách kiểm chứng: Chạy `npm run dev` và `php artisan serve`, truy cập vào tất cả các trang (Admin, Giỏ hàng, Trang chủ) để đảm bảo không bị trắng trang hay lỗi 500.
- Tỷ lệ nội dung AI còn giữ lại: 90%
- Điều học được: Conflict là cơ hội để rà soát lại code, đảm bảo mọi người đang hiểu đúng cấu trúc dự án.