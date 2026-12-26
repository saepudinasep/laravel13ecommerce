<?php

namespace App\Notifications;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactReceived extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */

    public function __construct(public ContactMessage $contact) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pesan baru dari halaman Contact')
            ->replyTo($this->contact->email, $this->contact->name)
            ->line("Nama: {$this->contact->name}")
            ->line("Email: {$this->contact->email}")
            ->line('Telepon: ' . ($this->contact->phone ?: '-'))
            ->line('Subjek: ' . ($this->contact->subject ?: '-'))
            ->line($this->contact->message)
            ->action('Buka di Admin', route('admin.contact-messages.show', $this->contact));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
