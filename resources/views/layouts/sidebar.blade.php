<aside class="w-64 bg-white border-r border-gray-200 hidden md:flex flex-col min-h-screen">
    <!-- Logo / Brand -->
    <div class="h-16 flex items-center px-6 border-b border-gray-200">
        <span class="text-lg font-bold text-[#2E7D32]">PT Sanger Dashboard</span>
    </div>

    <!-- Menu List -->
    <nav class="flex-1 px-4 py-6 space-y-2">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium {{ request()->routeIs('dashboard') ? 'bg-[#2E7D32] text-white' : 'text-gray-600 hover:bg-gray-100' }}">
            📊 Ringkasan Utama
        </a>
        <a href="#" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100">
            📍 Penjualan per Lokasi
        </a>
        <a href="#" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100">
            📈 Rasio Distribusi Produk
        </a>
        <a href="#" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100">
            👨‍🍳 Produktivitas Barista
        </a>
        <a href="#" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100">
            📦 Klasterisasi Stok (K-Means)
        </a>
        <a href="#" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100">
            ☕ Product Mix (Kontribusi)
        </a>
        <a href="#" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100">
            💰 Laba & Rugi Operasional
        </a>
    </nav>

    <!-- Footer Sidebar -->
    <div class="p-4 border-t border-gray-200 text-xs text-gray-400 text-center">
        Sistem Pendukung Keputusan v1.0
    </div>
</aside>