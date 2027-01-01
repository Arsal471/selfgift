<?php

namespace App\Actions;

use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Str;

class FindOrCreateCategory
{
    public function handle(User $user, ?string $name): ?Category
    {
        $name = Str::squish($name ?? '');

        if ($name === '') {
            return null;
        }

        return $user->categories()->get()->first(fn (Category $c) => Str::lower($c->name) === Str::lower($name))
            ?? $user->categories()->createOrFirst(['name' => $name]);
    }
}
