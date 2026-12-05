<?php
declare(strict_types=1);

enum AlasanLaporan: string
{
    case SARA = 'SARA';
    case Hoaks = 'Hoaks';
    case Spam = 'Spam';
    case Pelecehan = 'Pelecehan';
    case Lainnya = 'Lainnya';

    public function label(): string
    {
        return $this->value;
    }
}
