<?php

declare(strict_types=1);

namespace Paysera\BearerAuthenticationBundle\Tests;

use Paysera\BearerAuthenticationBundle\Entity\BearerUserInterface;
use Paysera\BearerAuthenticationBundle\Security\BearerPassportAuthenticator;
use Paysera\BearerAuthenticationBundle\Security\User\BearerUserProvider;
use Paysera\BearerAuthenticationBundle\Security\User\HandlerInterface;
use Paysera\BearerAuthenticationBundle\Tests\Fixtures\IdentifierUser;
use Paysera\BearerAuthenticationBundle\Tests\Fixtures\UsernameUser;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\User\UserProviderInterface;

class BearerTest extends TestCase
{
    private $tokenStorage;
    private $logger;
    private $userProvider;

    public function setUp(): void
    {
        parent::setUp();

        if (Kernel::MAJOR_VERSION < 5) {
            $this->markTestSkipped('Skipping tests for below symfony 5');
        }

        $this->tokenStorage = $this->createMock(TokenStorageInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->userProvider = $this->createMock(UserProviderInterface::class);
    }

    /**
     * @dataProvider dataBearerHeaders
     */
    public function testBearerAuthenticatorSupport(string $bearerToken, bool $expected): void
    {
        $request = new Request();
        $request->headers->add(['Authorization' => $bearerToken]);

        $this->assertSame($expected, $this->createAuthenticator()->supports($request));
    }

    public function testSupportsLogsHeaderNamesOnly(): void
    {
        $request = new Request();
        $request->headers->replace(['Authorization' => 'Bearer secret-token', 'Cookie' => 'session=secret-cookie']);

        $this->logger
            ->expects($this->once())
            ->method('debug')
            ->with('bearer authorization approach logged', ['headers' => ['authorization', 'cookie']])
        ;

        $this->createAuthenticator()->supports($request);
    }

    public function testAuthenticationFailureLogDoesNotContainToken(): void
    {
        $request = new Request();
        $request->headers->add(['Authorization' => 'Bearer secret-token']);
        $this->userProvider = $this->createMock(BearerUserProvider::class);
        $this->userProvider
            ->method('loadUserByIdentifier')
            ->willThrowException(new AuthenticationException('Bad credentials.'))
        ;
        $this->logger
            ->expects($this->once())
            ->method('debug')
            ->with('authentication failed for token', [AuthenticationException::class])
        ;

        $this->expectException(AuthenticationException::class);

        $this->createAuthenticator()->authenticate($request);
    }

    public function testAuthenticatesUserWithIdentifier(): void
    {
        if (Kernel::MAJOR_VERSION < 6) {
            $this->markTestSkipped('A user without getUsername() is possible since symfony 6');
        }

        $this->assertAuthenticates(new IdentifierUser(), 'identifier-user');
    }

    public function testAuthenticatesUserWithUsernameOnly(): void
    {
        if (Kernel::MAJOR_VERSION >= 6) {
            $this->markTestSkipped('getUserIdentifier() is required since symfony 6');
        }

        $deprecations = [];
        set_error_handler(static function (int $type, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, E_USER_DEPRECATED);

        try {
            $token = $this->assertAuthenticates(new UsernameUser(), 'username-user');
        } finally {
            restore_error_handler();
        }

        $this->assertTrue($token->isAuthenticated(false));
        $this->assertSame([], preg_grep('/setAuthenticated/', $deprecations));
    }

    public function testOnAuthenticationSuccess(): void
    {
        $token = $this->createMock(TokenInterface::class);

        $this->tokenStorage
            ->expects($this->once())
            ->method('setToken')
            ->with($token)
        ;

        $response = $this
            ->createAuthenticator()
            ->onAuthenticationSuccess(new Request(), $token, 'test')
        ;

        $this->assertNull($response);
    }

    public function testAuthenticationFailedWhenBearerNotFound(): void
    {
        $request = new Request();
        $this->expectException(AuthenticationException::class);

        $this->createAuthenticator()->authenticate($request);
    }

    public static function dataBearerHeaders(): array
    {
        return [
            ['Bearer abc123', true],
            ['Bearerabc123', false],
            ['Bearer123', false],
            ['Bearer@#$', false],
            ['Bear', false],
            ['', false],
        ];
    }

    private function assertAuthenticates(BearerUserInterface $user, string $expectedName): TokenInterface
    {
        $handler = $this->createMock(HandlerInterface::class);
        $handler->method('getByToken')->with('token123')->willReturn($user);
        $this->userProvider = new BearerUserProvider();
        $this->userProvider->addHandler($handler);
        $this->logger->expects($this->once())->method('info')->with('Authenticated', [$expectedName]);

        $request = new Request();
        $request->headers->add(['Authorization' => 'Bearer token123']);

        $authenticator = $this->createAuthenticator();
        $token = $authenticator->createToken($authenticator->authenticate($request), 'test');

        $this->assertSame($user, $token->getUser());

        return $token;
    }

    private function createAuthenticator(): BearerPassportAuthenticator
    {
        return new BearerPassportAuthenticator(
            $this->tokenStorage,
            $this->logger,
            $this->userProvider,
        );
    }
}
