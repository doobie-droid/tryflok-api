<?php

namespace App\DTOs\Users\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

class ImportExternalCommunityDTO extends DTOAbstract implements DTOInterface
{   
    public $file;

    protected function configureValidatorRules(): array
    {
        return [
            'file' => ['required', 'max:102400', 'mimetypes:text/csv,application/csv,text/comma-separated-values'], // 100MB,
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->file = $data['file'] ?? null;
        return true;
    }
}
