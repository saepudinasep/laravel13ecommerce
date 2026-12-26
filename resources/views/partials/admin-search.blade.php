<form action="{{ route('admin.search') }}" method="GET" role="search" class="flex items-center bg-gray-100 rounded-lg px-3 py-2 w-full">
    <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
    <input type="search" name="q" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}" maxlength="100"
        placeholder="Search products, orders, categories..." aria-label="Search"
        class="bg-transparent border-none outline-none ml-2 text-sm w-full text-gray-600">
</form>
