<?php
declare(strict_types=1);

/** Galat isian per kolom (FR-02, NFR-04). */
final class GalatValidasi extends RuntimeException
{
    public function __construct(public readonly array $galat)
    {
        parent::__construct(implode(' ', $galat));
    }
}
