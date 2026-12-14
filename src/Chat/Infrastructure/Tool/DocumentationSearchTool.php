<?php

declare(strict_types=1);

namespace App\Chat\Infrastructure\Tool;

use App\Documentation\Domain\Enum\SearchScope;
use App\Documentation\Domain\Port\DocumentationSearcherInterface;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;
use Symfony\AI\Agent\Toolbox\Source\HasSourcesInterface;
use Symfony\AI\Agent\Toolbox\Source\HasSourcesTrait;
use Symfony\AI\Agent\Toolbox\Source\Source;
use Symfony\AI\Platform\Contract\JsonSchema\Attribute\Schema;

#[AsTool(self::NAME, 'Search the Symfony documentation and return the most relevant chunks with the URL of their page')]
final class DocumentationSearchTool implements HasSourcesInterface
{
    use HasSourcesTrait;

    public const string NAME = 'search_documentation';

    public function __construct(
        private readonly DocumentationSearcherInterface $searcher,
    ) {
    }

    public function __invoke(
        #[Schema(description: 'What to look for, in English, as a short question or keywords')]
        string $query,
        #[Schema(description: 'Only search the pages of this component or topic, named like its page in the documentation, such as "messenger", "console" or "service_container"; leave it out unless the question names it', pattern: '^[a-z][a-z0-9_]*$')]
        ?string $component = null,
        #[Schema(description: 'Symfony version of the documentation, a string written "major.minor" such as "8.1": the one the user names in the question or earlier in the chat, the last one named; leave it out when the user names none, to search the latest indexed version', pattern: '^\d+\.\d+$')]
        ?string $version = null,
    ): string {
        $versions = $this->searcher->versions();
        $latest = $versions->latest();
        if (null === $latest) {
            return 'The documentation index is empty.';
        }

        if (null !== $version && !$versions->contains($version)) {
            return \sprintf('Symfony %1$s is not indexed. Indexed versions: %2$s. Do not search it again: find the answer about Symfony %1$s by your own means, and say that it does not come from the indexed documentation.', $version, implode(', ', $versions->all()));
        }

        $version ??= $latest;

        $chunks = $this->searcher->search($query, $version, limit: SearchScope::Precise->limit(), component: $component);

        if ([] === $chunks && null !== $component) {
            return \sprintf('No chunk of the "%s" pages of the Symfony %s documentation matches this query. Search again without the component, which may be named differently in the documentation.', $component, $version);
        }

        if ([] === $chunks) {
            return \sprintf('No chunk of the Symfony %s documentation matches this query.', $version);
        }

        $sections = [];
        foreach ($chunks as $chunk) {
            $title = $chunk->hasAnchor() ? \sprintf('%s > %s', $chunk->pageTitle, $chunk->sectionTitle) : $chunk->pageTitle;
            $this->addSource(new Source($title, $chunk->url, $chunk->content));
            $sections[] = \sprintf("## %s > %s\nURL: %s\n\n%s", $chunk->pageTitle, $chunk->sectionTitle, $chunk->url, $chunk->content);
        }

        return implode("\n\n---\n\n", $sections);
    }
}
