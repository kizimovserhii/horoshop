<?php

namespace App\Tests\Fixtures;

use App\Entity\User;

class UserFixtures
{
    public static function createRootUser(): User
    {
        $user = new User();
        $user->setLogin('root')
             ->setPhone('admin')
             ->setPass('adminpass')
             ->setRole('root');
        
        return $user;
    }

    public static function createRegularUser(string $login = 'testuser'): User
    {
        $user = new User();
        $user->setLogin($login)
             ->setPhone('testphone')
             ->setPass('testpass')
             ->setRole('user');
        
        return $user;
    }

    public static function createUserWithData(
        string $login,
        string $phone,
        string $pass,
        string $role = 'user'
    ): User {
        $user = new User();
        $user->setLogin($login)
             ->setPhone($phone)
             ->setPass($pass)
             ->setRole($role);
        
        return $user;
    }

    public static function getValidUserData(): array
    {
        return [
            'login' => 'newuser',
            'phone' => 'phone123',
            'pass' => 'pass123'
        ];
    }

    public static function getValidLoginData(): array
    {
        return [
            'login' => 'testuser',
            'password' => 'testpass'
        ];
    }

    public static function getValidUpdateData(): array
    {
        return [
            'login' => 'updated',
            'phone' => 'newphone',
            'pass' => 'newpass'
        ];
    }
}