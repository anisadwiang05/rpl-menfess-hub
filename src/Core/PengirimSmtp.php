<?php
declare(strict_types=1);

/**
 * Klien SMTP ringkas (RFC 5321) tanpa pustaka tambahan. Mendukung STARTTLS ('tls', port 587), TLS langsung
 * ('ssl', port 465), dan AUTH PLAIN. Sertifikat server selalu diverifikasi. Sambungan tanpa enkripsi ('')
 * hanya diizinkan ke komputer ini sendiri, untuk alat uji email lokal.
 */
final class PengirimSmtp
{
    private const BATAS_DETIK = 10;

    /** @var resource */
    private $s;

    public function __construct(private array $k)
    {
    }

    public function kirim(string $ke, string $subjek, string $isi): void
    {
        $dari = $this->k['dari_email'];
        if (!filter_var($ke, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Alamat tujuan tidak sah.');
        }
        $this->sambung();
        try {
            $this->perintah("MAIL FROM:<$dari>", 250);
            $this->perintah("RCPT TO:<$ke>", 250, 251);
            $this->perintah('DATA', 354);
            $judul = static fn (string $t) => mb_encode_mimeheader(str_replace(["\r", "\n"], ' ', $t), 'UTF-8', 'B', "\r\n");
            $domain = substr(strrchr($dari, '@'), 1);
            $pesan = implode("\r\n", [
                'Date: ' . date(DATE_RFC2822),
                'From: ' . $judul((string) $this->k['dari_nama']) . " <$dari>",
                "To: <$ke>",
                'Subject: ' . $judul($subjek),
                'Message-ID: <' . bin2hex(random_bytes(16)) . "@$domain>",
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                '',
                // base64 tidak pernah menghasilkan baris berawalan titik, jadi tidak perlu dot-stuffing.
                rtrim(chunk_split(base64_encode($isi), 76, "\r\n")),
            ]);
            $this->perintah("$pesan\r\n.", 250);
            @fwrite($this->s, "QUIT\r\n");
        } finally {
            fclose($this->s);
        }
    }

    private function sambung(): void
    {
        $host = (string) $this->k['host'];
        $mode = (string) $this->k['enkripsi'];
        if (!in_array($mode, ['tls', 'ssl', ''], true)) {
            throw new RuntimeException("Pengaturan SMTP: enkripsi harus 'tls', 'ssl', atau ''.");
        }
        if ($mode === '' && !in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            throw new RuntimeException('Sambungan SMTP tanpa enkripsi hanya diizinkan ke komputer ini.');
        }
        $konteks = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
        $s = @stream_socket_client(($mode === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . (int) $this->k['port'],
            $no, $galat, self::BATAS_DETIK, STREAM_CLIENT_CONNECT, $konteks);
        if (!$s) {
            throw new RuntimeException("Tidak dapat terhubung ke server SMTP: $galat");
        }
        stream_set_timeout($s, self::BATAS_DETIK);
        $this->s = $s;
        try {
            $this->harap(220);
            $this->perintah('EHLO localhost', 250);
            if ($mode === 'tls') {
                $this->perintah('STARTTLS', 220);
                if (@stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                    throw new RuntimeException('STARTTLS gagal atau sertifikat server tidak sah.');
                }
                $this->perintah('EHLO localhost', 250);
            }
            if ($this->k['pengguna'] !== '') {
                $this->perintah('AUTH PLAIN ' . base64_encode("\0{$this->k['pengguna']}\0{$this->k['sandi']}"), 235);
            }
        } catch (RuntimeException $ex) {
            fclose($s);
            throw $ex;
        }
    }

    private function perintah(string $baris, int ...$kode): void
    {
        if (@fwrite($this->s, "$baris\r\n") === false) {
            throw new RuntimeException('Sambungan SMTP terputus.');
        }
        $this->harap(...$kode);
    }

    /** Pesan galat hanya memuat balasan server, tidak pernah perintah yang dikirim (bisa berisi kredensial). */
    private function harap(int ...$kode): void
    {
        do {
            $r = fgets($this->s, 1024);
            if ($r === false) {
                throw new RuntimeException('Server SMTP tidak membalas.');
            }
        } while (($r[3] ?? '') === '-');
        if (!in_array((int) substr($r, 0, 3), $kode, true)) {
            throw new RuntimeException('Server SMTP menolak: ' . trim($r));
        }
    }
}
