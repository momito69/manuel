<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

// Replaces the text/plain challenge of the access token authenticator, so that a request without a token gets a problem document too.
final readonly class ProblemAuthenticationEntryPoint implements AuthenticationEntryPointInterface
{
    public function start(Request $request, ?AuthenticationException $authException = null): never
    {
        $description = $authException instanceof AuthenticationException
            ? strtr($authException->getMessageKey(), $authException->getMessageData())
            : 'Full authentication is required to access this resource.';

        throw new UnauthorizedHttpException('Bearer', $description);
    }
}
