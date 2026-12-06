<?php
/** Klien HTTP sederhana dengan penyimpan cookie, untuk pengujian. */
declare(strict_types=1);

final class Klien
{
    private string $toples;
    public string $isi = '';
    public string $kepala = '';
    public int $status = 0;

    public function __construct(private string $dasar, string $dir)
    {
        $this->toples = tempnam($dir, 'kue');
    }

    public function minta(string $jalur, ?array $data = null): self
    {
        $c = curl_init($this->dasar . $jalur);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $this->toples,
            CURLOPT_COOKIEFILE => $this->toples, CURLOPT_USERAGENT => 'UjiMenfess Chrome/1']);
        if ($data !== null) {
            $berkas = array_filter($data, static fn ($v) => $v instanceof CURLFile);
            curl_setopt($c, CURLOPT_POSTFIELDS, $berkas ? $data : http_build_query($data));
        }
        $r = curl_exec($c);
        $n = curl_getinfo($c, CURLINFO_HEADER_SIZE);
        $this->status = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        $this->kepala = substr($r, 0, $n);
        $this->isi = substr($r, $n);
        unset($c);
        return $this;
    }

    public function token(string $dari = '/'): string
    {
        $this->minta($dari);
        if ($this->status === 303) {
            $this->minta($this->lokasi());
        }
        preg_match('/name="_token" value="([a-f0-9]+)"/', $this->isi, $m);
        return $m[1] ?? '';
    }

    public function kirim(string $jalur, array $data = [], string $dari = '/'): self
    {
        return $this->minta($jalur, ['_token' => $this->token($dari)] + $data);
    }

    public function ikuti(): self
    {
        return $this->status === 303 ? $this->minta($this->lokasi()) : $this;
    }

    public function lokasi(): string
    {
        return preg_match('/^Location:\s*(\S+)/mi', $this->kepala, $m) ? $m[1] : '';
    }

    public function buka(string $jalur): self
    {
        return $this->minta($jalur);
    }

    public function idSesi(): string
    {
        return preg_match('/\tmenfesshub\t(\S+)/', file_get_contents($this->toples), $m) ? $m[1] : '';
    }
}
