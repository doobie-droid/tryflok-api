<?php

namespace App\DTOs\Users\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

class ShowDashboardDetailsDTO extends DTOAbstract implements DTOInterface
{   
    public $subscribers_graph_start_date;
    public $subscribers_graph_end_date;

    protected function configureValidatorRules(): array
    {
        return [
            'subscribers_graph_start_date' => ['required', 'date'],
            'subscribers_graph_end_date' => ['required', 'date', 'after_or_equal:subscribers_graph_start_date'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }
    
    protected function map(array $data): bool
    {
        $this->subscribers_graph_start_date = $data['subscribers_graph_start_date'] ?? null;
        $this->subscribers_graph_end_date = $data['subscribers_graph_end_date'] ?? null;
        return true;
    }
}
