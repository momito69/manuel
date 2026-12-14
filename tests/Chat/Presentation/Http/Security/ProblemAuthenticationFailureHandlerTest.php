<?php

declare(strict_types=1);

namespace App\Tests\Chat\Presentation\Http\Security;

use App\Chat\Presentation\Http\Security\ProblemAuthenticationFailureHandler;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;

final class ProblemAuthenticationFailureHandlerTest extends TestCase
{
    public function testAnInvalidTokenIsAnUnauthorizedProblem(): void
    {
        $exception = $this->refuse(new BadCredentialsException());

        $this->assertSame(401, $exception->getStatusCode());
        $this->assertSame('Invalid credentials.', $exception->getMessage());
        $this->assertSame(['WWW-Authenticate' => 'Bearer error="invalid_token",error_description="Invalid credentials."'], $exception->getHeaders());
        $this->assertNull($exception->getPrevious());
    }

    public function testTheDescriptionIsAQuotedString(): void
    {
        $exception = $this->refuse(new CustomUserMessageAuthenticationException('The "{{ claim }}" claim is {{ state }}.', ['{{ claim }}' => 'exp', '{{ state }}' => 'past\\due']));

        $this->assertSame('The "exp" claim is past\\due.', $exception->getMessage());
        $this->assertSame('Bearer error="invalid_token",error_description="The \\"exp\\" claim is past\\\\due."', $exception->getHeaders()['WWW-Authenticate']);
    }

    private function refuse(AuthenticationException $exception): UnauthorizedHttpException
    {
        try {
            new ProblemAuthenticationFailureHandler()->onAuthenticationFailure(new Request(), $exception);
        } catch (UnauthorizedHttpException $unauthorized) {
            return $unauthorized;
        }
    }
}
