<?php

namespace App\Interactors;

use App\DTOs\DTOInterface;

interface InteractorInterface {
    public static function execute(DTOInterface $dto): mixed;
}