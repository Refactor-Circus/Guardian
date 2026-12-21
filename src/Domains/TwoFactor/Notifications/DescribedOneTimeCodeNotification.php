<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use RefactorCircus\Guardian\Domains\TwoFactor\Data\OneTimeCodeMessage;
use SensitiveParameter;

/**
 * The email carrying a code that approves something: it states what is
 * being approved (the title and every summary line) beside the code, so the
 * person sees the transaction on this separate channel. Sent at once, never
 * queued.
 */
final class DescribedOneTimeCodeNotification extends Notification
{
    public function __construct(
        #[SensitiveParameter] public readonly string $code,
        public readonly OneTimeCodeMessage $message,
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
        $mail = (new MailMessage)
            ->subject(__('guardian::guardian.described_code_subject', ['title' => $this->message->title]))
            ->line(__('guardian::guardian.described_code_intro'))
            ->line('**'.$this->message->title.'**');

        foreach ($this->message->lines as $label => $value) {
            $mail->line($label.': '.$value);
        }

        return $mail
            ->line(__('guardian::guardian.described_code_line', ['code' => $this->code]))
            ->line(__('guardian::guardian.described_code_expiry', ['minutes' => $this->message->minutes]))
            ->line(__('guardian::guardian.described_code_ignore'));
    }
}
