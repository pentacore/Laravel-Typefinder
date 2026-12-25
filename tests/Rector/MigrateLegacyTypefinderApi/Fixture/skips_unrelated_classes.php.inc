<?php

namespace App\GraphQL;

class UserType
{
    public function typeDefinition(): string
    {
        return 'type User { id: ID! }';
    }

    public function typeOverrides(): array
    {
        return ['id' => 'ID'];
    }

    public function sdl(): string
    {
        return $this->typeDefinition();
    }
}
?>
