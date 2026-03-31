<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — OMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">

<!-- Admin Navbar -->
<nav class="bg-white border-b border-gray-200 px-6 py-3">
    <div class="max-w-7xl mx-auto flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="bg-blue-600 text-white font-bold px-2 py-1 rounded text-sm">OMS</div>
            <span class="text-sm font-medium text-gray-700">Admin Dashboard</span>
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

<main class="max-w-7xl mx-auto px-6 py-6">
    @yield('content')
</main>

</body>
</html>
