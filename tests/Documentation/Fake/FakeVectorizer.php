<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Fake;

use Symfony\AI\Platform\Vector\Vector;
use Symfony\AI\Store\Document\DocumentInterface;
use Symfony\AI\Store\Document\VectorDocument;
use Symfony\AI\Store\Document\VectorDocumentInterface;
use Symfony\AI\Store\Document\VectorizerInterface;

final class FakeVectorizer implements VectorizerInterface
{
    private const int DIMENSIONS = 768;

    /** @var string[] */
    public array $texts = [];

    public function vectorize(string|\Stringable|DocumentInterface|array $values, array $options = []): Vector|VectorDocumentInterface|array
    {
        if (\is_array($values)) {
            $vectors = [];
            foreach ($values as $key => $value) {
                $vectors[$key] = $this->vectorize($value);
            }

            return $vectors;
        }

        if ($values instanceof DocumentInterface) {
            $content = $values->getContent();
            if (!\is_string($content)) {
                throw new \InvalidArgumentException('Only string content can be vectorized.');
            }

            return new VectorDocument($values->getId(), $this->embed($content), $values->getMetadata());
        }

        return $this->embed((string) $values);
    }

    private function embed(string $text): Vector
    {
        $this->texts[] = $text;
        $data = array_fill(0, self::DIMENSIONS, 0.0);
        foreach (preg_split('/\W+/u', mb_strtolower($text), -1, \PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            ++$data[crc32($word) % self::DIMENSIONS];
        }

        $norm = sqrt(array_sum(array_map(static fn (float $x): float => $x * $x, $data)));

        return new Vector(array_values(array_map(static fn (float $x): float => $x / $norm, $data)));
    }
}
