<?php

declare(strict_types=1);

namespace Paysera\BearerAuthenticationBundle\Tests\Functional;

use Paysera\BearerAuthenticationBundle\Security\BearerPassportAuthenticator;
use Paysera\BearerAuthenticationBundle\Tests\Fixtures\ApiController;
use Paysera\BearerAuthenticationBundle\Tests\Fixtures\BearerHandler;
use Paysera\BearerAuthenticationBundle\Tests\Fixtures\PasswordUser;
use Paysera\BearerAuthenticationBundle\Tests\Fixtures\PasswordUserProvider;
use Paysera\BearerAuthenticationBundle\Tests\Fixtures\TestKernel;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Security\Core\Exception\AuthenticationCredentialsNotFoundException;

class BearerAuthenticationTest extends TestCase
{
    private const BEARER_USER_PROVIDER = 'paysera_bearer_authentication.security_user.bearer_user_provider';

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/' . uniqid('bearer_authentication_', true);
        (new Filesystem())->mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->directory);

        parent::tearDown();
    }

    /**
     * @dataProvider dataBearerRequests
     */
    public function testBearerAccessToRoleApi(
        array $firewall,
        ?string $header,
        int $expectedStatus,
        int $expectedCalls
    ): void {
        $request = Request::create('/api');
        if ($header !== null) {
            $request->headers->set('Authorization', $header);
        }

        $this->assertAccess(self::BEARER_USER_PROVIDER, $firewall, $request, $expectedStatus, $expectedCalls);
    }

    public static function dataBearerRequests(): iterable
    {
        $firewalls = ['bearer key' => ['bearer' => true]];
        if (Kernel::MAJOR_VERSION >= 5) {
            $firewalls['custom authenticator'] = ['custom_authenticators' => [BearerPassportAuthenticator::class]];
        }

        foreach ($firewalls as $name => $firewall) {
            yield $name . ', valid token' => [$firewall, 'Bearer ' . BearerHandler::VALID_TOKEN, 200, 1];
            yield $name . ', invalid token' => [$firewall, 'Bearer invalid-token', 401, 0];
            yield $name . ', missing token' => [$firewall, null, 401, 0];
        }
    }

    /**
     * @dataProvider dataPasswordRequests
     */
    public function testPasswordAccessToRoleApiWithoutRoles(
        string $password,
        int $expectedStatus,
        int $expectedCalls
    ): void {
        $request = Request::create('/api', 'GET', [], [], [], ['PHP_AUTH_USER' => 'user', 'PHP_AUTH_PW' => $password]);

        $this->assertAccess(
            PasswordUserProvider::class,
            ['http_basic' => true],
            $request,
            $expectedStatus,
            $expectedCalls
        );
    }

    public static function dataPasswordRequests(): iterable
    {
        yield 'valid password' => [PasswordUser::PASSWORD, 200, 1];
        yield 'invalid password' => ['invalid', 401, 0];
    }

    private function assertAccess(
        string $userProvider,
        array $firewall,
        Request $request,
        int $expectedStatus,
        int $expectedCalls
    ): void {
        $kernel = new TestKernel($this->directory, $userProvider, $firewall);

        try {
            $status = $kernel->handle($request)->getStatusCode();
        } catch (AuthenticationCredentialsNotFoundException $exception) {
            $this->assertSame(4, Kernel::MAJOR_VERSION);
            $status = 401;
        }

        $this->assertSame($expectedStatus, $status);
        $this->assertSame($expectedCalls, $kernel->getContainer()->get(ApiController::class)->calls);
    }
}
