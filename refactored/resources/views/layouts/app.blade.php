<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>OMS — @yield('title', 'Order Management System')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">

<!-- Navbar -->
<nav class="bg-white border-b border-gray-200 px-6 py-3">
    <div class="max-w-7xl mx-auto flex items-center justify-between">
        <div class="flex items-center gap-6">
            <div class="flex items-center gap-2">
                <div class="bg-blue-600 text-white font-bold px-2 py-1 rounded text-sm">OMS</div>
            </div>
            <div class="flex items-center gap-1">
                <a href="{{ route('products.index') }}"
                   class="px-4 py-2 rounded text-sm font-medium {{ request()->routeIs('products.*') ? 'bg-blue-50 text-blue-700 border-b-2 border-blue-600' : 'text-gray-600 hover:text-gray-900' }}">
                    📦 สินค้า
                </a>
                <a href="{{ route('orders.index') }}"
                   class="px-4 py-2 rounded text-sm font-medium {{ request()->routeIs('orders.*') ? 'bg-blue-50 text-blue-700 border-b-2 border-blue-600' : 'text-gray-600 hover:text-gray-900' }}">
                    📋 คำสั่งซื้อของฉัน
                </a>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-sm text-gray-600">👤 {{ auth()->user()->first_name }} {{ auth()->user()->last_name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-sm text-gray-500 hover:text-gray-800">↪ ออกจากระบบ</button>
            </form>
        </div>
    </div>
</nav>

<!-- Flash messages -->
@if (session('success'))
    <div class="max-w-7xl mx-auto mt-4 px-6">
        <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded">
            {{ session('success') }}
        </div>
    </div>
@endif

@if ($errors->any())
    <div class="max-w-7xl mx-auto mt-4 px-6">
        <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded">
            <ul class="list-disc list-inside text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<main class="max-w-7xl mx-auto px-6 py-6">
    @yield('content')
</main>

</body>
</html>
