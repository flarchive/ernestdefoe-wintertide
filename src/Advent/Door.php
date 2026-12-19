<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Advent;

use Flarum\Database\AbstractModel;
use Flarum\Discussion\Discussion;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $year
 * @property int $day
 * @property int|null $discussion_id
 * @property int $tip
 * @property Discussion|null $discussion
 */
class Door extends AbstractModel
{
    protected $table = 'wintertide_doors';

    public $timestamps = false;

    /** @return BelongsTo<Discussion, $this> */
    public function discussion(): BelongsTo
    {
        return $this->belongsTo(Discussion::class);
    }
}
