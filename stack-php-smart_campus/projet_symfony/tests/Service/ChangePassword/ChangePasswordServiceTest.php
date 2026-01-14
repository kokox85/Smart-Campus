<?php

namespace App\Tests\Service\ChangePassword;

use App\Entity\User;
use App\Service\ChangePassword\ChangePasswordService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Tests unitaires pour ChangePasswordService
 */
class ChangePasswordServiceTest extends TestCase
{
    private ChangePasswordService $service;
    private UserPasswordHasherInterface $passwordHasher;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->passwordHasher = $this->createMock(UserPasswordHasherInterface::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        
        $this->service = new ChangePasswordService(
            $this->passwordHasher,
            $this->entityManager
        );
    }

    // =============================================
    // Tests pour updateProfile
    // =============================================

    /**
     * Test : Mise à jour du profil réussie
     */
    public function testUpdateProfileSuccess(): void
    {
        $user = $this->createMock(User::class);
        $user->expects($this->once())->method('setNom')->with('Dupont');
        $user->expects($this->once())->method('setPrenom')->with('Jean');
        $user->expects($this->once())->method('setUpdatedAt');
        
        $this->entityManager->expects($this->once())->method('flush');

        $result = $this->service->updateProfile($user, 'Dupont', 'Jean');

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('succès', $result['message']);
    }

    /**
     * Test : Mise à jour du profil échoue avec nom vide
     */
    public function testUpdateProfileFailsWithEmptyNom(): void
    {
        $user = $this->createMock(User::class);
        $user->expects($this->never())->method('setNom');
        
        $this->entityManager->expects($this->never())->method('flush');

        $result = $this->service->updateProfile($user, '', 'Jean');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('obligatoire', $result['message']);
    }

    /**
     * Test : Mise à jour du profil échoue avec prénom vide
     */
    public function testUpdateProfileFailsWithEmptyPrenom(): void
    {
        $user = $this->createMock(User::class);
        $user->expects($this->never())->method('setPrenom');
        
        $this->entityManager->expects($this->never())->method('flush');

        $result = $this->service->updateProfile($user, 'Dupont', '');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('obligatoire', $result['message']);
    }

    /**
     * Test : Les espaces sont trimés dans le nom et prénom
     */
    public function testUpdateProfileTrimsWhitespace(): void
    {
        $user = $this->createMock(User::class);
        $user->expects($this->once())->method('setNom')->with('Dupont');
        $user->expects($this->once())->method('setPrenom')->with('Jean');
        
        $this->entityManager->expects($this->once())->method('flush');

        $result = $this->service->updateProfile($user, '  Dupont  ', '  Jean  ');

        $this->assertTrue($result['success']);
    }

    // =============================================
    // Tests pour changePassword
    // =============================================

    /**
     * Test : Changement de mot de passe réussi
     */
    public function testChangePasswordSuccess(): void
    {
        $user = $this->createMock(User::class);
        
        $this->passwordHasher->method('isPasswordValid')
            ->with($user, 'oldPassword123')
            ->willReturn(true);
        
        $this->passwordHasher->method('hashPassword')
            ->with($user, 'newPassword123')
            ->willReturn('hashedNewPassword');
        
        $user->expects($this->once())->method('setPassword')->with('hashedNewPassword');
        $user->expects($this->once())->method('setUpdatedAt');
        
        $this->entityManager->expects($this->once())->method('flush');

        $result = $this->service->changePassword(
            $user,
            'oldPassword123',
            'newPassword123',
            'newPassword123'
        );

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('succès', $result['message']);
    }

    /**
     * Test : Échec si l'ancien mot de passe est incorrect
     */
    public function testChangePasswordFailsWithWrongOldPassword(): void
    {
        $user = $this->createMock(User::class);
        
        $this->passwordHasher->method('isPasswordValid')
            ->with($user, 'wrongPassword')
            ->willReturn(false);
        
        $user->expects($this->never())->method('setPassword');
        $this->entityManager->expects($this->never())->method('flush');

        $result = $this->service->changePassword(
            $user,
            'wrongPassword',
            'newPassword123',
            'newPassword123'
        );

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('incorrect', $result['message']);
    }

    /**
     * Test : Échec si le nouveau mot de passe est trop court
     */
    public function testChangePasswordFailsWithShortPassword(): void
    {
        $user = $this->createMock(User::class);
        
        $this->passwordHasher->method('isPasswordValid')->willReturn(true);
        
        $user->expects($this->never())->method('setPassword');
        $this->entityManager->expects($this->never())->method('flush');

        $result = $this->service->changePassword(
            $user,
            'oldPassword123',
            'short',  // < 8 caractères
            'short'
        );

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('8 caractères', $result['message']);
    }

    /**
     * Test : Échec si la confirmation ne correspond pas
     */
    public function testChangePasswordFailsWithMismatchedConfirmation(): void
    {
        $user = $this->createMock(User::class);
        
        $this->passwordHasher->method('isPasswordValid')->willReturn(true);
        
        $user->expects($this->never())->method('setPassword');
        $this->entityManager->expects($this->never())->method('flush');

        $result = $this->service->changePassword(
            $user,
            'oldPassword123',
            'newPassword123',
            'differentPassword'
        );

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('correspondent pas', $result['message']);
    }

    /**
     * Test : Mot de passe exactement 8 caractères est accepté
     */
    public function testChangePasswordAcceptsExactly8Characters(): void
    {
        $user = $this->createMock(User::class);
        
        $this->passwordHasher->method('isPasswordValid')->willReturn(true);
        $this->passwordHasher->method('hashPassword')->willReturn('hashed');
        
        $user->expects($this->once())->method('setPassword');
        $this->entityManager->expects($this->once())->method('flush');

        $result = $this->service->changePassword(
            $user,
            'oldPassword',
            '12345678',  // Exactement 8 caractères
            '12345678'
        );

        $this->assertTrue($result['success']);
    }

    /**
     * Test : Mot de passe de 7 caractères est refusé
     */
    public function testChangePasswordRejects7Characters(): void
    {
        $user = $this->createMock(User::class);
        
        $this->passwordHasher->method('isPasswordValid')->willReturn(true);
        
        $user->expects($this->never())->method('setPassword');

        $result = $this->service->changePassword(
            $user,
            'oldPassword',
            '1234567',  // 7 caractères
            '1234567'
        );

        $this->assertFalse($result['success']);
    }
}
