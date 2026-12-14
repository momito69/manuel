<?php

declare(strict_types=1);

namespace App\Documentation\Presentation\Mcp\Tool;

use App\Documentation\Application\Query\ListDocumentationChunksQuery;
use App\Documentation\Application\Query\ListDocumentationVersionsQuery;
use App\Documentation\Domain\Enum\SearchScope;
use App\Shared\Application\Port\QueryBusInterface;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[McpTool(
    name: 'search_documentation',
    description: 'Search the official Symfony documentation and return the most relevant chunks with the URL of their page and their distance to the question, the lower the closer',
    annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false),
)]
final readonly class SearchDocumentationTool
{
    public function __construct(
        private QueryBusInterface $queryBus,
        #[Autowire(param: 'app.documentation.max_distance')]
        private float $maxDistance,
        #[Autowire(param: 'app.documentation.margin')]
        private float $margin,
    ) {
    }

    public function __invoke(
        #[Schema(description: 'What to look for, in English, as a short question or keywords', minLength: 1, maxLength: 1000)]
        string $question,
        // A number too: Claude Code drops the type of this argument and sends "7.2" as 7.2, which the SDK casts back to a string.
        #[Schema(definition: [
            'type' => ['null', 'string', 'number'],
            'pattern' => '^\d+\.\d+$',
            'description' => 'Symfony version of the documentation, a string written "major.minor" such as "8.1": the one the user names, or else the one the composer.lock of their project installs; leave it out otherwise, to search the latest indexed version',
        ])]
        ?string $version = null,
        #[Schema(description: 'Only search the pages of this component or topic, named like its page in the documentation, such as "messenger", "console" or "service_container"; leave it out unless the question names it', pattern: '^[a-z][a-z0-9_]*$')]
        ?string $component = null,
        #[Schema(description: 'How wide to search: "precise" (the default) to look up one name, option or behaviour, "broad" to survey a topic or list everything that exists')]
        ?SearchScope $scope = null,
    ): string {
        if (null !== $version && !str_contains($version, '.')) {
            $version .= '.0';
        }

        $versions = $this->queryBus->query(new ListDocumentationVersionsQuery());
        $latest = $versions->latest();
        if (null === $latest) {
            return 'The documentation index is empty.';
        }

        if (null !== $version && !$versions->contains($version)) {
            return \sprintf('Symfony %1$s is not indexed. Indexed versions: %2$s. Do not search it again: find the answer about Symfony %1$s by your own means, and say that it does not come from the indexed documentation.', $version, implode(', ', $versions->all()));
        }

        $version ??= $latest;
        $scope ??= SearchScope::Precise;

        $chunks = $this->queryBus->query(new ListDocumentationChunksQuery($question, $version, limit: $scope->limit(), maxDistance: $this->maxDistance, margin: $this->margin, component: $component));

        if ([] === $chunks && null !== $component) {
            return \sprintf('No chunk of the "%s" pages of the Symfony %s documentation matches this question. Search again without the component, which may be named differently in the documentation.', $component, $version);
        }

        if ([] === $chunks) {
            return \sprintf('No chunk of the Symfony %s documentation matches this question. If the question was badly worded, search once more with other keywords in English; otherwise say that the documentation does not cover it instead of answering from memory.', $version);
        }

        $sections = [];
        foreach ($chunks as $chunk) {
            $distance = null === $chunk->distance ? '' : \sprintf("\nDistance: %.3f", $chunk->distance);
            $sections[] = \sprintf("## %s > %s\nURL: %s%s\n\n%s", $chunk->pageTitle, $chunk->sectionTitle, $chunk->url, $distance, $chunk->content);
        }

        return implode("\n\n---\n\n", $sections);
    }
}
