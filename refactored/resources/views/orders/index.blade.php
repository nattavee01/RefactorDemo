@extends('layouts.app')
@section('title', 'คำสั่งซื้อของฉัน')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">คำสั่งซื้อของฉัน</h1>
    <p class="text-sm text-gray-500 mt-1">รายการคำสั่งซื้อทั้งหมดของคุณ</p>
</div>

@if ($orders->isEmpty())
    <div class="text-center py-16 text-gray-400">
        ยังไม่มีคำสั่งซื้อ
        <a href="{{ route('products.index') }}" class="text-blue-600 hover:underline ml-1">เลือกสินค้า</a>
    </div>
@endif

@foreach ($orders as $order)
<div class="bg-white rounded-xl border border-gray-200 mb-5 overflow-hidden">
    <!-- Order Header -->
    <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
        <div class="flex items-center gap-3">
            <span class="font-semibold text-gray-900">{{ $order->order_number }}</span>
            <span class="text-sm text-gray-400">{{ $order->order_date->format('d/m/Y H:i') }}</span>
        </div>
        <span class="text-xs font-semibold px-3 py-1 rounded-full
            {{ $order->status_id === 1 ? 'bg-yellow-100 text-yellow-700' : 'bg-green-100 text-green-700' }}">
            {{ $order->status->status_name }}
        </span>
    </div>

    <!-- Order Details Table -->
    <div class="px-5 py-4">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-gray-500 border-b border-gray-100">
                    <th class="pb-2">รหัสสินค้า</th>
                    <th class="pb-2">ชื่อสินค้า</th>
                    <th class="pb-2 text-right">ราคา/ชิ้น</th>
                    <th class="pb-2 text-right">จำนวน</th>
                    <th class="pb-2 text-right">รวม</th>
                    @if ($order->status_id === 1)
                    <th class="pb-2 text-center">แก้ไข</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @php $grand = 0; @endphp
                @foreach ($order->orderDetails as $detail)
                @php $sub = $detail->quantity * $detail->unit_price; $grand += $sub; @endphp
                <tr class="border-b border-gray-50">
                    <td class="py-2 text-xs text-blue-600">{{ $detail->product_number }}</td>
                    <td class="py-2">{{ $detail->product->name }}</td>
                    <td class="py-2 text-right text-gray-600">฿{{ number_format($detail->unit_price, 0) }}</td>
                    <td class="py-2 text-right">{{ $detail->quantity }}</td>
                    <td class="py-2 text-right font-medium">฿{{ number_format($sub, 0) }}</td>
                    @if ($order->status_id === 1)
                    <td class="py-2 text-center">
                        <!-- OWASP A08: @csrf in every form -->
                        <form method="POST" action="{{ route('orders.updateDetail', $order->order_number) }}" class="flex items-center gap-1 justify-center">
                            @csrf
                            <input type="hidden" name="product_number" value="{{ $detail->product_number }}">
                            <input type="number" name="quantity" value="{{ $detail->quantity }}" min="0"
                                   class="w-16 border border-gray-300 rounded px-2 py-1 text-sm text-center">
                            <button type="submit"
                                    class="bg-gray-700 hover:bg-gray-800 text-white text-xs px-2 py-1 rounded transition">บันทึก</button>
                        </form>
                    </td>
                    @endif
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="{{ $order->status_id === 1 ? 5 : 4 }}" class="pt-3 text-right font-semibold text-gray-700">ยอดรวม</td>
                    <td class="pt-3 text-right font-bold text-blue-600">฿{{ number_format($grand, 0) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Confirm / Shipping section -->
    @if ($order->status_id === 1)
    <div class="bg-gray-50 px-5 py-4 border-t border-gray-100">
        <p class="text-sm font-medium text-gray-700 mb-2">ยืนยันคำสั่งซื้อ — กรอกที่อยู่จัดส่ง</p>
        <!-- OWASP A08: @csrf required -->
        <form method="POST" action="{{ route('orders.saveAddress', $order->order_number) }}">
            @csrf
            <textarea name="shipping_address" rows="2"
                      placeholder="กรอกที่อยู่สำหรับจัดส่ง..."
                      class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 mb-2"
                      >{{ $order->shipping_address }}</textarea>
            <button type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-5 py-2 rounded-lg transition">
                ยืนยันคำสั่งซื้อ
            </button>
        </form>
    </div>
    @elseif ($order->shipping_address)
    <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 text-sm text-gray-600">
        <strong>ที่อยู่จัดส่ง:</strong> {{ $order->shipping_address }}
    </div>
    @endif
</div>
@endforeach
@endsection
