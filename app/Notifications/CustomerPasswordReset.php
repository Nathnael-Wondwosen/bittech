<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;

/** The standard reset e-mail, pointing at the customer pages rather than the staff ones. */
class CustomerPasswordReset extends ResetPassword
{
    protected function resetUrl($notifiable): string
    {
        return route('account.password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);
    }
}
