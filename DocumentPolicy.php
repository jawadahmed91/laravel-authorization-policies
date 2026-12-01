<?php

declare(strict_types=1);

namespace LaravelExamples\AuthorizationPolicies;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

final class DocumentPolicy
{
    public function view(Authenticatable $user, Model $document): Response
    {
        $userId = $user->getAuthIdentifier();
        $ownerId = $document->getAttribute('user_id');

        return $userId !== null && $ownerId !== null && (string) $userId === (string) $ownerId
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(Authenticatable $user, Model $document): Response
    {
        $ownership = $this->view($user, $document);

        if ($ownership->denied()) {
            return $ownership;
        }

        return $document->getAttribute('published_at') === null
            ? Response::allow()
            : Response::deny('Published documents cannot be edited.');
    }
}
