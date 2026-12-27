<?php

declare(strict_types=1);

namespace Paysera\BearerAuthenticationBundle\Tests;

use Paysera\BearerAuthenticationBundle\Entity\BearerUser;
use Paysera\BearerAuthenticationBundle\Entity\BearerUserInterface;
use Paysera\BearerAuthenticationBundle\Security\Token\BearerToken;
use Paysera\BearerAuthenticationBundle\Security\Voter\BearerVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManager;
use Symfony\Component\Security\Core\Authorization\Voter\RoleVoter;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class BearerVoterTest extends TestCase
{
    public function testBearerUserIsGranted(): void
    {
        $token = $this->createBearerUserToken();

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($token));
        $this->assertTrue($this->isGranted($token));
    }

    public function testCustomBearerUserIsGranted(): void
    {
        $token = new BearerToken();
        $token->setUser($this->createMock(BearerUserInterface::class));

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($token));
        $this->assertTrue($this->isGranted($token));
    }

    public function testTokenWithoutUserIsDenied(): void
    {
        $this->assertNotGranted((new BearerToken())->setToken('token123'));
    }

    public function testOtherUserIsDenied(): void
    {
        $token = new BearerToken();
        $token->setUser($this->createMock(UserInterface::class));

        $this->assertNotGranted($token);
    }

    public function testVoterAbstainsForBearerUserOnOtherToken(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $token->method('getUser')->willReturn(new BearerUser('user', 'token123'));

        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, $this->vote($token));
    }

    public function testOtherAttributeIsIgnored(): void
    {
        $this->assertSame(
            VoterInterface::ACCESS_ABSTAIN,
            (new BearerVoter())->vote($this->createBearerUserToken(), null, ['ROLE_ADMIN'])
        );
    }

    private function createBearerUserToken(): BearerToken
    {
        $token = new BearerToken();
        $token->setUser(new BearerUser('user', 'token123'));

        return $token;
    }

    private function assertNotGranted(TokenInterface $token): void
    {
        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, $this->vote($token));
        $this->assertFalse($this->isGranted($token));
    }

    private function vote(TokenInterface $token): int
    {
        return (new BearerVoter())->vote($token, null, ['ROLE_API']);
    }

    private function isGranted(TokenInterface $token): bool
    {
        return (new AccessDecisionManager([new BearerVoter(), new RoleVoter()]))->decide($token, ['ROLE_API']);
    }
}
