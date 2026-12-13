<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Advent;

/** The discussions column the advent doors are ranked by: replies, or views with fof/discussion-views. */
class Ranking
{
    public function __construct(public readonly string $column = 'comment_count')
    {
    }
}
