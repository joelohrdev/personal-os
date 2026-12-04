<?php

namespace App\Domains\Reading\Policies;

use App\Domains\Reading\Models\Book;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Books and their reading time are personal. Anyone but their reader gets 404.
 */
class BookPolicy
{
    public function create(User $user): bool
    {
        return $user->currentHousehold() !== null;
    }

    public function view(User $user, Book $book): Response
    {
        return $book->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    public function update(User $user, Book $book): Response
    {
        return $this->view($user, $book);
    }

    public function delete(User $user, Book $book): Response
    {
        return $this->view($user, $book);
    }
}
