<?php

namespace App\Support;

/**
 * The ready-made pictures in public/avatars. The order decides which one a new
 * account starts with, so add new names at the end.
 */
class Avatars
{
    public const array NAMES = ['fox', 'cat', 'bear', 'panda', 'rabbit', 'owl', 'penguin', 'frog', 'chick', 'koala', 'lion', 'elephant'];

    public static function url(string $name): string
    {
        return asset("avatars/{$name}.svg");
    }
}
