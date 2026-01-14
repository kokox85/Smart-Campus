<?php

namespace App\Tests\Service\Security;

use App\Service\Security\SecurityService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * Tests unitaires pour SecurityService
 */
class SecurityServiceTest extends TestCase
{
    public function testGetLoginDataReturnsCorrectStructure(): void
    {
        $authUtils = $this->createMock(AuthenticationUtils::class);
        $authUtils->method('getLastAuthenticationError')->willReturn(null);
        $authUtils->method('getLastUsername')->willReturn('');

        $service = new SecurityService($authUtils);
        $result = $service->getLoginData();

        $this->assertIsArray($result);
        $this->assertArrayHasKey('error', $result);
        $this->assertArrayHasKey('lastUsername', $result);
    }

    public function testGetLoginDataReturnsErrorWhenPresent(): void
    {
        $error = new AuthenticationException('Invalid credentials');
        
        $authUtils = $this->createMock(AuthenticationUtils::class);
        $authUtils->method('getLastAuthenticationError')->willReturn($error);
        $authUtils->method('getLastUsername')->willReturn('user@test.com');

        $service = new SecurityService($authUtils);
        $result = $service->getLoginData();

        $this->assertSame($error, $result['error']);
        $this->assertEquals('user@test.com', $result['lastUsername']);
    }

    public function testGetLoginDataReturnsNullErrorWhenNoError(): void
    {
        $authUtils = $this->createMock(AuthenticationUtils::class);
        $authUtils->method('getLastAuthenticationError')->willReturn(null);
        $authUtils->method('getLastUsername')->willReturn('user@test.com');

        $service = new SecurityService($authUtils);
        $result = $service->getLoginData();

        $this->assertNull($result['error']);
        $this->assertEquals('user@test.com', $result['lastUsername']);
    }
}
