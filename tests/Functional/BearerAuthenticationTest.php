<?php

declare(strict_types=1);

namespace Paysera\BearerAuthenticationBundle\Tests\Functional;

use Paysera\BearerAuthenticationBundle\Security\BearerPassportAuthenticator;
use Paysera\BearerAuthenticationBundle\Tests\Fixtures\ApiController;
use Paysera\BearerAuthenticationBundle\Tests\Fixtures\BearerHandler;
use Paysera\BearerAuthenticationBundle\Tests\Fixtures\TestKernel;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Kernel;

class BearerAuthenticationTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        if (Kernel::MAJOR_VERSION < 5) {
            $this->markTestSkipped('Skipping tests for below symfony 5');
        }

        $this->directory = sys_get_temp_dir() . '/' . uniqid('bearer_authentication_', true);
        (new Filesystem())->mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        if (isset($this->directory)) {
            (new Filesystem())->remove($this->directory);
        }

        parent::tearDown();
    }

    /**
     * @dataProvider dataRequests
     */
    public function testAccessToRoleApi(array $firewall, ?string $header, int $expectedStatus, int $expectedCalls): void
    {
        $kernel = new TestKernel($this->directory, $firewall);
        $request = Request::create('/api');
        if ($header !== null) {
            $request->headers->set('Authorization', $header);
        }

        $response = $kernel->handle($request);

        $this->assertSame($expectedStatus, $response->getStatusCode());
        $this->assertSame($expectedCalls, $kernel->getContainer()->get(ApiController::class)->calls);
    }

    public static function dataRequests(): iterable
    {
        $firewalls = [
            'custom authenticator' => ['custom_authenticators' => [BearerPassportAuthenticator::class]],
            'bearer key' => ['bearer' => true],
        ];

        foreach ($firewalls as $name => $firewall) {
            yield $name . ', valid token' => [$firewall, 'Bearer ' . BearerHandler::VALID_TOKEN, 200, 1];
            yield $name . ', invalid token' => [$firewall, 'Bearer invalid-token', 401, 0];
            yield $name . ', missing token' => [$firewall, null, 401, 0];
        }
    }
}
