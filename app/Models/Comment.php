<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CommentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['content', 'article_id', 'user_id'])]
class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use HasFactory;

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function article()
    {
        return $this->belongsTo(Article::class, 'article_id', 'id');
    }

    public function userAdmin()
    {
        return $this->belongsTo(User::class, 'user_id', 'id')
            ->where('is_admin', 1);
    }

    public function userNotAdmin()
    {
        return $this->belongsTo(User::class, 'user_id', 'id')
            ->where('is_admin', 0);
    }
}
