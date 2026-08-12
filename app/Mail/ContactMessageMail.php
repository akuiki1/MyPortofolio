<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Built with `htmlString` instead of a Blade view: the project rule is that no new
 * .blade.php files are added, and this body is three fields plus a footer.
 */
class ContactMessageMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Note the property names: Mailable already declares `$subject`, so the form's
     * subject line lives on `$messageSubject`.
     */
    public function __construct(
        public string $senderName,
        public string $senderEmail,
        public string $messageSubject,
        public string $body,
        public string $ip = '',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '['.config('app.name').'] '.$this->messageSubject,
            replyTo: [new Address($this->senderEmail, $this->senderName)],
        );
    }

    public function content(): Content
    {
        return new Content(htmlString: $this->buildHtml());
    }

    private function buildHtml(): string
    {
        $rows = [
            __('portfolio.contact.fields.name') => $this->senderName,
            __('portfolio.contact.fields.email') => $this->senderEmail,
            __('portfolio.contact.fields.subject') => $this->messageSubject,
            'IP' => $this->ip,
        ];

        $html = '<div style="font-family:system-ui,sans-serif;line-height:1.6;color:#111827">';
        $html .= '<h2 style="margin:0 0 16px">'.e(__('portfolio.contact.email_heading')).'</h2>';
        $html .= '<table cellpadding="6" style="border-collapse:collapse;margin-bottom:16px">';

        foreach ($rows as $label => $value) {
            $html .= '<tr>'
                .'<td style="color:#6b7280">'.e($label).'</td>'
                .'<td><strong>'.e($value).'</strong></td>'
                .'</tr>';
        }

        $html .= '</table>';
        $html .= '<div style="white-space:pre-wrap;border-left:3px solid #e5e7eb;padding-left:12px">'
            .nl2br(e($this->body))
            .'</div>';
        $html .= '</div>';

        return $html;
    }
}
