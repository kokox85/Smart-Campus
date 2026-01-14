<?php

namespace App\Tests\Service\PasswordReset;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\PasswordReset\PasswordResetService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Tests unitaires pour PasswordResetService
 */
class PasswordResetServiceTest extends TestCase
{
    private MockObject $userRepository;
    private MockObject $em;
    private MockObject $mailer;
    private MockObject $passwordHasher;
    private MockObject $urlGenerator;
    private PasswordResetService $service;

    protected function setUp(): void
    {
        $this->userRepository = $this->createMock(UserRepository::class);
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->mailer = $this->createMock(MailerInterface::class);
        $this->passwordHasher = $this->createMock(UserPasswordHasherInterface::class);
        $this->urlGenerator = $this->createMock(UrlGeneratorInterface::class);

        $this->service = new PasswordResetService(
            $this->userRepository,
            $this->em,
            $this->mailer,
            $this->passwordHasher,
            $this->urlGenerator
        );
    }

    // ========== Tests requestPasswordReset ==========

    public function testRequestPasswordResetEmailInexistant(): void
    {
        $this->userRepository
            ->method('findOneBy')
            ->with(['email' => 'inexistant@example.com'])
            ->willReturn(null);

        $result = $this->service->requestPasswordReset('inexistant@example.com');

        $this->assertFalse($result['success']);
        $this->assertNull($result['user']);
        $this->assertStringContainsString('Aucun compte', $result['message']);
    }

    public function testRequestPasswordResetGenereToken(): void
    {
        $user = $this->createMock(User::class);
        $user->method('getEmail')->willReturn('test@example.com');

        $user->expects($this->once())
            ->method('setResetToken')
            ->with($this->callback(function ($token) {
                return is_string($token) && strlen($token) === 64;
            }));

        $user->expects($this->once())
            ->method('setResetTokenExpiresAt')
            ->with($this->isInstanceOf(\DateTimeImmutable::class));

        $this->userRepository
            ->method('findOneBy')
            ->willReturn($user);

        $this->em->expects($this->once())->method('flush');
        $this->mailer->expects($this->once())->method('send');

        $result = $this->service->requestPasswordReset('test@example.com');

        $this->assertTrue($result['success']);
        $this->assertSame($user, $result['user']);
    }

    public function testRequestPasswordResetErreurEnvoiEmail(): void
    {
        $user = $this->createMock(User::class);
        $user->method('getEmail')->willReturn('test@example.com');
        $user->method('setResetToken')->willReturnSelf();
        $user->method('setResetTokenExpiresAt')->willReturnSelf();

        $this->userRepository->method('findOneBy')->willReturn($user);
        $this->em->method('flush');

        $this->mailer
            ->method('send')
            ->willThrowException(new \Exception('SMTP error'));

        $result = $this->service->requestPasswordReset('test@example.com');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Erreur', $result['message']);
    }

    // ========== Tests validateResetToken ==========

    public function testValidateResetTokenInvalide(): void
    {
        $this->userRepository
            ->method('findOneBy')
            ->with(['resetToken' => 'invalid_token'])
            ->willReturn(null);

        $result = $this->service->validateResetToken('invalid_token');

        $this->assertFalse($result['valid']);
        $this->assertNull($result['user']);
        $this->assertStringContainsString('invalide', $result['message']);
    }

    public function testValidateResetTokenExpire(): void
    {
        $user = $this->createMock(User::class);
        $user->method('getResetTokenExpiresAt')
            ->willReturn(new \DateTimeImmutable('-1 hour'));

        $this->userRepository
            ->method('findOneBy')
            ->willReturn($user);

        $result = $this->service->validateResetToken('expired_token');

        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('expiré', $result['message']);
    }

    public function testValidateResetTokenValide(): void
    {
        $user = $this->createMock(User::class);
        $user->method('getResetTokenExpiresAt')
            ->willReturn(new \DateTimeImmutable('+1 hour'));

        $this->userRepository
            ->method('findOneBy')
            ->willReturn($user);

        $result = $this->service->validateResetToken('valid_token');

        $this->assertTrue($result['valid']);
        $this->assertSame($user, $result['user']);
        $this->assertEquals('', $result['message']);
    }

    public function testValidateResetTokenSansDateExpiration(): void
    {
        $user = $this->createMock(User::class);
        $user->method('getResetTokenExpiresAt')->willReturn(null);

        $this->userRepository->method('findOneBy')->willReturn($user);

        $result = $this->service->validateResetToken('token_without_expiry');

        $this->assertFalse($result['valid']);
    }

    // ========== Tests resetPassword ==========

    public function testResetPasswordMotDePasseTropCourt(): void
    {
        $user = $this->createMock(User::class);

        $result = $this->service->resetPassword($user, 'short', 'short');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('8 caractères', $result['message']);
    }

    public function testResetPasswordMotsDePasseDifferents(): void
    {
        $user = $this->createMock(User::class);

        $result = $this->service->resetPassword($user, 'password123', 'differentpassword');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('correspondent pas', $result['message']);
    }

    public function testResetPasswordSucces(): void
    {
        $user = $this->createMock(User::class);

        $this->passwordHasher
            ->method('hashPassword')
            ->with($user, 'newpassword123')
            ->willReturn('hashed_password');

        $user->expects($this->once())
            ->method('setPassword')
            ->with('hashed_password');

        $user->expects($this->once())
            ->method('setResetToken')
            ->with(null);

        $user->expects($this->once())
            ->method('setResetTokenExpiresAt')
            ->with(null);

        $user->expects($this->once())
            ->method('setUpdatedAt')
            ->with($this->isInstanceOf(\DateTimeImmutable::class));

        $this->em->expects($this->once())->method('flush');

        $result = $this->service->resetPassword($user, 'newpassword123', 'newpassword123');

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('succès', $result['message']);
    }

    public function testResetPasswordExactement8Caracteres(): void
    {
        $user = $this->createMock(User::class);
        $user->method('setPassword')->willReturnSelf();
        $user->method('setResetToken')->willReturnSelf();
        $user->method('setResetTokenExpiresAt')->willReturnSelf();
        $user->method('setUpdatedAt')->willReturnSelf();

        $this->passwordHasher->method('hashPassword')->willReturn('hashed');

        $result = $this->service->resetPassword($user, '12345678', '12345678');

        $this->assertTrue($result['success']);
    }
}
