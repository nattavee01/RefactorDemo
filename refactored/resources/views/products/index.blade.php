@extends('layouts.app')
@section('title', 'รายการสินค้า')

@section('content')
<div class="flex items-start justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">รายการสินค้า</h1>
        <p class="text-sm text-gray-500 mt-1">เลือกสินค้าแล้วกด 'สร้าง Order'</p>
    </div>
    <div class="flex items-center gap-3">
        <button id="btnCreateOrder" onclick="submitOrder()"
                class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
            📦 สร้าง Order
            <span id="cartBadge"
                  class="hidden bg-white text-blue-600 text-xs font-bold rounded-full w-5 h-5 flex items-center justify-center">0</span>
        </button>
        <div class="flex items-center border border-gray-300 rounded-lg px-3 py-2 bg-white">
            <svg class="w-4 h-4 text-gray-400 mr-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="text" id="searchInput" placeholder="ค้นหาสินค้า..."
                   oninput="filterProducts()"
                   class="text-sm outline-none w-48">
        </div>
    </div>
</div>

<!-- Cart Banner -->
<div id="cartBanner" class="hidden bg-blue-50 rounded-lg px-4 py-3 mb-6 flex items-center justify-between">
    <span id="bannerText" class="text-sm text-blue-800"></span>
    <button onclick="submitOrder()"
            class="bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
        ดำเนินการสั่งซื้อ →
    </button>
</div>

<!-- Product Grid -->
<div class="grid grid-cols-4 gap-5" id="productGrid">
    @foreach ($products as $product)
    <div class="bg-white rounded-xl border border-gray-200 p-4 flex flex-col product-card"
         data-sku="{{ $product->product_number }}"
         data-name="{{ $product->name }}"
         data-price="{{ $product->price }}"
         data-stock="{{ $product->stock_quantity }}">

        <div class="flex items-start justify-between mb-3">
            <span class="text-xs text-blue-600 border border-blue-200 rounded px-2 py-0.5">{{ $product->product_number }}</span>
            @if ($product->stock_quantity === 0)
                <span class="text-xs text-red-600 bg-yellow-50 border border-red-200 rounded px-2 py-0.5">สินค้าหมด</span>
            @endif
        </div>

        <p class="text-base font-semibold text-gray-900 mb-2 flex-1">{{ $product->name }}</p>
        <p class="text-xl font-bold text-blue-600 mb-1">฿{{ number_format($product->price, 0) }}</p>
        <p class="text-xs text-gray-500 mb-4">คงเหลือ {{ $product->stock_quantity }} ชิ้น</p>

        @if ($product->stock_quantity === 0)
            <button disabled
                    class="w-full bg-gray-200 text-gray-400 text-sm font-semibold py-2 rounded-lg cursor-not-allowed">
                + เพิ่มในตะกร้า
            </button>
        @else
            <button class="btn-add w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold py-2 rounded-lg transition"
                    onclick="addToCart('{{ $product->product_number }}', this)">
                + เพิ่มในตะกร้า
            </button>
            <div class="stepper hidden items-center justify-between border border-gray-200 rounded-lg overflow-hidden">
                <button class="px-3 py-2 text-gray-600 hover:bg-gray-50 text-lg font-bold"
                        onclick="changeQty('{{ $product->product_number }}', -1, this)">−</button>
                <span id="qty-{{ $product->product_number }}" class="text-sm font-semibold">1</span>
                <button class="px-3 py-2 text-gray-600 hover:bg-gray-50 text-lg font-bold"
                        onclick="changeQty('{{ $product->product_number }}', 1, this)">+</button>
            </div>
        @endif
    </div>
    @endforeach
</div>

<!-- Hidden checkout form — OWASP A08: @csrf required -->
<form method="POST" action="{{ route('orders.store') }}" id="orderForm">
    @csrf
    <div id="orderItems"></div>
</form>

<script>
var cart = {};

function addToCart(sku, btn) {
    var card  = btn.closest('.product-card');
    var stock = parseInt(card.dataset.stock);
    cart[sku] = { qty: 1, price: parseFloat(card.dataset.price), name: card.dataset.name, stock: stock };
    btn.classList.add('hidden');
    card.querySelector('.stepper').classList.remove('hidden');
    card.querySelector('.stepper').classList.add('flex');
    document.getElementById('qty-' + sku).innerText = 1;
    updateBanner();
}

function changeQty(sku, delta, btn) {
    if (!cart[sku]) return;
    var newQty = cart[sku].qty + delta;
    if (newQty <= 0) {
        delete cart[sku];
        var card = btn.closest('.product-card');
        card.querySelector('.stepper').classList.add('hidden');
        card.querySelector('.stepper').classList.remove('flex');
        card.querySelector('.btn-add').classList.remove('hidden');
    } else if (newQty > cart[sku].stock) {
        alert('ไม่สามารถเพิ่มได้เกินจำนวนสต็อก');
        return;
    } else {
        cart[sku].qty = newQty;
        document.getElementById('qty-' + sku).innerText = newQty;
    }
    updateBanner();
}

function updateBanner() {
    var total = 0, count = 0, totalQty = 0;
    for (var k in cart) { total += cart[k].price * cart[k].qty; count++; totalQty += cart[k].qty; }

    document.getElementById('cartBadge').innerText = count;
    document.getElementById('cartBadge').classList.toggle('hidden', count === 0);

    var banner = document.getElementById('cartBanner');
    if (count > 0) {
        banner.classList.remove('hidden');
        document.getElementById('bannerText').innerHTML =
            'เลือกไว้ <strong>' + totalQty + ' ชิ้น</strong> · ยอดรวม <strong>฿' + total.toLocaleString() + '</strong>';
    } else {
        banner.classList.add('hidden');
    }
}

function submitOrder() {
    if (Object.keys(cart).length === 0) { alert('กรุณาเลือกสินค้าก่อน'); return; }
    var items = document.getElementById('orderItems');
    items.innerHTML = '';
    for (var k in cart) {
        items.innerHTML += '<input type="hidden" name="product_number[]" value="' + k + '">';
        items.innerHTML += '<input type="hidden" name="quantity[]" value="' + cart[k].qty + '">';
    }
    document.getElementById('orderForm').submit();
}

function filterProducts() {
    var q = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('.product-card').forEach(function(c) {
        var match = c.dataset.name.toLowerCase().includes(q) || c.dataset.sku.toLowerCase().includes(q);
        c.style.display = match ? '' : 'none';
    });
}
</script>
@endsection
