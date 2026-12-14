<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Security;

use App\Chat\Domain\Port\ChatRepositoryInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * @extends Voter<string, string>
 */
final class ChatVoter extends Voter
{
    public const string EDIT = 'CHAT_EDIT';
    public const string VIEW = 'CHAT_VIEW';

    public function __construct(
        private readonly ChatRepositoryInterface $chatRepository,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::EDIT, self::VIEW], true) && \is_string($subject);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        return $user instanceof UserInterface && $this->chatRepository->exists($subject, $user->getUserIdentifier());
    }
}
