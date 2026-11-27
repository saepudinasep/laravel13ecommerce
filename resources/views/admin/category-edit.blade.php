<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-6">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-800">Edit Category</h1>
            <a href="{{ route('admin.categories') }}"
                class="border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 px-5 py-2.5 rounded-lg text-sm font-medium transition flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Back to Categories
            </a>
        </div>
        <div class="max-w-3xl mx-auto">
            <form action="{{ route('admin.category.update', $category->id) }}" method="POST"
                class="bg-white rounded-xl shadow-sm border border-gray-100 p-8 space-y-6" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Category Name *</label>
                        <input type="text" id="name" name="name" placeholder="e.g. Samsung"
                            class="w-full border px-4 py-2 rounded-lg outline-none focus:ring-1 focus:ring-primary"
                            value="{{ $category->name }}" required>
                        @error('name')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Category Slug</label>
                        <input type="text" id="slug" name="slug" placeholder="samsung"
                            class="w-full border px-4 py-2 rounded-lg bg-gray-50 outline-none"
                            value="{{ $category->slug }}" required>
                        @error('slug')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Parent Category</label>
                    <select id="parent_id" name="parent_id"
                        class="w-full border px-4 py-2 rounded-lg outline-none focus:ring-1 focus:ring-primary">
                        <option value="">None</option>
                        @foreach ($parentCategories as $pCategory)
                            <option value="{{ $pCategory->id }}"
                                {{ (old('parent_id') ?? $category->parent_id) == $pCategory->id ? 'selected' : '' }}>
                                {{ $pCategory->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('parent_id')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>


                <div class="flex flex-col md:flex-row gap-8 items-start pt-4">

                    {{-- Current Logo --}}
                    <div class="w-full md:w-1/3">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Current Logo
                        </label>

                        <div
                            class="h-40 w-full border border-gray-200 rounded-lg bg-white flex items-center justify-center p-4">
                            @if ($category->image && file_exists(public_path('uploads/categories/thumbnails/' . $category->image)))
                                <img src="{{ asset('uploads/categories/thumbnails/' . $category->image) }}"
                                    class="max-h-full max-w-full object-contain" alt="{{ $category->name }} Logo">
                            @else
                                <div class="text-center text-gray-400">
                                    <i class="fa-solid fa-image text-3xl mb-2"></i>
                                    <p class="text-xs">No logo available</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Change Category Logo --}}
                    <div class="w-full md:w-2/3">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Change Category Logo
                        </label>

                        <div id="drop-zone"
                            class="relative flex flex-col items-center justify-center w-full h-40
            border-2 border-gray-300 border-dashed rounded-lg cursor-pointer
            bg-gray-50 hover:bg-gray-100 transition overflow-hidden">

                            {{-- Upload Content --}}
                            <div id="upload-content" class="flex flex-col items-center justify-center text-center p-5">

                                <i class="fa-solid fa-cloud-arrow-up text-3xl text-gray-400 mb-3"></i>

                                <p class="text-sm text-gray-600">
                                    <span class="font-semibold text-primary">
                                        Click to upload
                                    </span>
                                    or drag and drop
                                </p>

                                <p class="text-xs text-gray-500 mt-2">
                                    PNG, JPG, JPEG, WEBP (MAX. 2MB)
                                </p>
                            </div>

                            {{-- New Image Preview --}}
                            <img id="image-preview"
                                class="hidden absolute inset-0 w-full h-full object-contain p-2 z-20 bg-white"
                                src="" alt="New Category Logo Preview">

                            <input type="file" id="category-image" name="image" class="hidden"
                                accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp">
                        </div>

                        {{-- File Information --}}
                        <div class="flex justify-between items-center mt-2">
                            <p id="file-info" class="text-xs text-gray-500"></p>

                            <button type="button" id="remove-logo-btn"
                                class="hidden text-xs text-red-500 hover:text-red-700 transition">

                                <i class="fa-solid fa-trash mr-1"></i>
                                Remove New Image
                            </button>
                        </div>

                        {{-- Error Message --}}
                        <p id="upload-error" class="hidden text-xs text-red-500 mt-2"></p>

                        <p class="text-xs text-gray-400 mt-2">
                            Leave empty if you don't want to change the current logo.
                        </p>
                    </div>

                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" name="status" id="status" value="1"
                        {{ $category->status ? 'checked' : '' }}
                        class="w-4 h-4 text-primary rounded border-gray-300 focus:ring-primary">
                    <label for="status" class="text-sm text-gray-700">Set as Active Category</label>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t">
                    <a href="{{ route('admin.categories') }}"
                        class="px-6 py-2 border rounded-lg hover:bg-gray-50 transition text-sm">Cancel</a>
                    <button type="submit"
                        class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-blue-600 transition text-sm font-medium shadow-sm">Update
                        Category</button>
                </div>
            </form>
        </div>
    </main>
    @if ($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 p-4 rounded-lg mb-4">
            <strong>Validation Error:</strong>

            <ul class="list-disc pl-5 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 p-4 rounded-lg mb-4">
            {{ session('success') }}
        </div>
    @endif
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const dropZone = document.getElementById('drop-zone');
                const input = document.getElementById('category-image');
                const preview = document.getElementById('image-preview');
                const uploadContent = document.getElementById('upload-content');
                const removeButton = document.getElementById('remove-logo-btn');
                const fileInfo = document.getElementById('file-info');
                const errorMessage = document.getElementById('upload-error');

                if (!dropZone || !input) return;

                const maxSize = 2 * 1024 * 1024;
                const allowedTypes = [
                    'image/png',
                    'image/jpeg',
                    'image/webp'
                ];

                let previewUrl = null;

                function clearPreview() {
                    if (previewUrl) {
                        URL.revokeObjectURL(previewUrl);
                        previewUrl = null;
                    }

                    input.value = '';
                    preview.src = '';

                    preview.classList.add('hidden');
                    uploadContent.classList.remove('hidden');
                    removeButton.classList.add('hidden');

                    fileInfo.textContent = '';
                    errorMessage.textContent = '';
                    errorMessage.classList.add('hidden');
                }

                function handleFile(file) {
                    if (!file) return;

                    errorMessage.classList.add('hidden');

                    if (!allowedTypes.includes(file.type)) {
                        clearPreview();
                        errorMessage.textContent =
                            'Format file harus PNG, JPG, JPEG, atau WEBP.';
                        errorMessage.classList.remove('hidden');
                        return;
                    }

                    if (file.size > maxSize) {
                        clearPreview();
                        errorMessage.textContent =
                            'Ukuran gambar maksimal 2 MB.';
                        errorMessage.classList.remove('hidden');
                        return;
                    }

                    if (previewUrl) {
                        URL.revokeObjectURL(previewUrl);
                    }

                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(file);
                    input.files = dataTransfer.files;

                    previewUrl = URL.createObjectURL(file);
                    preview.src = previewUrl;

                    preview.classList.remove('hidden');
                    uploadContent.classList.add('hidden');
                    removeButton.classList.remove('hidden');

                    fileInfo.textContent =
                        `${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
                }

                input.addEventListener('change', () => {
                    handleFile(input.files[0]);
                });

                dropZone.addEventListener('click', () => {
                    input.click();
                });

                ['dragenter', 'dragover'].forEach(event => {
                    dropZone.addEventListener(event, e => {
                        e.preventDefault();
                        dropZone.classList.add('bg-blue-50', 'border-blue-400');
                    });
                });

                ['dragleave', 'drop'].forEach(event => {
                    dropZone.addEventListener(event, e => {
                        e.preventDefault();
                        dropZone.classList.remove('bg-blue-50', 'border-blue-400');
                    });
                });

                dropZone.addEventListener('drop', e => {
                    handleFile(e.dataTransfer.files[0]);
                });

                removeButton.addEventListener('click', e => {
                    e.stopPropagation();
                    clearPreview();
                });
            });
        </script>
    @endpush
</x-admin-layout>
