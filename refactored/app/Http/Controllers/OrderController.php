<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmOrderRequest;
use App\Http\Requests\CreateOrderRequest;
use App\Http\Requests\UpdateOrderDetailRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(): View
    {
        $orders = Order::with(['orderDetails.product', 'status'])
            ->where('user_id', Auth::id())
            ->orderByDesc('order_date')
            ->get();

        return view('orders.index', compact('orders'));
    }

    public function store(CreateOrderRequest $request): RedirectResponse
    {
        $items = [];
        foreach ($request->validated()['product_number'] as $i => $sku) {
            $items[] = [
                'product_number' => $sku,
                'quantity'       => (int) $request->validated()['quantity'][$i],
            ];
        }

        $order = $this->orderService->createOrder(Auth::user(), $items);

        return redirect()->route('orders.index')
            ->with('success', "สร้างคำสั่งซื้อ {$order->order_number} เรียบร้อยแล้ว");
    }

    public function updateDetail(UpdateOrderDetailRequest $request, string $orderNumber): RedirectResponse
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        $this->authorize('update', $order);

        $qty = (int) $request->validated()['quantity'];
        $sku = $request->validated()['product_number'];

        if ($qty <= 0) {
            $order->orderDetails()->where('product_number', $sku)->delete();
        } else {
            $order->orderDetails()->where('product_number', $sku)->update(['quantity' => $qty]);
        }

        return redirect()->route('orders.index');
    }

    public function saveAddress(ConfirmOrderRequest $request, string $orderNumber): RedirectResponse
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        $this->authorize('saveAddress', $order);

        $this->orderService->saveShippingAddress($order, $request->validated()['shipping_address']);

        return redirect()->route('orders.index')->with('success', 'บันทึกที่อยู่จัดส่งเรียบร้อย');
    }
}

