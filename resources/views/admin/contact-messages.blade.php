<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-6 bg-gray-100">
        <h1 class="text-2xl font-bold text-gray-800 mb-6">Contact Messages</h1>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-gray-50 text-gray-500 text-xs uppercase font-semibold">
                        <tr>
                            <th class="px-6 py-4">From</th>
                            <th class="px-6 py-4">Subject</th>
                            <th class="px-6 py-4">Date</th>
                            <th class="px-6 py-4">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($messages as $message)
                            <tr>
                                <td class="px-6 py-4"><span class="font-semibold">{{ $message->name }}</span><br><span class="text-sm text-gray-500">{{ $message->email }}</span></td>
                                <td class="px-6 py-4">{{ $message->subject ?: 'No subject' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $message->created_at->format('M d, Y H:i') }}</td>
                                <td class="px-6 py-4"><a class="text-primary hover:underline" href="{{ route('admin.contact-messages.show', $message) }}">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-8 text-center text-gray-500">No messages yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t">{{ $messages->links() }}</div>
        </div>
    </main>
</x-admin-layout>
