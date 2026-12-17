<?php declare(strict_types=1);

namespace Rat\Translatable\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class SoftPost extends Post
{
    use SoftDeletes;
}
