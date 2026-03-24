<?php

namespace App\Application\DTOs;

final readonly class CompletarReservaGroomingDTO
{
    public function __construct(
        public ?int $idGrooming,
    ) {}

    /** @param  array<string, mixed>  $v */
    public static function fromValidated(array $v): self
    {
        $id = $v['id_grooming'] ?? null;

        return new self($id !== null && $id !== '' ? (int) $id : null);
    }
}
