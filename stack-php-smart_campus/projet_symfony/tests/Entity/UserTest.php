<?php

namespace App\Tests\Entity;

use App\Entity\User;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour l'entité User
 */
class UserTest extends TestCase
{
    public function testUserCreation(): void
    {
        $user = new User();
        
        $this->assertNull($user->getId());
        $this->assertEquals(['ROLE_USER'], $user->getRoles());
    }

    public function testSetAndGetEmail(): void
    {
        $user = new User();
        $user->setEmail('user@test.com');
        
        $this->assertEquals('user@test.com', $user->getEmail());
        $this->assertEquals('user@test.com', $user->getUserIdentifier());
    }

    public function testSetAndGetPassword(): void
    {
        $user = new User();
        $user->setPassword('hashed_password');
        
        $this->assertEquals('hashed_password', $user->getPassword());
    }

    public function testSetAndGetNom(): void
    {
        $user = new User();
        $user->setNom('Dupont');
        
        $this->assertEquals('Dupont', $user->getNom());
    }

    public function testSetAndGetPrenom(): void
    {
        $user = new User();
        $user->setPrenom('Jean');
        
        $this->assertEquals('Jean', $user->getPrenom());
    }

    public function testRolesManagement(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_ADMIN', 'ROLE_USER']);
        
        $roles = $user->getRoles();
        $this->assertContains('ROLE_ADMIN', $roles);
        $this->assertContains('ROLE_USER', $roles);
    }

    public function testRoleUserIsAlwaysPresent(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_ADMIN']);
        
        $this->assertContains('ROLE_USER', $user->getRoles());
    }

    public function testEraseCredentials(): void
    {
        $user = new User();
        $user->eraseCredentials();
        
        $this->assertInstanceOf(User::class, $user);
    }

    public function testFluentInterface(): void
    {
        $user = new User();
        
        $result = $user
            ->setEmail('test@example.com')
            ->setPassword('password123')
            ->setNom('Martin')
            ->setPrenom('Pierre')
            ->setRoles(['ROLE_CM']);
        
        $this->assertInstanceOf(User::class, $result);
        $this->assertEquals('test@example.com', $user->getEmail());
    }

    public function testCreatedAtIsSetAutomatically(): void
    {
        $user = new User();
        
        $this->assertInstanceOf(\DateTimeImmutable::class, $user->getCreatedAt());
        $this->assertNotNull($user->getCreatedAt());
    }

    public function testSetAndGetCreatedAt(): void
    {
        $user = new User();
        $date = new \DateTimeImmutable('2024-01-01 10:00:00');
        $user->setCreatedAt($date);
        
        $this->assertEquals($date, $user->getCreatedAt());
    }

    public function testSetAndGetUpdatedAt(): void
    {
        $user = new User();
        $this->assertNull($user->getUpdatedAt());
        
        $date = new \DateTimeImmutable('2024-06-15 14:30:00');
        $user->setUpdatedAt($date);
        
        $this->assertEquals($date, $user->getUpdatedAt());
    }

    public function testSetAndGetResetToken(): void
    {
        $user = new User();
        $this->assertNull($user->getResetToken());
        
        $token = 'reset-token-12345';
        $user->setResetToken($token);
        
        $this->assertEquals($token, $user->getResetToken());
    }

    public function testResetTokenCanBeNull(): void
    {
        $user = new User();
        $user->setResetToken('some-token');
        $user->setResetToken(null);
        
        $this->assertNull($user->getResetToken());
    }

    public function testSetAndGetResetTokenExpiresAt(): void
    {
        $user = new User();
        $this->assertNull($user->getResetTokenExpiresAt());
        
        $expiresAt = new \DateTimeImmutable('+1 hour');
        $user->setResetTokenExpiresAt($expiresAt);
        
        $this->assertEquals($expiresAt, $user->getResetTokenExpiresAt());
    }

    public function testResetTokenExpiresAtCanBeNull(): void
    {
        $user = new User();
        $expiresAt = new \DateTimeImmutable('+1 hour');
        $user->setResetTokenExpiresAt($expiresAt);
        $user->setResetTokenExpiresAt(null);
        
        $this->assertNull($user->getResetTokenExpiresAt());
    }

    public function testCompleteUserSetup(): void
    {
        $user = new User();
        $createdAt = new \DateTimeImmutable('2024-01-01');
        $updatedAt = new \DateTimeImmutable('2024-06-01');
        $tokenExpiry = new \DateTimeImmutable('+2 hours');
        
        $user->setEmail('complete@test.com')
            ->setPassword('hashed_pass')
            ->setNom('Doe')
            ->setPrenom('John')
            ->setRoles(['ROLE_ADMIN', 'ROLE_CM'])
            ->setCreatedAt($createdAt)
            ->setUpdatedAt($updatedAt)
            ->setResetToken('token123')
            ->setResetTokenExpiresAt($tokenExpiry);
        
        $this->assertEquals('complete@test.com', $user->getEmail());
        $this->assertEquals('hashed_pass', $user->getPassword());
        $this->assertEquals('Doe', $user->getNom());
        $this->assertEquals('John', $user->getPrenom());
        $this->assertContains('ROLE_ADMIN', $user->getRoles());
        $this->assertContains('ROLE_CM', $user->getRoles());
        $this->assertEquals($createdAt, $user->getCreatedAt());
        $this->assertEquals($updatedAt, $user->getUpdatedAt());
        $this->assertEquals('token123', $user->getResetToken());
        $this->assertEquals($tokenExpiry, $user->getResetTokenExpiresAt());
    }
}
