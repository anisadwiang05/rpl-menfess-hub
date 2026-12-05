<?php
declare(strict_types=1);

enum JenisReaksi: string
{
    case Suka = 'Suka';
    case Tawa = 'Tawa';
    case Sedih = 'Sedih';
    case Kaget = 'Kaget';
    case Marah = 'Marah';

    public function emoji(): string
    {
        return match ($this) {
            self::Suka => '👍',
            self::Tawa => '😂',
            self::Sedih => '😢',
            self::Kaget => '😮',
            self::Marah => '😡',
        };
    }
}
