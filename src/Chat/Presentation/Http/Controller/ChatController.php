<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Controller;

use App\Chat\Application\Command\CreateChatCommand;
use App\Chat\Application\Command\DeleteChatCommand;
use App\Chat\Application\Command\UpdateChatCommand;
use App\Chat\Application\Query\GetChatQuery;
use App\Chat\Application\Query\ListChatsQuery;
use App\Chat\Domain\Model\Chat;
use App\Chat\Presentation\Http\Input\ChatInput;
use App\Chat\Presentation\Http\Input\CreateChatInput;
use App\Chat\Presentation\Http\Input\ListChatsInput;
use App\Chat\Presentation\Http\Output\ChatItemOutput;
use App\Chat\Presentation\Http\Output\ChatListOutput;
use App\Chat\Presentation\Http\Security\ChatVoter;
use App\Shared\Application\Port\CommandBusInterface;
use App\Shared\Application\Port\QueryBusInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/chats', name: 'api_chat_', format: 'json')]
#[OA\Tag(name: 'Chats')]
#[OA\Response(ref: '#/components/responses/Unauthorized', response: Response::HTTP_UNAUTHORIZED)]
final class ChatController extends AbstractController
{
    public function __construct(
        private readonly CommandBusInterface $commandBus,
        private readonly QueryBusInterface $queryBus,
        private readonly ObjectMapperInterface $objectMapper,
    ) {
    }

    #[Route(name: 'list', methods: [Request::METHOD_GET])]
    #[OA\Response(response: Response::HTTP_OK, description: 'A page of the chats of the user, newest first; with `pinned=true`, the pinned ones only, most recently pinned first.', content: new Model(type: ChatListOutput::class))]
    #[OA\Response(ref: '#/components/responses/InvalidQuery', response: Response::HTTP_BAD_REQUEST)]
    public function list(
        #[CurrentUser] UserInterface $user,
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)] ListChatsInput $input = new ListChatsInput(),
    ): JsonResponse {
        $page = $this->queryBus->query(new ListChatsQuery($user->getUserIdentifier(), $input->limit, $input->before, $input->pinned()));

        return $this->json(new ChatListOutput(
            array_map(fn (Chat $chat): ChatItemOutput => $this->objectMapper->map($chat, ChatItemOutput::class), $page->chats),
            $page->next,
        ));
    }

    #[Route(name: 'create', methods: [Request::METHOD_POST])]
    #[OA\Response(response: Response::HTTP_CREATED, description: 'The chat is created under the id of the body, titled "New chat" when the body gives no title.', headers: [new OA\Header(header: 'Location', description: 'The path of the created chat.', schema: new OA\Schema(type: 'string'))])]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'The user already has a chat under this id: nothing is created and the chat is left as it is.')]
    #[OA\Response(ref: '#/components/responses/MalformedBody', response: Response::HTTP_BAD_REQUEST)]
    #[OA\Response(response: Response::HTTP_CONFLICT, description: 'The id cannot be used.', content: new OA\MediaType(mediaType: 'application/problem+json', schema: new OA\Schema(ref: '#/components/schemas/Problem')))]
    #[OA\Response(ref: '#/components/responses/ValidationFailed', response: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function create(#[CurrentUser] UserInterface $user, #[MapRequestPayload] CreateChatInput $input): Response
    {
        if (!$this->commandBus->command(new CreateChatCommand($input->id, $user->getUserIdentifier(), $input->title))) {
            return new Response(status: Response::HTTP_NO_CONTENT);
        }

        return new Response(status: Response::HTTP_CREATED, headers: ['Location' => $this->generateUrl('api_chat_show', ['id' => strtolower($input->id)])]);
    }

    #[Route(path: '/{id}', name: 'show', requirements: ['id' => Requirement::UUID], methods: [Request::METHOD_GET])]
    #[IsGranted(ChatVoter::VIEW, subject: 'id', message: 'The chat does not exist.', statusCode: Response::HTTP_NOT_FOUND)]
    #[OA\Response(response: Response::HTTP_OK, description: 'The chat, as the list shows it.', content: new Model(type: ChatItemOutput::class))]
    #[OA\Response(ref: '#/components/responses/NotFound', response: Response::HTTP_NOT_FOUND)]
    public function show(string $id): JsonResponse
    {
        return $this->json($this->objectMapper->map($this->queryBus->query(new GetChatQuery($id)), ChatItemOutput::class));
    }

    #[Route(path: '/{id}', name: 'update', requirements: ['id' => Requirement::UUID], methods: [Request::METHOD_PUT])]
    #[IsGranted(ChatVoter::EDIT, subject: 'id', message: 'The chat does not exist.', statusCode: Response::HTTP_NOT_FOUND)]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'The chat is replaced by the body: renamed to `title`, pinned now when `pinned` is true and it was not, unpinned when false. A field sent back as it was changes nothing.')]
    #[OA\Response(ref: '#/components/responses/NotFound', response: Response::HTTP_NOT_FOUND)]
    #[OA\Response(ref: '#/components/responses/ValidationFailed', response: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function update(string $id, #[MapRequestPayload] ChatInput $input): Response
    {
        $this->commandBus->command(new UpdateChatCommand($id, $input->title, $input->pinned));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    #[Route(path: '/{id}', name: 'delete', requirements: ['id' => Requirement::UUID], methods: [Request::METHOD_DELETE])]
    #[IsGranted(ChatVoter::EDIT, subject: 'id', message: 'The chat does not exist.', statusCode: Response::HTTP_NOT_FOUND)]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'The chat and its messages are deleted.')]
    #[OA\Response(ref: '#/components/responses/NotFound', response: Response::HTTP_NOT_FOUND)]
    public function delete(string $id): Response
    {
        $this->commandBus->command(new DeleteChatCommand($id));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
