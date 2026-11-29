# AI log – TV1 – Bùi Văn Tín

> Mỗi thành viên một tệp trong `ai-logs/`. Ghi một mục ngay sau mỗi lần dùng AI có ảnh hưởng đến sản phẩm, commit cùng thay đổi liên quan. Cả đồ án tối thiểu 6 mục có nội dung thực chất. Mã mục tăng dần: AI-01, AI-02, ...

| Mục | Thông tin |
| :---- | :---- |
| Họ tên, MSSV | Bùi Văn Tín – 0306241414 |
| Nhóm, đề tài | Nhóm 09 – Thương mại điện tử (Cửa hàng bán sách "Mọt Sách" |
| Vai trò | TV1 – LE (Leader) |
| Công cụ AI dùng | ChatGPT / Gemini / Claude |

## Bảng tổng hợp

| Mã | Ngày | Giai đoạn | Nội dung | Commit / PR |
| :---- | :---- | :---- | :---- | :---- |
| AI-01 | 10/11/2026 | Phân tích yêu cầu | Brainstorm chức năng và rủi ro | PR #1 |
| AI-02 | 10/11/2026 | Lập kế hoạch | Cấu hình file .gitignore | PR #2 |
| AI-03 | 10/11/2026 | Lập kế hoạch | Rà soát quy trình Trello & Git | PR #3 |
| AI-04 | 12/11/2026 | Thiết kế hệ thống | Vẽ Sequence Diagram luồng Đặt hàng | PR #... |
| AI-05 | 17/11/2026 | Gỡ lỗi Frontend | Sửa lỗi mất Token (Lỗi 401) trang Hồ sơ | PR #... |
| AI-06 | 17/11/2026 | Lập trình Frontend | Xây dựng tính năng chọn địa chỉ 3 cấp | PR #... |
| AI-07 | 27/11/2026 | Lập trình Dashboard | Xây dựng Dashboard thống kê cho Admin | PR #93 |
| AI-08 | 29/11/2026 | Tài liệu thiết kế | Cập nhật Use Case và Sequence Diagram | PR #120 |
| AI-09 | 30/11/2026 | Tài liệu | Hoàn thiện Báo cáo và Slide thuyết trình | N/A |

---

### \[AI-01\] Brainstorm chức năng và rủi ro của đề tài
- Ngày / Người dùng: 10/11/2026 / Bùi Văn Tín 
- Công cụ: Gemini/ChatGPT  
- Giai đoạn: Phân tích yêu cầu  
- Task / Commit / PR: [DOC] Đề cương / b9251f8 / PR #1 
- Mục đích: Liệt kê chức năng cần có và rủi ro khi làm đề tài website bán sách trong 3 tuần với 4 người.  
- Prompt chính: "Nhóm 4 sinh viên làm website bán sách trong 3 tuần bằng Laravel và React. Liệt kê chức năng cho khách và quản trị, chia mức bắt buộc/tùy chọn, và 3 rủi ro lớn nhất kèm cách phòng tránh."  
- Kết quả AI trả về: AI liệt kê 15 chức năng. Rủi ro: Quá tải tính năng, xung đột code, thiếu thời gian test.
- Đánh giá: Đúng một phần – AI đề xuất thêm các chức năng ngoài phạm vi như "đa người bán" và "đánh giá shipper".
- Đã chỉnh sửa gì: Loại bỏ chức năng ngoài phạm vi, giữ lại 12 chức năng mức B và 4 chức năng mức C. Bổ sung rủi ro "xung đột Git".
- Cách kiểm chứng: Đối chiếu đặc tả đề tài, thảo luận nhóm, GV duyệt đề cương.
- Tỷ lệ nội dung AI còn giữ lại: 60%  
- Điều học được: Cần giới hạn rõ phạm vi (single-vendor) trong prompt để AI không đề xuất lan man.

### \[AI-02\] Thiết lập cấu hình Git (.gitignore) cho dự án
- Ngày / Người dùng: 10/11/2026 / Bùi Văn Tín 
- Công cụ: Gemini/ChatGPT  
- Giai đoạn: Lập kế hoạch  
- Task / Commit / PR: Tạo file .gitignore / 04de709 / PR #2  
- Mục đích: Viết file .gitignore tránh commit nhầm file rác (vendor, node_modules, .env).
- Prompt chính: "Viết file .gitignore cho dự án kết hợp Laravel 10+ (backend) và React (frontend). Giải thích từng mục."
- Kết quả AI trả về: Cung cấp đầy đủ các file cần ignore cho cả PHP và Node.js.
- Đánh giá: Đúng hoàn toàn. AI hiểu rõ cấu trúc thư mục của cả hai framework.
- Đã chỉnh sửa gì: Giữ nguyên nội dung, chỉ gộp lại thành một file chung.
- Cách kiểm chứng: Đối chiếu với file mẫu .gitignore chính thức trên GitHub.
- Tỷ lệ nội dung AI còn giữ lại: 90%
- Điều học được: AI rất giỏi trong việc tạo các file cấu hình boilerplate.

### \[AI-03\] Rà soát quy trình Trello & Git
- Ngày / Người dùng: 10/11/2026 / Bùi Văn Tín
- Công cụ: Gemini/ChatGPT
- Giai đoạn: Lập kế hoạch
- Task / Commit / PR: Tạo file quy tắc Git / PR #3
- Mục đích: Đảm bảo quy trình làm việc nhóm qua Trello và Git không bị chồng chéo.
- Prompt chính: "Gợi ý quy trình Git Flow cơ bản cho nhóm 5 người mới làm quen, kết hợp với thẻ Trello để tránh xung đột code."
- Kết quả AI trả về: Đề xuất mô hình rẽ nhánh: main -> develop -> feature/xxx.
- Đánh giá: Đúng ý tưởng, nhưng cần điều chỉnh cho khớp với yêu cầu 7 cột trên Trello của môn học.
- Đã chỉnh sửa gì: Áp dụng quy tắc đặt tên nhánh theo mã chức năng và quy định kéo thẻ Trello đúng trạng thái.
- Cách kiểm chứng: Đọc lại file `Huong_dan_Trello_01_ThuongMaiDienTu.pdf`.
- Tỷ lệ nội dung AI còn giữ lại: 70%
- Điều học được: Quy trình làm việc cần được thống nhất ngay từ ngày đầu tiên.

### \[AI-04\] Vẽ Sequence Diagram cho luồng Đặt hàng
- Ngày / Người dùng: 12/11/2026 / Bùi Văn Tín
- Công cụ: Gemini
- Giai đoạn: Thiết kế hệ thống
- Task / Commit / PR: Tạo file sequence-dat-hang.md / 497f33
- Mục đích: Vẽ sơ đồ tuần tự mô tả quá trình đặt hàng, thể hiện rõ Transaction và xử lý lỗi (Rollback).
- Prompt chính: "Viết code PlantUML vẽ sequence diagram cho luồng đặt hàng... Phải có bước kiểm tra tồn kho, tạo đơn, trừ kho, xóa giỏ hàng trong một Transaction và có nhánh Rollback nếu lỗi."
- Kết quả AI trả về: Đoạn code PlantUML mô tả chi tiết các bước từ lúc khách nhấn đặt hàng đến khi COMMIT hoặc ROLLBACK.
- Đánh giá: Rất chính xác về mặt logic kỹ thuật.
- Đã chỉnh sửa gì: Copy code vào Draw.io để render hình ảnh, điều chỉnh lại vị trí các khối.
- Cách kiểm chứng: Đối chiếu lại với yêu cầu TM-NFR1 trong file đặc tả.
- Tỷ lệ nội dung AI còn giữ lại: 90%
- Điều học được: Dùng AI sinh mã PlantUML giúp tiết kiệm 90% thời gian vẽ tay.

### \[AI-05\] Sửa lỗi mất Token (Lỗi 401) khi tải trang Hồ sơ
- Ngày / Người dùng: 17/11/2026 / Bùi Văn Tín
- Công cụ: ChatGPT
- Giai đoạn: Gỡ lỗi Frontend (TM-08)
- Task / Commit / PR: Sửa lỗi xác thực trang Profile / PR #...
- Mục đích: Khắc phục tình trạng trang Account liên tục báo lỗi 401 Unauthorized dù đã đăng nhập.
- Prompt chính: "Tôi dùng React gọi API qua axios, đã lưu user vào localStorage nhưng khi vào trang Profile lại bị lỗi 401 Unauthorized. Nguyên nhân do đâu?"
- Kết quả AI trả về: AI chỉ ra lỗ hổng ở hàm xử lý đăng nhập chỉ lưu `user` mà quên lưu `token` vào `localStorage`.
- Đánh giá: Rất chính xác và đi thẳng vào trọng tâm.
- Đã chỉnh sửa gì: Cập nhật hàm `handleAuthSuccess` trong `MainLayout.jsx` để lưu cả `user` và `token`.
- Cách kiểm chứng: Thực hiện đăng nhập lại, mở DevTools (F12) -> tab Network để kiểm tra request `/api/profile` trả về status `200 OK`.
- Tỷ lệ nội dung AI còn giữ lại: 80%
- Điều học được: AI rất mạnh trong việc khoanh vùng các lỗi logic phổ biến về quản lý phiên đăng nhập.

### \[AI-06\] Xây dựng tính năng chọn địa chỉ 3 cấp (Tỉnh/Quận/Phường)
- Ngày / Người dùng: 17/11/2026 / Bùi Văn Tín
- Công cụ: Gemini
- Giai đoạn: Lập trình Frontend (TM-08)
- Task / Commit / PR: Tích hợp API địa giới hành chính 3 cấp / PR #...
- Mục đích: Xây dựng cụm dropdown chọn địa chỉ 3 cấp tự động tải dữ liệu theo cấp bậc và ghép thành chuỗi địa chỉ hoàn chỉnh.
- Prompt chính: "Viết code React sử dụng axios để call API provinces.open-api.vn... Viết hàm ghép nối Tỉnh/Quận/Phường và số nhà thành một chuỗi địa chỉ hoàn chỉnh."
- Kết quả AI trả về: Đoạn mã React hoàn chỉnh sử dụng `useState`, `useEffect`.
- Đánh giá: Code chạy tốt ngay từ lần đầu, tuy nhiên AI còn thiếu phần ràng buộc UX.
- Đã chỉnh sửa gì: Bổ sung thêm thuộc tính `disabled` vào các thẻ `<select>` để tránh lỗi người dùng thao tác sai thứ tự.
- Cách kiểm chứng: Thao tác chọn địa chỉ thực tế trên giao diện, bấm lưu và kiểm tra dữ liệu trong MySQL.
- Tỷ lệ nội dung AI còn giữ lại: 70%
- Điều học được: Dùng AI tạo khung logic gọi API lồng nhau rất nhanh, nhưng vẫn cần kiểm tra kỹ các trường hợp biên về UI/UX.

### \[AI-07\] Xây dựng Dashboard thống kê cho Admin
- Ngày / Người dùng: 27/11/2026 / Bùi Văn Tín
- Công cụ: Gemini
- Giai đoạn: Lập trình Frontend/Backend (Dashboard)
- Task / Commit / PR: Tích hợp API `/api/admin/dashboard` / [Mã commit] / PR #93
- Mục đích: Hiển thị các thẻ thống kê (Doanh thu, Đơn hàng, Top sách bán chạy) và biểu đồ trực quan cho trang Tổng quan của Admin.
- Prompt chính: "Làm sao để vẽ biểu đồ doanh thu theo tháng trong React? Gợi ý cấu trúc API trả về dữ liệu tổng hợp để vẽ biểu đồ."
- Kết quả AI trả về: Hướng dẫn sử dụng thư viện `recharts`, cung cấp cấu trúc mảng JSON mẫu và gợi ý truy vấn SQL dùng `GROUP BY MONTH`.
- Đánh giá: Rất hữu ích. AI cung cấp đoạn code mẫu để map dữ liệu vào biểu đồ rất nhanh.
- Đã chỉnh sửa gì: Áp dụng vào giao diện, chỉnh lại màu sắc của biểu đồ cho đồng bộ. Viết thêm hàm format tiền VNĐ cho trục tung.
- Cách kiểm chứng: Truy cập trang `/admin`, thay đổi bộ lọc thời gian và kiểm tra số liệu.
- Tỷ lệ nội dung AI còn giữ lại: 75%
- Điều học được: AI rất giỏi trong việc xử lý và định dạng dữ liệu phức tạp để hiển thị lên biểu đồ.

### \[AI-08\] Cập nhật lại Use Case và Sequence Diagram lần cuối
- Ngày / Người dùng: 29/11/2026 / Bùi Văn Tín
- Công cụ: Gemini
- Giai đoạn: Tài liệu thiết kế
- Task / Commit / PR: Cập nhật tài liệu `use-case.md`, `sequence-dat-hang.md` / 580ceb1 / PR #120
- Mục đích: Đồng bộ lại sơ đồ thiết kế cho khớp 100% với các tính năng thực tế đã code trong tuần cuối (Banner, Voucher, Hoàn đơn, Kiểm duyệt).
- Prompt chính: "Cập nhật lại mã PlantUML cho Use Case, thêm chức năng Quản lý Banner, Voucher và Xử lý hoàn đơn cho Admin. Giữ nguyên bố cục cũ."
- Kết quả AI trả về: Đoạn mã PlantUML hoàn chỉnh, sắp xếp các Use Case và mũi tên include/extend rất rõ ràng.
- Đánh giá: Đúng yêu cầu. AI nhớ được ngữ cảnh dự án và phân loại chức năng rất chuẩn.
- Đã chỉnh sửa gì: Dán vào Draw.io, căn chỉnh lại vị trí các khối cho thẳng hàng. Thêm ghi chú về việc không trừ tồn kho ngay vào Sequence Diagram.
- Cách kiểm chứng: So sánh sơ đồ mới với danh sách API và giao diện thực tế.
- Tỷ lệ nội dung AI còn giữ lại: 90%
- Điều học được: Việc cập nhật tài liệu liên tục giúp tài liệu luôn là "nguồn chân lý" cho cả nhóm.

### \[AI-09\] Hoàn thiện Báo cáo và Slide thuyết trình Mốc cuối
- Ngày / Người dùng: 30/11/2026 / Bùi Văn Tín
- Công cụ: ChatGPT
- Giai đoạn: Tài liệu (Báo cáo)
- Task / Commit / PR: Tạo file Word và PPTX / [Mã commit]
- Mục đích: Viết Chương 9 (Phản tư AI) và lên dàn ý cho Slide bảo vệ đồ án 10 phút.
- Prompt chính: "Tóm tắt các mục AI log của nhóm thành 2 trường hợp AI làm tốt và 2 trường hợp AI làm sai để viết chương Phản tư AI. Gợi ý cấu trúc slide bảo vệ đồ án thương mại điện tử trong 10 phút."
- Kết quả AI trả về: Cấu trúc Chương 9 rõ ràng và dàn ý Slide gồm: Tổng quan, Kiến trúc, Demo, Quy trình Git, Kết luận.
- Đánh giá: Code và logic thì AI làm tốt, nhưng viết văn bản phản tư cần giọng văn thật của sinh viên.
- Đã chỉnh sửa gì: Viết lại các đoạn văn bản bằng lời của mình, chỉ giữ lại khung sườn của AI. Tự thiết kế lại giao diện slide bằng Canva.
- Cách kiểm chứng: Đọc lại báo cáo, đảm bảo trích dẫn đúng mục AI log và số liệu thống kê.
- Tỷ lệ nội dung AI còn giữ lại: 50%
- Điều học được: AI có thể giúp lên dàn ý rất nhanh, nhưng phần "hồn" của bài báo cáo phải do con người viết.