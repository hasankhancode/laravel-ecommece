<?php

namespace App\Notifications;

use App\Models\Setting;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminResetPassword extends Notification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(public string $token) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * The stock notification names the framework and quotes the *default* broker's expiry,
     * which is not the one this console's staff tokens live on. This one says what is true:
     * the shop's name, the real lifetime, and the fact that the password is untouched until
     * the link is spent.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $shop = Setting::current();

        return (new MailMessage)
            ->from((string) config('mail.from.address'), $shop->shopName())
            ->subject(__('Reset your password'))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('Someone asked to reset the password on the console account for this address.'))
            ->action(__('Set a new password'), $this->resetUrl($notifiable))
            ->line(__('The link works once, and stops working in :minutes minutes.', [
                'minutes' => (int) config('auth.passwords.admins.expire'),
            ]))
            ->line(__('If this was not you, nothing has changed and nothing needs doing.'))
            ->salutation($shop->shopName());
    }

    /**
     * The console's own reset form, carrying the token and the address it was sent to.
     */
    public function resetUrl(object $notifiable): string
    {
        return route('admin.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }
}
