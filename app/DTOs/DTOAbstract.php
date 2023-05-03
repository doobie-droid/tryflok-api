<?php

namespace App\DTOs;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

abstract class DTOAbstract implements DTOInterface {
    /**
     * AbstractRequestDto constructor.
     * @param array $data
     */
    protected $data;


    public function __construct(array $data)
    {
        $this->data = $data;
        // We create a validator, with all the data we receive.
        // The rules come from the child class.
        $validator = Validator::make(
            $data,
            $this->configureValidatorRules(),
            $this->configureValidationMessages(),
        );

        // We now validate the data we receive, for this DTO.
        // If it fails we throw an exception.
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        // The data is valid.
        // Now we map it.
        if (!$this->map($data)) {
            throw new InvalidArgumentException('The mapping failed');
        }
    }

    /* @return array */
    abstract protected function configureValidatorRules(): array;

    abstract protected function configureValidationMessages(): array;

    /**
     * @param array $data
     * @return bool
     */
    abstract protected function map(array $data): bool;
}