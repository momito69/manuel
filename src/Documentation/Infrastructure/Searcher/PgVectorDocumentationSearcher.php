<?php

declare(strict_types=1);

namespace App\Documentation\Infrastructure\Searcher;

use App\Documentation\Domain\Model\DocumentationChunk;
use App\Documentation\Domain\Model\IndexedVersions;
use App\Documentation\Domain\Port\DocumentationSearcherInterface;
use Doctrine\DBAL\Connection;
use Symfony\AI\Store\Document\Metadata;
use Symfony\AI\Store\Document\VectorizerInterface;
use Symfony\AI\Store\Query\VectorQuery;
use Symfony\AI\Store\StoreInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class PgVectorDocumentationSearcher implements DocumentationSearcherInterface
{
    public function __construct(
        #[Target('documentation')]
        private VectorizerInterface $vectorizer,
        #[Target('documentation')]
        private StoreInterface $store,
        private Connection $connection,
        #[Autowire(param: 'app.documentation.table')]
        private string $table,
    ) {
    }

    public function versions(): IndexedVersions
    {
        $versions = $this->connection->fetchFirstColumn(\sprintf(
            "SELECT DISTINCT metadata->>'version' FROM %s WHERE metadata->>'version' IS NOT NULL",
            $this->table,
        ));

        return new IndexedVersions(array_values(array_filter($versions, \is_string(...))));
    }

    public function search(string $query, string $version, int $limit, ?float $maxDistance = null, ?string $component = null): array
    {
        $chunks = [];
        $where = "metadata->>'version' = :version";
        $params = ['version' => $version];
        if (null !== $component) {
            $paths = [];
            foreach ($this->namesOf($component) as $i => $name) {
                foreach (['' => 'guide', 'components/' => 'component'] as $prefix => $kind) {
                    // starts_with() rather than LIKE, whose _ wildcard would match any character of service_container/
                    $paths[] = \sprintf("metadata->>'path' = :%s_page_%d OR starts_with(metadata->>'path', :%s_folder_%d)", $kind, $i, $kind, $i);
                    $params[\sprintf('%s_page_%d', $kind, $i)] = $prefix.$name.'.rst';
                    $params[\sprintf('%s_folder_%d', $kind, $i)] = $prefix.$name.'/';
                }
            }
            $where .= ' AND ('.implode(' OR ', $paths).')';
        }
        $options = ['limit' => $limit, 'where' => $where, 'params' => $params];
        if (null !== $maxDistance) {
            $options['maxScore'] = $maxDistance;
        }
        $documents = $this->store->query(new VectorQuery($this->vectorizer->vectorize('search_query: '.$this->withoutSymfony($query))), $options);
        foreach ($documents as $document) {
            $metadata = $document->getMetadata();
            $chunks[] = new DocumentationChunk(
                $this->string($metadata, 'version'),
                $this->string($metadata, 'path'),
                $this->string($metadata, 'page_title'),
                $this->string($metadata, 'section_title'),
                $this->string($metadata, Metadata::KEY_TEXT),
                $this->string($metadata, 'url'),
                $document->getScore(),
            );
        }

        return $chunks;
    }

    /**
     * @return string[]
     */
    private function namesOf(string $component): array
    {
        // The documentation names a topic in the singular or the plural: forms.rst next to form/
        $singular = str_ends_with($component, 's') ? substr($component, 0, -1) : $component;

        return array_values(array_unique(['' === $singular ? $component : $singular, $singular.'s']));
    }

    private function withoutSymfony(string $query): string
    {
        $terms = trim((string) preg_replace(['/\bsymfony\b/i', '/\s{2,}/'], ['', ' '], $query));

        return '' === $terms ? $query : $terms;
    }

    private function string(Metadata $metadata, string $key): string
    {
        $value = $metadata[$key] ?? null;
        if (!\is_string($value)) {
            throw new \UnexpectedValueException(\sprintf('Metadata "%s" must be a string, %s found.', $key, get_debug_type($value)));
        }

        return $value;
    }
}
