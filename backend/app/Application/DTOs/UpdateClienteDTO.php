<?php

namespace App\Application\DTOs;

/** @phpstan-type Patch array<string, mixed> */
final readonly class UpdateClienteDTO
{
    /**
     * @param  Patch  $data
     */
    public function __construct(public array $data) {}

    /**
     * @param  Patch  $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self($validated);
    }
}
