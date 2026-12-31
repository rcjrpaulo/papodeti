<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CommentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['content', 'article_id', 'user_id'])]
class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use HasFactory;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /** @return BelongsTo<Article, $this> */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_id', 'id');
    }

    /** @return BelongsTo<User, $this> */
    public function userAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id')
            ->where('is_admin', 1);
    }

    /** @return BelongsTo<User, $this> */
    public function userNotAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id')
            ->where('is_admin', 0);
    }
}
