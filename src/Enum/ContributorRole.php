<?php

namespace App\Enum;

enum ContributorRole: string
{
    case Author = 'author';
    case Translator = 'translator';
    case Illustrator = 'illustrator';
    case Director = 'director';
}