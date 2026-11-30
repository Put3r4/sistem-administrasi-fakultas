<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HalamanStatis extends Model
{
    use HasFactory;

    protected $table = 'halaman_statis';

    protected $fillable = [
        'slug',
        'judul',
        'isi',
        'gambar',
        'diperbarui_oleh',
    ];

    /**
     * Relasi ke penyunting / staf yang memperbarui konten (User).
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperbarui_oleh');
    }

    /**
     * Render isi Markdown secara aman (menghapus HTML berbahaya dan script XSS).
     */
    public function renderMarkdown(): string
    {
        return (string) Str::markdown($this->isi ?? '', [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    /**
     * Tentukan apakah halaman statis sudah pernah disunting staf atau memiliki gambar kustom.
     */
    public function sudahDisunting(): bool
    {
        return $this->diperbarui_oleh !== null || ! empty($this->gambar);
    }

    /**
     * Ekstrak paragraf Visi utama dari isi Markdown halaman visi-misi.
     */
    public function ekstrakVisi(): ?string
    {
        $isiRaw = trim((string) $this->isi);
        if ($isiRaw === '') {
            return null;
        }

        $bagianVisi = $isiRaw;
        if (preg_match('/(?:---|###\s*Misi)/i', $isiRaw)) {
            $pecahan = preg_split('/(?:---|###\s*Misi[^\n]*)/i', $isiRaw);
            $bagianVisi = trim((string) ($pecahan[0] ?? ''));
        }

        $visiBersih = (string) preg_replace('/^#+\s*[^\n]*\n*/m', '', $bagianVisi);
        $visiBersih = trim(trim($visiBersih), " \t\n\r\0\x0B>\"'“”");

        return $visiBersih !== '' ? $visiBersih : null;
    }

    /**
     * Ekstrak daftar poin Misi dari isi Markdown halaman visi-misi.
     *
     * @return array<int, string>
     */
    public function ekstrakMisi(): array
    {
        $isiRaw = trim((string) $this->isi);
        if ($isiRaw === '' || ! preg_match('/###\s*Misi[^\n]*\n(.+)/is', $isiRaw, $matches)) {
            return [];
        }

        $blokMisi = trim((string) $matches[1]);
        $baris = preg_split('/\r?\n/', $blokMisi) ?: [];
        $daftar = [];

        foreach ($baris as $line) {
            $bersih = trim($line);
            if ($bersih === '' || str_starts_with($bersih, '#') || $bersih === '---') {
                continue;
            }

            if (preg_match('/^(?:\d+[\.\)]|[-*])\s+(.+)$/', $bersih, $itemMatch)) {
                $teks = trim($itemMatch[1]);
                if ($teks !== '') {
                    $daftar[] = $teks;
                }
            }
        }

        return $daftar;
    }

    /**
     * Accessor URL gambar.
     */
    public function getGambarUrlAttribute(): ?string
    {
        if (! $this->gambar) {
            return null;
        }

        return Storage::disk('public')->url($this->gambar);
    }
}
