<?php

namespace App\Rules;

use App\Models;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;


class ExistsInAny implements Rule
{
    public $tableName;
    public $columns;
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(string $tableName, array $columns)
    {
        $this->tableName = $tableName;
        $this->columns = $columns;
    }
  

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        $model = $this->getModelByTablename($this->tableName);
       
        $record = $model->where($this->columns[0], $value)->orWhere($this->columns[1], $value)->first();

        foreach ($this->columns as $column) {
            $record = $model->where($column, $value)->first();
            if (!is_null($record)) {
                break;
            }
        }
       
        if (is_null($record)) {
            $this->response = "The :attribute does not exist in the {$this->tableName} table";
            return false;
        }

        return true;
        
        
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return $this->response;
    }

    private function getModelByTablename($tableName)
    {
       
        $modelName = Str::studly(strtolower(Str::singular($tableName)));
        
        $model = "App\\Models\\{$modelName}";
        return new $model;

    }
}
