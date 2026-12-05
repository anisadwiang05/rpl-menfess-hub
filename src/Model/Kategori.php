<?php
declare(strict_types=1);

enum Kategori: string
{
    case Kehilangan = 'Kehilangan';
    case InfoKampus = 'InfoKampus';

    public function label(): string
    {
        return $this === self::InfoKampus ? 'Info Kampus' : 'Kehilangan';
    }
}
