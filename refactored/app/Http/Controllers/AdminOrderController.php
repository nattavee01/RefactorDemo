<?php

namespace App\Http\Controllers;

use App\Http\Requests\BulkUpdateRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminOrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(Request $request): View
    {
        $keyword = $request->query('q', '');

        $query = Order::with(['user', 'orderDetails.product', 'status'])
            ->orderByDesc('order_date');

        if ($keyword) {
            // OWASP A03 — Eloquent parameter binding, no raw string concat
            $query->where(function ($q) use ($keyword) {
                $q->where('order_number', 'like', '%' . $keyword . '%')
                  ->orWhereHas('user', function ($q2) use ($keyword) {
                      $q2->where('first_name', 'like', '%' . $keyword . '%')
                         ->orWhere('last_name', 'like', '%' . $keyword . '%');
                  });
            });
        }

        $orders = $query->get();

        return view('admin.orders.index', compact('orders', 'keyword'));
    }

    public function bulkApprove(BulkUpdateRequest $request): RedirectResponse
    {
        $count = $this->orderService->bulkApprove($request->validated()['selected_orders']);

        return redirect()->route('admin.orders.index')
            ->with('success', "ยืนยัน {$count} คำสั่งซื้อเรียบร้อย");
    }
}
