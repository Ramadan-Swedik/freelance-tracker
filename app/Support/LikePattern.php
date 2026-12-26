<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LikePattern
{
    public const ESCAPE_CHAR = '!';

    /**
     * Escape LIKE wildcards and wrap the search term for a literal contains match.
     */
    public static function contains(string $term): string
    {
        $escaped = str_replace(
            [self::ESCAPE_CHAR, '%', '_'],
            [self::ESCAPE_CHAR.self::ESCAPE_CHAR, self::ESCAPE_CHAR.'%', self::ESCAPE_CHAR.'_'],
            $term
        );

        return '%'.$escaped.'%';
    }

    /**
     * Add a portable LIKE ... ESCAPE '!' contains clause to an Eloquent query.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  literal-string  $column
     * @return Builder<TModel>
     */
    public static function whereContains(Builder $query, string $column, string $term, string $boolean = 'and'): Builder
    {
        return $query->whereRaw(
            "{$column} like ? escape '!'",
            [self::contains($term)],
            $boolean
        );
    }

    /**
     * Add an OR portable LIKE ... ESCAPE '!' contains clause to an Eloquent query.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  literal-string  $column
     * @return Builder<TModel>
     */
    public static function orWhereContains(Builder $query, string $column, string $term): Builder
    {
        return self::whereContains($query, $column, $term, 'or');
    }
}
