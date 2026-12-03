<?php

namespace App\Domains\Journal\Enums;

enum LearningKind: string
{
    case Note = 'note';
    case Bookmark = 'bookmark';
    case Article = 'article';
    case Book = 'book';
    case Course = 'course';
    case Video = 'video';
}
