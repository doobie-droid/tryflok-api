<?php

namespace App\DTOs\User\Response;


/**
 * @OA\Schema(
 *      title="User Response",
 *      description="User response body data",
 *      type="object",
 *      schema="User"
 * )
 */
class UserResponseDTO
{
    /**
     * username or email of user
     * @var string
     * @OA\Property()
     */
    public $username;

   
  public function __construct(
        string $username
        
    ) {
        $this->username = $username;
      
    }


}