<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Review;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrderController extends Controller
{
    /**
     * Quy đổi mốc chi tiêu tích lũy sang cấp bậc thành viên (khớp 100% với Frontend UserManagement.jsx):
     * - Cấp 1 (Mầm Sách): < 300.000đ
     * - Cấp 2 (Người Đọc): >= 300.000đ
     * - Cấp 3 (Tri Thức): >= 800.000đ
     * - Cấp 4 (Học Giả): >= 1.800.000đ
     * - Cấp 5 (Đại Sứ Tri Thức): >= 3.500.000đ
     */
    private function calculateTierBySpent(float $totalSpent): int
    {
        if ($totalSpent >= 3500000) {
            return 5; // Đại Sứ Tri Thức
        }
        if ($totalSpent >= 1800000) {
            return 4; // Học Giả
        }
        if ($totalSpent >= 800000) {
            return 3; // Tri Thức
        }
        if ($totalSpent >= 300000) {
            return 2; // Người Đọc
        }

        return 1; // Mầm Sách
    }

    /**
     * Hoàn trả lượt sử dụng voucher khi đơn hàng bị hủy
     */
    private function releaseOrderVoucher(Order $order): void
    {
        if (!Schema::hasColumn('orders', 'voucher_id') || empty($order->voucher_id)) {
            return;
        }

        $voucher = Voucher::lockForUpdate()->find($order->voucher_id);
        if (!$voucher) {
            return;
        }

        if ($voucher->used_count > 0) {
            $voucher->decrement('used_count');
        }

        if ($order->user_id && Schema::hasTable('user_vouchers')) {
            DB::table('user_vouchers')
                ->where('voucher_id', $voucher->id)
                ->where('user_id', $order->user_id)
                ->update(['used_at' => null, 'updated_at' => now()]);
        }
    }

    /**
     * Cập nhật chi tiêu tích lũy & tự động thăng hạng thành viên khi đơn hàng hoàn thành
     */
    private function syncUserMembershipOnCompleted(Order $order): void
    {
        if (!$order->user_id || !Schema::hasColumn('users', 'total_spent')) {
            return;
        }

        $user = User::lockForUpdate()->find($order->user_id);
        if (!$user || $user->role === 'admin') {
            return;
        }

        $orderNetAmount = max(0, (float) $order->total_amount - (float) ($order->shipping_fee ?? 0));
        $newTotalSpent = (float) $user->total_spent + $orderNetAmount;
        $newTier = $this->calculateTierBySpent($newTotalSpent);

        $user->update([
            'total_spent'     => $newTotalSpent,
            'membership_tier' => max((int) $user->membership_tier, $newTier),
        ]);
    }

    /**
     * Hoàn trừ chi tiêu tích lũy & cập nhật lại cấp bậc khi đơn đã hoàn thành bị trả hàng (returned)
     */
    private function revertUserMembershipOnReturned(Order $order): void
    {
        if (!$order->user_id || !Schema::hasColumn('users', 'total_spent')) {
            return;
        }

        $user = User::lockForUpdate()->find($order->user_id);
        if (!$user || $user->role === 'admin') {
            return;
        }

        $orderNetAmount = max(0, (float) $order->total_amount - (float) ($order->shipping_fee ?? 0));
        $newTotalSpent = max(0, (float) $user->total_spent - $orderNetAmount);
        $recalculatedTier = $this->calculateTierBySpent($newTotalSpent);

        $user->update([
            'total_spent'     => $newTotalSpent,
            'membership_tier' => $recalculatedTier,
        ]);
    }

    /**
     * 1. Tự động hoàn thành đơn "delivered" sau 3 ngày nếu không hoàn đơn
     * 2. Tự động hủy đơn "pending" quá 5 ngày Admin chưa xác nhận & trả sản phẩm về giỏ hàng
     */
    private function runScheduledOrderChecks(): void
    {
        // A. Tự động hoàn thành đơn đã giao quá 3 ngày
        if (Schema::hasColumn('orders', 'delivered_at')) {
            $threeDaysAgo = Carbon::now()->subDays(3);
            $ordersToComplete = Order::where('status', 'delivered')
                ->where(function ($q) use ($threeDaysAgo) {
                    $q->where('delivered_at', '<=', $threeDaysAgo)
                      ->orWhere(function ($q2) use ($threeDaysAgo) {
                          $q2->whereNull('delivered_at')
                             ->where('updated_at', '<=', $threeDaysAgo);
                      });
                })
                ->get();

            foreach ($ordersToComplete as $deliveredOrder) {
                DB::transaction(function () use ($deliveredOrder) {
                    $lockedOrder = Order::lockForUpdate()->find($deliveredOrder->id);
                    if (!$lockedOrder || $lockedOrder->status !== 'delivered') {
                        return;
                    }

                    $wasAlreadyCompleted = Schema::hasColumn('orders', 'completed_at')
                        && !empty($lockedOrder->completed_at);

                    $completeData = ['status' => 'completed'];
                    if (Schema::hasColumn('orders', 'completed_at')) {
                        $completeData['completed_at'] = Carbon::now();
                    }
                    $lockedOrder->update($completeData);

                    if (!$wasAlreadyCompleted) {
                        $this->syncUserMembershipOnCompleted($lockedOrder);
                    }
                });
            }
        }

        // B. Tự động trả đơn về giỏ hàng nếu Admin không xác nhận trong vòng 5 ngày
        $fiveDaysAgo = Carbon::now()->subDays(5);
        $expiredPendingOrders = Order::with('items')
            ->where('status', 'pending')
            ->where('created_at', '<=', $fiveDaysAgo)
            ->get();

        foreach ($expiredPendingOrders as $order) {
            DB::transaction(function () use ($order) {
                $lockedOrder = Order::with('items')->lockForUpdate()->find($order->id);
                if (!$lockedOrder || $lockedOrder->status !== 'pending') {
                    return;
                }

                foreach ($lockedOrder->items as $item) {
                    $existingCart = DB::table('cart_items')
                        ->where('user_id', $lockedOrder->user_id)
                        ->where('product_id', $item->product_id)
                        ->first();

                    if ($existingCart) {
                        DB::table('cart_items')
                            ->where('id', $existingCart->id)
                            ->increment('quantity', $item->quantity);
                    } else {
                        DB::table('cart_items')->insert([
                            'user_id' => $lockedOrder->user_id,
                            'product_id' => $item->product_id,
                            'quantity' => $item->quantity,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                $this->releaseOrderVoucher($lockedOrder);

                $expireMessage = '[Hệ thống] Đơn hàng chưa được xử lý trong vòng 5 ngày nên đã tự động hủy và trả sản phẩm về giỏ hàng của bạn.';
                $newNote = trim(($lockedOrder->note ? $lockedOrder->note . ' | ' : '') . $expireMessage);

                $lockedOrder->update([
                    'status' => 'cancelled',
                    'note' => $newNote,
                ]);
            });
        }
    }

    /**
     * Đặt hàng (POST /api/orders)
     * Tính đơn giá thực tế sau giảm giá sản phẩm & xác thực tuyệt đối Voucher ở Backend
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $receiverName = trim((string) ($request->input('receiver_name') ?? $request->input('shipping_name') ?? $request->input('name') ?? ''));
        $phone = trim((string) ($request->input('phone') ?? $request->input('shipping_phone') ?? $request->input('receiver_phone') ?? ''));
        $address = trim((string) ($request->input('address') ?? $request->input('shipping_address') ?? $request->input('receiver_address') ?? ''));

        if ($receiverName === '' || $phone === '' || $address === '') {
            return response()->json([
                'message' => 'Vui lòng cung cấp đầy đủ họ tên, số điện thoại và địa chỉ giao hàng.',
            ], 422);
        }

        $selectColumns = [
            'cart_items.product_id',
            'cart_items.quantity',
            'products.name as product_name',
            'products.price',
            'products.stock',
        ];
        if (Schema::hasColumn('products', 'discount')) {
            $selectColumns[] = 'products.discount';
        }
        if (Schema::hasColumn('products', 'discount_percent')) {
            $selectColumns[] = 'products.discount_percent';
        }

        $cartItems = DB::table('cart_items')
            ->join('products', 'cart_items.product_id', '=', 'products.id')
            ->where('cart_items.user_id', $user->id)
            ->select($selectColumns)
            ->get()
            ->map(function ($item) {
                $rawPrice = (float) ($item->price ?? 0);
                $discountPercent = min(100, max(0, (float) ($item->discount ?? $item->discount_percent ?? 0)));
                $item->unit_price = $discountPercent > 0
                    ? (float) round($rawPrice * (1 - $discountPercent / 100))
                    : $rawPrice;
                return $item;
            });

        if ($cartItems->isEmpty()) {
            return response()->json([
                'message' => 'Giỏ hàng của bạn đang trống.',
            ], 422);
        }

        // Chặn số lượng âm hoặc vượt tồn kho kể cả khi gửi request giả mạo qua F12
        foreach ($cartItems as $item) {
            if ((int) $item->quantity <= 0) {
                return response()->json([
                    'message' => 'Số lượng sản phẩm trong giỏ hàng không hợp lệ.',
                ], 422);
            }
            if ($item->stock < $item->quantity) {
                return response()->json([
                    'message' => "Ấn phẩm \"{$item->product_name}\" chỉ còn {$item->stock} cuốn trong kho.",
                ], 422);
            }
        }

        $subtotal = (float) $cartItems->sum(fn ($i) => $i->unit_price * $i->quantity);

        // Tự tính phí vận chuyển trên Server theo phương thức giao hàng (chống sửa F12)
        $shippingMethod = (string) $request->input('shipping_method', 'standard');
        $shippingFee = $shippingMethod === 'express' ? 35000.0 : 0.0;

        $voucherIdInput = $request->input('voucher_id');
        $voucherCodeInput = trim((string) ($request->input('voucher_code') ?? $request->input('code') ?? ''));

        try {
            $order = DB::transaction(function () use (
                $user,
                $receiverName,
                $phone,
                $address,
                $cartItems,
                $request,
                $subtotal,
                $shippingFee,
                $voucherIdInput,
                $voucherCodeInput
            ) {
                $discount = 0.0;
                $appliedVoucher = null;

                // Kiểm tra & khóa voucher trên Server (bỏ qua hoàn toàn discount_amount giả mạo từ Client)
                if (!empty($voucherIdInput) || $voucherCodeInput !== '') {
                    $voucherQuery = Voucher::lockForUpdate();
                    if (!empty($voucherIdInput)) {
                        $appliedVoucher = $voucherQuery->find((int) $voucherIdInput);
                    } else {
                        $appliedVoucher = $voucherQuery->where('code', strtoupper($voucherCodeInput))->first();
                    }

                    if (!$appliedVoucher) {
                        abort(422, 'Mã giảm giá không tồn tại hoặc đã bị xóa.');
                    }

                    $alreadyUsedInOrders = Order::where('user_id', $user->id)
                        ->where('voucher_id', $appliedVoucher->id)
                        ->where('status', '!=', 'cancelled')
                        ->exists();

                    $alreadyUsedInPivot = Schema::hasTable('user_vouchers')
                        && DB::table('user_vouchers')
                            ->where('voucher_id', $appliedVoucher->id)
                            ->where('user_id', $user->id)
                            ->whereNotNull('used_at')
                            ->exists();

                    if ($alreadyUsedInOrders || $alreadyUsedInPivot) {
                        abort(422, 'Bạn đã sử dụng voucher này rồi.');
                    }

                    $check = $appliedVoucher->validateForUser($user, $subtotal);
                    if (!$check['valid']) {
                        abort(422, $check['message']);
                    }

                    $discount = $appliedVoucher->calculateDiscount($subtotal);
                }

                $totalAmount = max(0, $subtotal - $discount) + $shippingFee;

                $orderData = [
                    'user_id' => $user->id,
                    'receiver_name' => $receiverName,
                    'phone' => $phone,
                    'address' => $address,
                    'payment_method' => $request->input('payment_method', 'cod'),
                    'shipping_fee' => $shippingFee,
                    'total_amount' => $totalAmount,
                    'note' => $request->input('note') ?? $request->input('notes'),
                    'status' => 'pending',
                ];

                if (Schema::hasColumn('orders', 'discount_amount')) {
                    $orderData['discount_amount'] = $discount;
                }
                if (Schema::hasColumn('orders', 'voucher_id')) {
                    $orderData['voucher_id'] = $appliedVoucher?->id;
                }

                $order = Order::create($orderData);

                if (Schema::hasColumn('orders', 'order_code') && empty($order->getRawOriginal('order_code'))) {
                    $order->order_code = '#MS' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
                    $order->save();
                }

                // Cập nhật lượt đã sử dụng của Voucher & đánh dấu đã dùng trong user_vouchers
                if ($appliedVoucher) {
                    $appliedVoucher->increment('used_count');
                    if (Schema::hasTable('user_vouchers')) {
                        DB::table('user_vouchers')
                            ->where('voucher_id', $appliedVoucher->id)
                            ->where('user_id', $user->id)
                            ->update(['used_at' => now(), 'updated_at' => now()]);
                    }
                }

                foreach ($cartItems as $item) {
                    DB::table('order_items')->insert([
                        'order_id' => $order->id,
                        'product_id' => $item->product_id,
                        'quantity' => $item->quantity,
                        'price' => $item->unit_price,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // Chỉ xóa giỏ hàng, KHÔNG trừ stock ở đây (chỉ trừ khi Admin xác nhận đơn)
                DB::table('cart_items')->where('user_id', $user->id)->delete();

                return $order->load(['items.product']);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }

        return response()->json([
            'message' => 'Đặt hàng thành công! Đơn hàng đang chờ quản trị viên xác nhận.',
            'data' => $order,
            'order' => $order,
        ], 201);
    }

    /**
     * Danh sách đơn hàng của User (GET /api/orders)
     */
    public function index(Request $request)
    {
        $this->runScheduledOrderChecks();

        $user = $request->user();

        $orders = Order::with(['items.product'])
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get();

        // Lấy toàn bộ review của user theo từng cặp order_id + product_id
        $userReviews = Review::where('user_id', $user->id)
            ->whereNotNull('order_id')
            ->get()
            ->keyBy(fn ($r) => $r->order_id . '_' . $r->product_id);

        $orders->each(function ($order) use ($userReviews) {
            $order->items->each(function ($item) use ($order, $userReviews) {
                $key = $order->id . '_' . $item->product_id;
                $item->setAttribute('review', $userReviews->get($key));
            });
        });

        return response()->json([
            'data' => $orders,
        ]);
    }

    /**
     * Chi tiết 1 đơn hàng của User (GET /api/orders/{id})
     */
    public function show(Request $request, $id)
    {
        $this->runScheduledOrderChecks();

        $order = Order::with(['items.product'])
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json([
            'data' => $order,
        ]);
    }

    /**
     * Khách hàng hủy đơn khi đang chờ xác nhận (POST /api/orders/{id}/cancel)
     */
    public function cancel(Request $request, $id)
    {
        try {
            $order = DB::transaction(function () use ($request, $id) {
                $order = Order::where('user_id', $request->user()->id)
                    ->lockForUpdate()
                    ->findOrFail($id);

                if ($order->status !== 'pending') {
                    abort(422, 'Chỉ có thể hủy đơn hàng khi đang ở trạng thái Chờ xác nhận.');
                }

                $this->releaseOrderVoucher($order);
                $order->update(['status' => 'cancelled']);

                return $order->fresh(['items.product']);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }

        return response()->json([
            'message' => 'Đã hủy đơn hàng thành công.',
            'data' => $order,
        ]);
    }

    /**
     * Khách hàng gửi Form yêu cầu hoàn đơn / đổi trả trong vòng 3 ngày (POST /api/orders/{id}/return)
     */
    public function requestReturn(Request $request, $id)
    {
        $this->runScheduledOrderChecks();

        $order = Order::where('user_id', $request->user()->id)->findOrFail($id);

        if (!in_array($order->status, ['delivered', 'completed'], true)) {
            return response()->json([
                'message' => 'Chỉ có thể yêu cầu hoàn đơn đối với đơn hàng đã giao.',
            ], 422);
        }

        $deliveredTime = ($order->delivered_at ?? null)
            ?? ($order->completed_at ?? null)
            ?? $order->updated_at;

        if ($deliveredTime && Carbon::parse($deliveredTime)->addDays(3)->isPast()) {
            return response()->json([
                'message' => 'Đã quá thời hạn 3 ngày kể từ khi nhận hàng, không thể gửi yêu cầu hoàn đơn.',
            ], 422);
        }

        $validated = $request->validate([
            'return_type' => 'required|in:refund,exchange',
            'return_reason' => 'required|string|min:10|max:1000',
            'images.*' => 'nullable|image|max:5120',
        ], [
            'return_reason.required' => 'Vui lòng nhập lý do hoàn đơn / mô tả lỗi sản phẩm.',
            'return_reason.min' => 'Vui lòng mô tả chi tiết ít nhất 10 ký tự.',
        ]);

        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $path = $file->store('returns', 'public');
                $imagePaths[] = '/storage/' . $path;
            }
        }

        $updateData = ['status' => 'return_requested'];
        if (Schema::hasColumn('orders', 'return_type')) {
            $updateData['return_type'] = $validated['return_type'];
        }
        if (Schema::hasColumn('orders', 'return_reason')) {
            $updateData['return_reason'] = $validated['return_reason'];
        }
        if (Schema::hasColumn('orders', 'return_images')) {
            $updateData['return_images'] = $imagePaths;
        }
        if (Schema::hasColumn('orders', 'return_requested_at')) {
            $updateData['return_requested_at'] = Carbon::now();
        }

        $order->update($updateData);

        return response()->json([
            'message' => 'Đã gửi yêu cầu hoàn đơn thành công. Cửa hàng sẽ liên hệ với bạn sớm nhất!',
            'data' => $order->fresh(['items.product']),
        ]);
    }

    /**
     * Khách hàng chủ động bấm "Đã nhận hàng & Hoàn thành"
     */
    public function confirmCompleted(Request $request, $id)
    {
        try {
            $order = DB::transaction(function () use ($request, $id) {
                $order = Order::where('user_id', $request->user()->id)
                    ->lockForUpdate()
                    ->findOrFail($id);

                if ($order->status !== 'delivered') {
                    abort(422, 'Đơn hàng không ở trạng thái chờ xác nhận hoàn thành.');
                }

                $wasAlreadyCompleted = Schema::hasColumn('orders', 'completed_at')
                    && !empty($order->completed_at);

                $updateData = ['status' => 'completed'];
                if (Schema::hasColumn('orders', 'completed_at')) {
                    $updateData['completed_at'] = Carbon::now();
                }

                $order->update($updateData);

                if (!$wasAlreadyCompleted) {
                    $this->syncUserMembershipOnCompleted($order);
                }

                return $order->fresh(['items.product']);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }

        return response()->json([
            'message' => 'Cảm ơn bạn đã xác nhận hoàn thành đơn hàng!',
            'data' => $order,
        ]);
    }

    /**
     * ADMIN: Đếm số lượng đơn chờ xác nhận
     */
    public function getPendingCount()
    {
        $this->runScheduledOrderChecks();

        $pending = Order::where('status', 'pending')->count();
        $returnRequested = Order::where('status', 'return_requested')->count();

        return response()->json([
            'count' => $pending,
            'pending_count' => $pending,
            'return_requested_count' => $returnRequested,
        ]);
    }

    /**
     * ADMIN: Danh sách đơn hàng + đếm số lượng từng trạng thái
     */
    public function adminIndex(Request $request)
    {
        $this->runScheduledOrderChecks();

        $query = Order::with(['user', 'items.product'])->orderByDesc('id');

        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'completed') {
                $query->whereIn('status', ['delivered', 'completed']);
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('keyword')) {
            $kw = trim($request->keyword);
            $numericId = preg_replace('/[^0-9]/', '', $kw);
            $query->where(function ($q) use ($kw, $numericId) {
                $q->where('receiver_name', 'like', "%{$kw}%")
                  ->orWhere('phone', 'like', "%{$kw}%");
                if (Schema::hasColumn('orders', 'order_code')) {
                    $q->orWhere('order_code', 'like', "%{$kw}%");
                }
                if (Schema::hasColumn('orders', 'tracking_code')) {
                    $q->orWhere('tracking_code', 'like', "%{$kw}%");
                }
                if ($numericId !== '') {
                    $q->orWhere('id', (int) $numericId);
                }
            });
        }

        $counts = [
            'all' => Order::count(),
            'pending' => Order::where('status', 'pending')->count(),
            'processing' => Order::where('status', 'processing')->count(),
            'shipping' => Order::where('status', 'shipping')->count(),
            'delivered' => Order::where('status', 'delivered')->count(),
            'completed' => Order::whereIn('status', ['delivered', 'completed'])->count(),
            'return_requested' => Order::where('status', 'return_requested')->count(),
            'returned' => Order::where('status', 'returned')->count(),
            'cancelled' => Order::where('status', 'cancelled')->count(),
        ];

        return response()->json([
            'data' => $query->paginate(15),
            'counts' => $counts,
        ]);
    }

    /**
     * ADMIN: Chi tiết 1 đơn hàng
     */
    public function adminShow($id)
    {
        $this->runScheduledOrderChecks();

        $order = Order::with(['user', 'items.product'])->findOrFail($id);

        return response()->json([
            'data' => $order,
            'order' => $order,
        ]);
    }

    /**
     * ADMIN: Cập nhật trạng thái đơn hàng
     * Chỉ trừ kho khi đơn chuyển từ "pending" (Chờ xác nhận) sang trạng thái xử lý/giao hàng!
     */
    public function updateStatus(Request $request, $id)
    {
        $allowedStatuses = [
            'pending',
            'processing',
            'shipping',
            'delivered',
            'completed',
            'return_requested',
            'returned',
            'cancelled',
        ];

        $newStatus = (string) $request->input('status');
        if (!in_array($newStatus, $allowedStatuses, true)) {
            return response()->json([
                'message' => 'Trạng thái đơn hàng không hợp lệ.',
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($request, $id, $newStatus) {
                $order = Order::with('items')->lockForUpdate()->findOrFail($id);
                $oldStatus = $order->status;

                if (in_array($oldStatus, ['cancelled', 'returned'], true) && $newStatus !== $oldStatus) {
                    abort(422, 'Đơn hàng đã ở trạng thái kết thúc, không thể thay đổi trạng thái.');
                }

                $isStockDeductedOld = !in_array($oldStatus, ['pending', 'cancelled', 'returned'], true);
                $isStockDeductedNew = !in_array($newStatus, ['pending', 'cancelled', 'returned'], true);

                // Khóa dòng sản phẩm trong kho để chống âm kho khi nhiều Admin duyệt đơn cùng lúc
                $productIds = $order->items->pluck('product_id')->filter()->unique()->values();
                $lockedProducts = $productIds->isNotEmpty()
                    ? Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id')
                    : collect();

                // 1. Kiểm tra & trừ tồn kho khi Admin xác nhận đơn (từ pending -> processing/shipping/completed)
                if (!$isStockDeductedOld && $isStockDeductedNew) {
                    foreach ($order->items as $item) {
                        $product = $lockedProducts->get($item->product_id);
                        if (!$product || $product->stock < $item->quantity) {
                            $name = $product->name ?? "Sản phẩm #{$item->product_id}";
                            $remain = $product->stock ?? 0;
                            abort(422, "Không thể xác nhận đơn vì ấn phẩm \"{$name}\" chỉ còn {$remain} cuốn trong kho.");
                        }
                    }

                    foreach ($order->items as $item) {
                        $product = $lockedProducts->get($item->product_id);
                        if ($product) {
                            $product->decrement('stock', $item->quantity);
                        }
                    }
                }

                // 2. Hoàn lại tồn kho nếu đơn đã trừ kho trước đó nhưng bị Hủy hoặc Chấp nhận hoàn đơn
                if ($isStockDeductedOld && !$isStockDeductedNew) {
                    foreach ($order->items as $item) {
                        $product = $lockedProducts->get($item->product_id);
                        if ($product) {
                            $product->increment('stock', $item->quantity);
                        }
                    }
                }

                // 3. Khi Admin nhấn "Đã giao" từ trạng thái đang giao -> lưu delivered_at để bắt đầu đếm 3 ngày
                if ($newStatus === 'completed' && $oldStatus === 'shipping') {
                    $updateDelivered = ['status' => 'delivered'];
                    if (Schema::hasColumn('orders', 'delivered_at')) {
                        $updateDelivered['delivered_at'] = Carbon::now();
                    }
                    if ($request->filled('shipping_provider') && Schema::hasColumn('orders', 'shipping_provider')) {
                        $updateDelivered['shipping_provider'] = $request->input('shipping_provider');
                    }
                    if ($request->filled('tracking_code') && Schema::hasColumn('orders', 'tracking_code')) {
                        $updateDelivered['tracking_code'] = $request->input('tracking_code');
                    }
                    if ($request->filled('shipper_info') && Schema::hasColumn('orders', 'shipper_info')) {
                        $updateDelivered['shipper_info'] = $request->input('shipper_info');
                    }
                    if ($request->filled('delivery_note') && Schema::hasColumn('orders', 'delivery_note')) {
                        $updateDelivered['delivery_note'] = $request->input('delivery_note');
                    }

                    $order->update($updateDelivered);

                    return [
                        'message' => 'Đã xác nhận giao hàng! Đơn sẽ tự động hoàn thành sau 3 ngày nếu khách không yêu cầu hoàn đơn.',
                        'order' => $order->fresh(['user', 'items.product']),
                    ];
                }

                $updateData = ['status' => $newStatus];

                // Lưu thông tin bàn giao vận chuyển (hỗ trợ cả khi chuyển sang shipping hoặc chốt completed trực tiếp)
                if (in_array($newStatus, ['shipping', 'delivered', 'completed'], true)) {
                    if ($request->filled('shipping_provider') && Schema::hasColumn('orders', 'shipping_provider')) {
                        $updateData['shipping_provider'] = $request->input('shipping_provider');
                    }
                    if ($request->filled('tracking_code') && Schema::hasColumn('orders', 'tracking_code')) {
                        $updateData['tracking_code'] = $request->input('tracking_code');
                    }
                    if ($request->filled('shipper_info') && Schema::hasColumn('orders', 'shipper_info')) {
                        $updateData['shipper_info'] = $request->input('shipper_info');
                    }
                    if ($request->filled('delivery_note') && Schema::hasColumn('orders', 'delivery_note')) {
                        $updateData['delivery_note'] = $request->input('delivery_note');
                    }
                }

                if ($request->filled('admin_return_note') && Schema::hasColumn('orders', 'admin_return_note')) {
                    $updateData['admin_return_note'] = $request->input('admin_return_note');
                }

                $wasAlreadyCompleted = $oldStatus === 'completed'
                    || (Schema::hasColumn('orders', 'completed_at') && !empty($order->completed_at));

                // 4. Hoàn lại lượt dùng voucher nếu đơn bị hủy
                if ($oldStatus !== 'cancelled' && $newStatus === 'cancelled') {
                    $this->releaseOrderVoucher($order);
                }

                // 5. Hoàn trừ chi tiêu & cập nhật lại cấp bậc nếu đơn đã hoàn thành bị duyệt hoàn đơn
                if ($newStatus === 'returned' && $wasAlreadyCompleted) {
                    $this->revertUserMembershipOnReturned($order);
                    if (Schema::hasColumn('orders', 'completed_at')) {
                        $updateData['completed_at'] = null;
                    }
                }

                // 6. Cộng dồn chi tiêu & thăng hạng thành viên khi đơn chuyển sang hoàn thành lần đầu
                if ($newStatus === 'completed' && !$wasAlreadyCompleted) {
                    if (Schema::hasColumn('orders', 'completed_at')) {
                        $updateData['completed_at'] = Carbon::now();
                    }
                    $this->syncUserMembershipOnCompleted($order);
                }

                $order->update($updateData);

                return [
                    'message' => 'Cập nhật trạng thái đơn hàng thành công.',
                    'order' => $order->fresh(['user', 'items.product']),
                ];
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }

        return response()->json([
            'message' => $result['message'],
            'data' => $result['order'],
        ]);
    }
}