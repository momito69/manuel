<?php

declare(strict_types=1);

namespace App\Tests\Chat\Presentation\Http\Security;

use App\Chat\Presentation\Http\Security\ProblemAuthenticationEntryPoint;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\InsufficientAuthenticationException;

final class ProblemAuthenticationEntryPointTest extends TestCase
{
    public function testARequestWithoutTokenIsAnUnauthorizedProblem(): void
    {
        $exception = $this->start(new InsufficientAuthenticationException());

        $this->assertSame(401, $exception->getStatusCode());
        $this->assertSame('Not privileged to request the resource.', $exception->getMessage());
        $this->assertSame(['WWW-Authenticate' => 'Bearer'], $exception->getHeaders());
    }

    public function testDescribesAStartWithoutException(): void
    {
        $this->assertSame('Full authentication is required to access this resource.', $this->start(null)->getMessage());
    }

    private function start(?AuthenticationException $exception): UnauthorizedHttpException
    {
        try {
            new ProblemAuthenticationEntryPoint()->start(new Request(), $exception);
        } catch (UnauthorizedHttpException $unauthorized) {
            return $unauthorized;
        }
    }
}
