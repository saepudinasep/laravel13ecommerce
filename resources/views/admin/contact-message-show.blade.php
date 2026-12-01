<x-admin-layout>
    <main class="flex-1 overflow-y-auto p-6 bg-gray-100">
        <h1 class="text-2xl font-bold text-gray-800 mb-6">Contact Message #{{ $message->id }}</h1>
        <div class="max-w-3xl bg-white p-6 rounded-xl space-y-4">
            <p><strong>From:</strong> {{ $message->name }}</p>
            <p><strong>Email:</strong> {{ $message->email }}</p>
            <p><strong>Phone:</strong> {{ $message->phone ?: 'Not provided' }}</p>
            <p><strong>Subject:</strong> {{ $message->subject ?: 'No subject' }}</p>
            <p><strong>Date:</strong> {{ $message->created_at->format('M d, Y H:i') }}</p>
            <div>
                <strong>Message:</strong>
                <p class="whitespace-pre-wrap break-words">{{ $message->message }}</p>
            </div>
            <a href="{{ route('admin.contact-messages.index') }}" class="text-primary hover:underline">Back to messages</a>
        </div>
    </main>
</x-admin-layout>
