<?php

namespace App\Security;

use App\Entity\User;
use App\Tenancy\TenantOwned;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Lets users act on their own tenant's records only.
 *
 * TenantFilter already hides other tenants' records; this still holds if a record is loaded
 * some other way, and is the place to add finer rules per user or role.
 *
 * @extends Voter<string, TenantOwned>
 */
final class TenantVoter extends Voter
{
    public const VIEW = 'RECORD_VIEW';
    public const EDIT = 'RECORD_EDIT';
    public const DELETE = 'RECORD_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof TenantOwned && \in_array($attribute, [self::VIEW, self::EDIT, self::DELETE], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        return $user instanceof User && $subject->getTenant()?->getId() === $user->getTenant()->getId();
    }
}
