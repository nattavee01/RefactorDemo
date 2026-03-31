<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Create a new order with stock check inside a DB transaction.
     * Fixes: server-side stock validation, unit_price snapshot, collision-safe order_number.
     *
     * @param  array<int, array{product_number: string, quantity: int}>  $items
     */
    public function createOrder(User $user, array $items): Order
    {
        return DB::transaction(function () use ($user, $items) {
            $orderNumber = 'ORD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8));

            $order = Order::create([
                'order_number'    => $orderNumber,
                'user_id'         => $user->id,
                'status_id'       => 1,
                'shipping_address' => null,
            ]);

            foreach ($items as $item) {
                /** @var Product $product */
                $product = Product::where('product_number', $item['product_number'])
                    ->lockForUpdate() // prevent race condition
                    ->firstOrFail();

                if ($product->stock_quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => "สินค้า {$product->name} มีสต็อกไม่เพียงพอ (คงเหลือ {$product->stock_quantity} ชิ้น)",
                    ]);
                }

                $product->decrement('stock_quantity', $item['quantity']);

                $order->orderDetails()->create([
                    'product_number' => $product->product_number,
                    'quantity'       => $item['quantity'],
                    'unit_price'     => $product->price, // snapshot at order time
                ]);
            }

            Log::info('order.created', [
                'order_number' => $order->order_number,
                'user_id'      => $user->id,
                'items'        => count($items),
            ]);

            return $order;
        });
    }

    /**
     * Save shipping address only — does NOT change status (by design per spec).
     */
    public function saveShippingAddress(Order $order, string $address): void
    {
        $order->update(['shipping_address' => $address]);
    }

    /**
     * Bulk approve orders: set status_id = 2.
     *
     * @param  array<string>  $orderNumbers
     */
    public function bulkApprove(array $orderNumbers): int
    {
        $count = Order::whereIn('order_number', $orderNumbers)->update(['status_id' => 2]);

        Log::info('order.bulk_approved', [
            'orders'   => $orderNumbers,
            'count'    => $count,
            'admin_id' => auth()->id(),
        ]);

        return $count;
    }
}
