<?php
declare(strict_types=1);

enum JenisReaksi: string
{
    // Urutan di sini adalah urutan tampil di pemilih.
    case Suka = 'Suka';
    case Cinta = 'Cinta';
    case Tawa = 'Tawa';
    case Terpesona = 'Terpesona';
    case Kaget = 'Kaget';
    case Sedih = 'Sedih';
    case Marah = 'Marah';
    case Mikir = 'Mikir';
    case Api = 'Api';
    case TepukTangan = 'TepukTangan';
    case Doa = 'Doa';
    case Pesta = 'Pesta';

    public function emoji(): string
    {
        return match ($this) {
            self::Suka => '👍',
            self::Cinta => '❤️',
            self::Tawa => '😂',
            self::Terpesona => '😍',
            self::Kaget => '😮',
            self::Sedih => '😢',
            self::Marah => '😡',
            self::Mikir => '🤔',
            self::Api => '🔥',
            self::TepukTangan => '👏',
            self::Doa => '🙏',
            self::Pesta => '🎉',
        };
    }

    public function label(): string
    {
        return $this === self::TepukTangan ? 'Tepuk tangan' : $this->value;
    }
}
