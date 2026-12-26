<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Notifications\ContactReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(): View
    {
        return view('users.contact');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $message = new ContactMessage;
        $message->name = $validated['name'];
        $message->email = $validated['email'];
        $message->subject = $validated['subject'] ?? null;
        $message->phone = $validated['phone'] ?? null;
        $message->message = $validated['message'];
        $message->save();

        // Teruskan ke email toko lewat antrean
        if ($email = config('shop.contact.email')) {
            Notification::route('mail', $email)->notify(new ContactReceived($message));
        }

        return redirect()->route('contact.index')->with('success', 'Your message has been received.')
            ->with('toast', 'Pesan berhasil dikirim. Terima kasih!');
    }

    public function messages(): View
    {
        return view('admin.contact-messages', [
            'messages' => ContactMessage::latest('id')->paginate(15),
        ]);
    }

    public function show(ContactMessage $message): View
    {
        return view('admin.contact-message-show', compact('message'));
    }
}
