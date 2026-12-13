<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Advent;

use Flarum\Foundation\AbstractServiceProvider;

/** Registered only while fof/discussion-views is enabled: rank the doors' discussions by its view count. */
class ViewsRanking extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->instance(Ranking::class, new Ranking('view_count'));
    }
}
