<?php declare(strict_types=1);

namespace Rat\Translatable\Tests\Fixtures\Collections;

use Illuminate\Database\Eloquent\SoftDeletes;

class SoftPost extends Post
{
    use SoftDeletes;
}
