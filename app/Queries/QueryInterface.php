<?php

namespace App\Queries;

use App\DTOs\DTOInterface;
use Illuminate\Database\Eloquent\Builder;

interface QueryInterface {
    public static function execute(DTOInterface $dto): Builder;
}