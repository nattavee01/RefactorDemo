@extends('layouts.admin')
@section('title', 'Admin — จัดการคำสั่งซื้อ')

@section('content')
<div class="flex items-start justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">จัดการคำสั่งซื้อ</h1>
        <p class="text-sm text-gray-500 mt-1">ค้นหาและอัปเดตสถานะคำสั่งซื้อของลูกค้า</p>
    </div>
</div>

<!-- Search Form -->
<form method="GET" action="{{ route('admin.orders.index') }}" class="flex items-center gap-3 mb-5">
    <div class="flex items-center border border-gray-300 rounded-lg px-3 py-2 bg-white flex-1 max-w-md">
        <svg class="w-4 h-4 text-gray-400 mr-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <input type="text" name="q" value="{{ $keyword ?? '' }}"
               placeholder="ค้นหาด้วยเลข Order หรือชื่อลูกค้า..."
               class="text-sm outline-none w-full">
    </div>
    <button type="submit"
            class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">ค้นหา</button>
    @if ($keyword)
    <a href="{{ route('admin.orders.index') }}"
       class="text-sm text-gray-500 hover:text-gray-700 px-3 py-2 border border-gray-300 rounded-lg">ล้าง</a>
    @endif
</form>

<!-- Bulk Update Form — OWASP A08: @csrf required -->
<form method="POST" action="{{ route('admin.orders.bulkApprove') }}" id="bulkForm">
    @csrf

    <div class="flex items-center justify-between mb-3">
        <span id="selectedCount" class="text-sm text-gray-500">เลือก 0 รายการ</span>
        <button type="submit"
                onclick="return confirm('ยืนยันการเปลี่ยนสถานะที่เลือกทั้งหมด?')"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
            ✓ ยืนยันที่เลือก
        </button>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 border-b border-gray-200">
                <tr>
                    <th class="w-12 px-4 py-3">
                        <input type="checkbox" id="masterCheck" onchange="toggleAll(this)"
                               class="w-5 h-5 rounded border-gray-300">
                    </th>
                    <th class="px-4 py-3 text-left">เลขคำสั่งซื้อ</th>
                    <th class="px-4 py-3 text-left">ลูกค้า</th>
                    <th class="px-4 py-3 text-left">วันที่</th>
                    <th class="px-4 py-3 text-left">สถานะ</th>
                    <th class="px-4 py-3 text-left">รายการสินค้า</th>
                    <th class="px-4 py-3 text-left">ที่อยู่จัดส่ง</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($orders as $order)
                <tr id="row-{{ $order->order_number }}" class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3">
                        <input type="checkbox" name="selected_orders[]"
                               value="{{ $order->order_number }}"
                               class="row-check w-5 h-5 rounded border-gray-300"
                               onchange="updateCount()">
                    </td>
                    <td class="px-4 py-3 font-semibold text-gray-900">{{ $order->order_number }}</td>
                    <td class="px-4 py-3">
                        {{ $order->user->first_name }} {{ $order->user->last_name }}
                        <br><span class="text-xs text-gray-400">{{ $order->user->email }}</span>
                    </td>
                    <td class="px-4 py-3 text-gray-500">{{ $order->order_date->format('d/m/Y') }}</td>
                    <td class="px-4 py-3">
                        <span class="text-xs font-semibold px-2 py-1 rounded-full
                            {{ $order->status_id === 1 ? 'bg-yellow-100 text-yellow-700' : 'bg-green-100 text-green-700' }}">
                            {{ $order->status->status_name }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        @foreach ($order->orderDetails as $detail)
                        <div class="text-xs mb-1">
                            <span class="text-blue-600 font-medium">{{ $detail->product_number }}</span>
                            {{ $detail->product->name }} × {{ $detail->quantity }}
                            <span class="text-gray-400">(฿{{ number_format($detail->unit_price * $detail->quantity, 0) }})</span>
                        </div>
                        @endforeach
                    </td>
                    <td class="px-4 py-3 text-gray-500 text-xs max-w-xs">
                        {{ $order->shipping_address ?? '—' }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-gray-400">ไม่พบคำสั่งซื้อ</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</form>

<script>
function toggleAll(master) {
    document.querySelectorAll('.row-check').forEach(function (c) {
        c.checked = master.checked;
        highlightRow(c);
    });
    updateCount();
}

function updateCount() {
    var checked = document.querySelectorAll('.row-check:checked').length;
    document.getElementById('selectedCount').innerText = 'เลือก ' + checked + ' รายการ';
    document.querySelectorAll('.row-check').forEach(highlightRow);
}

function highlightRow(checkbox) {
    var row = checkbox.closest('tr');
    row.classList.toggle('bg-blue-50', checkbox.checked);
}
</script>
@endsection
