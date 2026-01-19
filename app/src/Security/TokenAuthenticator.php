<?php

namespace App\Security;

use App\Repository\UserRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

final class TokenAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private readonly UserRepository $userRepository
    ) {}

    public function supports(Request $request): ?bool
    {
        return $request->headers->has('Authorization');
    }

    public function authenticate(Request $request): Passport
    {
        $authorizationHeader = $request->headers->get('Authorization');
        
        if (!$authorizationHeader || !str_starts_with($authorizationHeader, 'Bearer ')) {
            throw new AuthenticationException('Invalid authorization header');
        }

        $token = substr($authorizationHeader, 7);
        
        if (empty($token)) {
            throw new AuthenticationException('No API token provided');
        }

        $userData = $this->validateToken($token);
        if (!$userData) {
            throw new AuthenticationException('Invalid token');
        }

        return new SelfValidatingPassport(
            new UserBadge($userData['login'], function($login) {
                return $this->userRepository->findByLogin($login);
            })
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return new JsonResponse([
            'error' => 'Authentication failed: ' . $exception->getMessage()
        ], Response::HTTP_UNAUTHORIZED);
    }

    private function validateToken(string $token): ?array
    {
        $validTokens = [
            'root_token_123' => ['login' => 'root', 'role' => 'root'],
            'user_token_456' => ['login' => 'testuser', 'role' => 'user'],
        ];

        $tokenData = $validTokens[$token] ?? null;
        if ($tokenData) {
            $user = $this->userRepository->findByLogin($tokenData['login']);
            if ($user) {
                return [
                    'login' => $user->getLogin(),
                    'role' => $user->getRole()
                ];
            }
        }

        return null;
    }
}