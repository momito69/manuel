<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Output;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;

final readonly class MessageListOutput
{
    /**
     * @param MessageItemOutput[] $messages
     */
    public function __construct(
        #[OA\Property(type: 'array', items: new OA\Items(ref: new Model(type: MessageItemOutput::class)))]
        public array $messages,
    ) {
    }
}
