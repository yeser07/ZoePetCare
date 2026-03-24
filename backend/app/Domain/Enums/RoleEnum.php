<?php

namespace App\Domain\Enums;

enum RoleEnum: int
{
    case ADMINISTRADOR = 1;
    case VETERINARIO = 2;
    case GROOMING = 3;
}
