<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Controller;

use App\Chat\Application\Command\CreateMessageCommand;
use App\Chat\Application\Query\ListMessagesQuery;
use App\Chat\Domain\Model\Message;
use App\Chat\Presentation\Http\Input\MessageInput;
use App\Chat\Presentation\Http\Output\MessageItemOutput;
use App\Chat\Presentation\Http\Output\MessageListOutput;
use App\Chat\Presentation\Http\Output\ReplyOutput;
use App\Shared\Application\Port\CommandBusInterface;
use App\Shared\Application\Port\QueryBusInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route(path: '/chats/{id}/messages', name: 'api_message_', requirements: ['id' => Requirement::UUID], format: 'json')]
#[OA\Tag(name: 'Messages')]
#[OA\Response(ref: '#/components/responses/Unauthorized', response: Response::HTTP_UNAUTHORIZED)]
#[OA\Response(ref: '#/components/responses/NotFound', response: Response::HTTP_NOT_FOUND)]
final class MessageController extends AbstractController
{
    public function __construct(
        private readonly CommandBusInterface $commandBus,
        private readonly QueryBusInterface $queryBus,
        private readonly ObjectMapperInterface $objectMapper,
    ) {
    }

    #[Route(name: 'list', methods: [Request::METHOD_GET])]
    #[OA\Response(response: Response::HTTP_OK, description: 'The messages of the chat.', content: new Model(type: MessageListOutput::class))]
    public function list(string $id, #[CurrentUser] UserInterface $user): JsonResponse
    {
        $messages = $this->queryBus->query(new ListMessagesQuery($id, $user->getUserIdentifier()));

        return $this->json(new MessageListOutput(array_map(
            fn (Message $message): MessageItemOutput => $this->objectMapper->map($message, MessageItemOutput::class),
            $messages,
        )));
    }

    #[Route(name: 'create', methods: [Request::METHOD_POST])]
    #[OA\Response(response: Response::HTTP_OK, description: 'The reply of the assistant, with the documentation pages it comes from.', content: new Model(type: ReplyOutput::class))]
    #[OA\Response(ref: '#/components/responses/MalformedBody', response: Response::HTTP_BAD_REQUEST)]
    #[OA\Response(ref: '#/components/responses/Conflict', response: Response::HTTP_CONFLICT)]
    #[OA\Response(ref: '#/components/responses/ValidationFailed', response: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[OA\Response(ref: '#/components/responses/AssistantUnavailable', response: Response::HTTP_TOO_MANY_REQUESTS)]
    public function create(string $id, #[MapRequestPayload] MessageInput $input, #[CurrentUser] UserInterface $user): JsonResponse
    {
        $reply = $this->commandBus->command(new CreateMessageCommand($id, $input->id, $user->getUserIdentifier(), $input->content));

        return $this->json($this->objectMapper->map($reply, ReplyOutput::class));
    }
}
