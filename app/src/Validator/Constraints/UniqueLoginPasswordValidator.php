<?php

namespace App\Validator\Constraints;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class UniqueLoginPasswordValidator extends ConstraintValidator
{
    public function __construct(
        private readonly UserRepository $userRepository
    ) {}

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof UniqueLoginPassword) {
            throw new UnexpectedTypeException($constraint, UniqueLoginPassword::class);
        }

        if (!$value instanceof User) {
            return;
        }

        $existingUser = $this->userRepository->findOneBy([
            'login' => $value->getLogin(),
            'pass' => $value->getPass()
        ]);

        if ($existingUser && $existingUser->getId() !== $value->getId()) {
            $this->context->buildViolation($constraint->message)
                ->addViolation();
        }
    }
}