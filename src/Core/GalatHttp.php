<?php
declare(strict_types=1);

final class GalatHttp extends RuntimeException
{
    public function __construct(public readonly int $status, string $pesan = '')
    {
        parent::__construct($pesan);
    }
}
