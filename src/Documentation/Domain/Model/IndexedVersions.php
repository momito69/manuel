<?php

declare(strict_types=1);

namespace App\Documentation\Domain\Model;

final readonly class IndexedVersions
{
    /**
     * @var string[]
     */
    private array $versions;

    /**
     * @param string[] $versions
     */
    public function __construct(array $versions)
    {
        usort($versions, static fn (string $a, string $b): int => version_compare($b, $a));
        $this->versions = $versions;
    }

    /**
     * @return string[]
     */
    public function all(): array
    {
        return $this->versions;
    }

    public function latest(): ?string
    {
        return $this->versions[0] ?? null;
    }

    public function contains(string $version): bool
    {
        return \in_array($version, $this->versions, true);
    }

    public function isEmpty(): bool
    {
        return [] === $this->versions;
    }
}
