<?php

namespace App\Domain\Communication\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Mailable gửi Phiếu Báo Giá & Hóa Đơn Bán Hàng chuẩn giao diện JPM Marine.
 * Địa chỉ From & Reply-To lấy động từ Cấu Hình Hệ Thống.
 */
class SalesDocumentMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $mailSubject,
        public string $senderEmail,
        public string $senderName,
        public array $viewDataPayload,
        public ?string $replyToEmail = null
    ) {}

    public function envelope(): Envelope
    {
        $fromAddress = new Address($this->senderEmail, $this->senderName);
        $replyAddress = new Address($this->replyToEmail ?: $this->senderEmail, $this->senderName);

        return new Envelope(
            from: $fromAddress,
            replyTo: [$replyAddress],
            subject: $this->mailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.sales_document',
            with: $this->viewDataPayload,
        );
    }
}
