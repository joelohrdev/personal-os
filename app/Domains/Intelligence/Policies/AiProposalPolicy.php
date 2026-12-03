<?php

namespace App\Domains\Intelligence\Policies;

use App\Domains\Intelligence\Models\AiProposal;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Proposals are private to the person who asked for them; to anyone else they do not exist.
 */
class AiProposalPolicy
{
    public function decide(User $user, AiProposal $proposal): Response
    {
        return $proposal->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
