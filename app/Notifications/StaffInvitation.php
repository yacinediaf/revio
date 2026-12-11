<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StaffInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public Invitation $invitation) {}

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
        $businessName = $this->invitation->business->name;

        return (new MailMessage)
            ->subject(__('You are invited to join :business', ['business' => $businessName]))
            ->line(__(':business invited you to join their team on :app.', ['business' => $businessName, 'app' => config('app.name')]))
            ->action(__('Accept invitation'), $this->invitation->url())
            ->line(__('This invitation expires in :days days.', ['days' => Invitation::LIFETIME_IN_DAYS]));
    }
}
