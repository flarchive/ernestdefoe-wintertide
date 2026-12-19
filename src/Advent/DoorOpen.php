<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Advent;

use Carbon\Carbon;
use Flarum\Database\AbstractModel;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $door_id
 * @property int $user_id
 * @property Carbon $created_at
 * @property Door $door
 */
class DoorOpen extends AbstractModel
{
    protected $table = 'wintertide_door_opens';

    public $timestamps = false;

    /** The day a member asked to open, before it becomes a door_id. */
    public int $day = 0;

    protected $fillable = ['door_id', 'user_id', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];

    /** @return BelongsTo<Door, $this> */
    public function door(): BelongsTo
    {
        return $this->belongsTo(Door::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
