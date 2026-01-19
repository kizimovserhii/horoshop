<?php

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

#[\Attribute]
class UniqueLoginPassword extends Constraint
{
    public string $message = 'User with this login and password combination already exists.';

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}