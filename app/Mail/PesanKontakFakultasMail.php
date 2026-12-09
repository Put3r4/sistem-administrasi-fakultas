<?php

namespace App\Mail;

use App\Enums\PerihalKontak;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PesanKontakFakultasMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Buat instans surat elektronik pesan kontak publik.
     */
    public function __construct(
        public string $nama,
        public ?string $instansi,
        public string $surel,
        public PerihalKontak $perihal,
        public string $pesan,
    ) {}

    /**
     * Dapatkan amplop surat (subjek dan alamat balas ke pengirim).
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [
                new Address($this->surel, $this->nama),
            ],
            subject: sprintf('[Kontak FRS] %s - %s', $this->perihal->label(), $this->nama),
        );
    }

    /**
     * Dapatkan definisi konten surat Markdown.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.kontak.pesan',
        );
    }

    /**
     * Dapatkan lampiran surat.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
