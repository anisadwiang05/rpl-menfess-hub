<?php
declare(strict_types=1);

enum JenisSanksi: string
{
    case Peringatan = 'Peringatan';
    case PeringatanAkhir = 'PeringatanAkhir';
    case Suspend = 'Suspend';
    case NonaktifPermanen = 'NonaktifPermanen';
}
