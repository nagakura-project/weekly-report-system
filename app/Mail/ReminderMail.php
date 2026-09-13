<?php

namespace App\Mail;

use App\Models\User;
use App\Models\WeeklyPeriod;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $target_user,
        public readonly WeeklyPeriod $weekly_period,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: sprintf(
                '【週報システム】週報が未提出です（%s〜%s）',
                $this->weekly_period->start_date->format('Y/m/d'),
                $this->weekly_period->end_date->format('Y/m/d')
            ),
        );
    }

    /**
     * 週報の内容はメール本文に含めない（非機能要件 9.2）。
     */
    public function content(): Content
    {
        return new Content(
            text: 'emails.reminder',
            with: [
                'user_name' => $this->target_user->name,
                'period_label' => $this->weekly_period->label(),
                'deadline' => $this->weekly_period->submission_deadline->format('Y/m/d H:i'),
                'report_url' => rtrim(config('app.url'), '/') . '/reports',
            ],
        );
    }
}
