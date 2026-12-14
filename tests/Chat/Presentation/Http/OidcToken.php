<?php

declare(strict_types=1);

namespace App\Tests\Chat\Presentation\Http;

use Jose\Component\Core\AlgorithmManager;
use Jose\Component\Core\JWKSet;
use Jose\Component\Signature\Algorithm\ES256;
use Symfony\Component\Security\Http\AccessToken\Oidc\OidcTokenGenerator;

final class OidcToken
{
    public static function for(string $user): string
    {
        $keyset = $_SERVER['OIDC_KEYSET'] ?? null;
        \assert(\is_string($keyset));

        // Same audience and issuer as the test firewall in security.yaml.
        return new OidcTokenGenerator(new AlgorithmManager([new ES256()]), JWKSet::createFromJson($keyset), 'manuel-test', ['https://manuel.test'])
            ->generate($user, ttl: 300);
    }
}
