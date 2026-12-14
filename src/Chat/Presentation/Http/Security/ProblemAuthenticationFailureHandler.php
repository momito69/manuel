<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;

final class ProblemAuthenticationFailureHandler implements AuthenticationFailureHandlerInterface
{
    // Thrown without the authentication exception as previous: the firewall would catch it again and lose the header.
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): never
    {
        $description = strtr($exception->getMessageKey(), $exception->getMessageData());

        throw new UnauthorizedHttpException(\sprintf('Bearer error="invalid_token",error_description="%s"', addcslashes($description, '"\\')), $description);
    }
}
