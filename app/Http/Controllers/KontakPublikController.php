<?php

namespace App\Http\Controllers;

use App\Enums\PerihalKontak;
use App\Http\Requests\KirimPesanKontakRequest;
use App\Mail\PesanKontakFakultasMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class KontakPublikController extends Controller
{
    /**
     * Tampilkan halaman kontak dan formulir pesan publik.
     */
    public function index(): View
    {
        return view('beranda.kontak');
    }

    /**
     * Teruskan pesan dari formulir kontak ke surel resmi fakultas.
     */
    public function kirim(KirimPesanKontakRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $perihal = PerihalKontak::from($data['perihal']);
        $emailTujuan = $this->alamatTujuanFakultas();

        try {
            Mail::to($emailTujuan)->send(new PesanKontakFakultasMail(
                nama: $data['nama'],
                instansi: $data['instansi'] ?? null,
                surel: $data['surel'],
                perihal: $perihal,
                pesan: $data['pesan'],
            ));
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('kontak')
                ->withFragment('formulir-pesan')
                ->withInput()
                ->with('kontak_galat', 'Pesan belum dapat dikirimkan melalui surel saat ini. Silakan coba kembali atau hubungi kami melalui WhatsApp resmi fakultas.');
        }

        return redirect()
            ->route('kontak')
            ->withFragment('formulir-pesan')
            ->with('kontak_terkirim', [
                'nama' => $data['nama'],
                'instansi' => $data['instansi'] ?? null,
                'tujuan' => $emailTujuan,
            ]);
    }

    /**
     * Tentukan alamat surel resmi fakultas dari pengaturan sistem.
     */
    private function alamatTujuanFakultas(): string
    {
        $email = trim((string) setting('kontak_email_tu', 'frs@uts.ac.id'));

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return 'frs@uts.ac.id';
        }

        return $email;
    }
}
