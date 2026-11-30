FUNCTION PlaceOrder(userId, orderInput):
    BEGIN TRANSACTION
        // 1. Khóa giỏ hàng của người dùng (chặn bấm đúp nút Đặt hàng)
        cartItems <- SELECT * FROM cart_items WHERE user_id = userId ORDER BY id ASC FOR UPDATE
        IF cartItems IS EMPTY:
            ROLLBACK AND THROW Error("Giỏ hàng trống")

        // 2. Khóa danh sách sản phẩm theo ID tăng dần (tránh Deadlock) & kiểm tra tồn kho
        productIds <- ExtractProductIds(cartItems)
        products <- SELECT * FROM products WHERE id IN productIds ORDER BY id ASC FOR UPDATE
        
        subtotal <- 0
        FOR EACH item IN cartItems:
            product <- products[item.product_id]
            IF product NOT FOUND OR product.status != 'active' OR product.stock < item.quantity:
                ROLLBACK AND THROW Error("Sản phẩm không đủ tồn kho hoặc ngừng bán")
            subtotal <- subtotal + (product.price * item.quantity)

        // 3. Khóa và tính giảm giá Voucher trên Server
        discount <- 0
        IF orderInput.voucher_id IS NOT NULL:
            voucher <- SELECT * FROM vouchers WHERE id = orderInput.voucher_id FOR UPDATE
            IF voucher IS VALID FOR (userId, subtotal):
                discount <- CalculateDiscount(voucher, subtotal)
                UPDATE vouchers SET used_count = used_count + 1 WHERE id = voucher.id

        totalAmount <- MAX(0, subtotal - discount) + CalculateShippingFee(orderInput)

        // 4. Lưu đơn hàng & chi tiết đơn hàng (chụp lại đơn giá tại thời điểm mua)
        order <- INSERT INTO orders (user_id, receiver_name, phone, address, total_amount, status = 'pending', ...)
        FOR EACH item IN cartItems:
            product <- products[item.product_id]
            INSERT INTO order_items (order_id = order.id, product_id = product.id, quantity = item.quantity, price = product.price)
            // Trừ tồn kho an toàn (trong OrderService)
            UPDATE products SET stock = stock - item.quantity WHERE id = product.id AND stock >= item.quantity

        // 5. Dọn dẹp giỏ hàng
        DELETE FROM cart_items WHERE user_id = userId
    COMMIT TRANSACTION

    RETURN order
END FUNCTION
