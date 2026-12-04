<?php

namespace App\Notifications;

use App\Models\OtpCode;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SendOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $otp,
        public readonly string $purpose,
        public readonly int $expiresInMinutes = OtpCode::EXPIRES_MINUTES,
        public readonly string $mailLocale = 'ar',
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = in_array($this->mailLocale, ['ar', 'en'], true)
            ? $this->mailLocale
            : ($this->locale ?? app()->getLocale());

        $isReset = $this->purpose === OtpCode::PURPOSE_PASSWORD_RESET;

        $subject = trans(
            $isReset ? 'api.email.reset_subject' : 'api.email.verification_subject',
            [],
            $locale
        );

        $badge = trans(
            $isReset ? 'api.email.reset_badge' : 'api.email.verification_badge',
            [],
            $locale
        );

        $introLine = trans(
            $isReset ? 'api.email.reset_intro' : 'api.email.verification_intro',
            [],
            $locale
        );

        $ignoreLine = trans(
            $isReset ? 'api.email.reset_ignore' : 'api.email.verification_ignore',
            [],
            $locale
        );

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.otp', [
                'mailLocale' => $locale,
                'subject' => $subject,
                'badge' => $badge,
                'greeting' => trans('api.email.greeting', ['name' => $notifiable->name], $locale),
                'introLine' => $introLine,
                'otpLabel' => trans('api.email.otp_label', [], $locale),
                'otp' => $this->otp,
                'expiresLine' => trans('api.email.expires_in', ['minutes' => $this->expiresInMinutes], $locale),
                'ignoreLine' => $ignoreLine,
            ]);
    }
}
