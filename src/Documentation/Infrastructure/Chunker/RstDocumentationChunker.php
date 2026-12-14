<?php

declare(strict_types=1);

namespace App\Documentation\Infrastructure\Chunker;

use App\Documentation\Domain\Model\DocumentationChunk;
use App\Documentation\Domain\Port\DocumentationChunkerInterface;
use Symfony\AI\Store\Document\Loader\DirectoryLoader;
use Symfony\AI\Store\Document\Loader\RstLoader;
use Symfony\AI\Store\Document\TextDocument;

final class RstDocumentationChunker implements DocumentationChunkerInterface
{
    /**
     * @return \Generator<int, DocumentationChunk>
     */
    public function chunk(string $path, string $version): \Generator
    {
        $root = realpath($path);
        if (false === $root || !is_dir($root)) {
            throw new \InvalidArgumentException(\sprintf('"%s" is not a directory.', $path));
        }

        $loader = new DirectoryLoader(['rst' => new RstLoader()]);
        $pageTitles = [];
        $anchors = [];
        $url = '';
        $previousParentId = null;

        foreach ($loader->load($root) as $document) {
            if (!$document instanceof TextDocument) {
                continue;
            }

            $metadata = $document->getMetadata();
            $source = $metadata->getSource();
            $sectionTitle = $metadata->getTitle();
            if (null === $source || null === $sectionTitle || '' === $sectionTitle) {
                continue;
            }

            $relativePath = substr($source, \strlen($root) + 1);
            if (str_starts_with($relativePath, '_')) {
                continue;
            }

            $parentId = $metadata->getParentId();
            if (null === $parentId || $parentId !== $previousParentId) {
                $anchor = $this->anchor($sectionTitle, $anchors[$relativePath]);
                $url = \sprintf('https://symfony.com/doc/%s/%s.html', $version, substr($relativePath, 0, -4));
                if (isset($pageTitles[$relativePath]) && '' !== $anchor) {
                    $url .= '#'.$anchor;
                }
            }
            $previousParentId = $parentId;
            $pageTitle = $pageTitles[$relativePath] ??= $sectionTitle;

            yield new DocumentationChunk($version, $relativePath, $pageTitle, $sectionTitle, $document->getContent(), $url);
        }
    }

    /**
     * @param array<string, int>|null $seen
     */
    private function anchor(string $title, ?array &$seen): string
    {
        $anchor = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-');
        if ('' === $anchor) {
            return '';
        }
        $occurrence = $seen[$anchor] ?? 0;
        $seen[$anchor] = $occurrence + 1;

        return 0 === $occurrence ? $anchor : \sprintf('%s-%d', $anchor, $occurrence);
    }
}
