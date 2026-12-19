<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Api;

use Carbon\Carbon;
use ErnestDefoe\Wintertide\Advent\Door;
use ErnestDefoe\Wintertide\Advent\DoorOpen;
use ErnestDefoe\Wintertide\Advent\Picker;
use ErnestDefoe\Wintertide\Config;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\AbstractDatabaseResource;
use Flarum\Api\Schema;
use Flarum\Foundation\ValidationException;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tobyz\JsonApiServer\Context as BaseContext;

/**
 * The `wintertide-door-opens` type: POST /api/wintertide-door-opens {attributes.day} marks a door
 * open for the member, once. Guests keep theirs in the browser.
 *
 * @extends AbstractDatabaseResource<DoorOpen>
 */
class DoorOpenResource extends AbstractDatabaseResource
{
    public function __construct(
        private readonly Config $config,
        private readonly Picker $picker,
        private readonly TranslatorInterface $translator
    ) {
    }

    public function type(): string
    {
        return 'wintertide-door-opens';
    }

    public function model(): string
    {
        return DoorOpen::class;
    }

    /** @param Builder<DoorOpen> $query */
    public function scope(Builder $query, BaseContext $context): void
    {
        $query->where('user_id', $context->getActor()->id);
    }

    public function endpoints(): array
    {
        return [
            Endpoint\Create::make()
                ->authenticated(),
        ];
    }

    public function fields(): array
    {
        return [
            Schema\Integer::make('day')
                ->requiredOnCreate()
                ->writableOnCreate()
                ->min(1)
                ->max(24)
                ->get(fn (DoorOpen $open): int => $open->door->day)
                // Kept off the row: a door is stored by its id, not its day.
                ->set(function (DoorOpen $open, int $day): void {
                    $open->day = $day;
                }),
        ];
    }

    /**
     * Opening a door the member already opened, from a second tab say, keeps the first.
     *
     * @param DoorOpen $model
     */
    public function creating(object $model, BaseContext $context): ?object
    {
        $year = $this->config->adventYear();
        $open = $this->config->openDoors();

        if ($model->day > $open) {
            throw new ValidationException(['day' => $this->translator->trans('ernestdefoe-wintertide.api.not_open_yet')]);
        }

        $this->picker->fill($year, $open);
        $door = Door::query()->where('year', $year)->where('day', $model->day)->firstOrFail();

        // createOrFirst leans on the unique (user_id, door_id): two tabs opening a door at once both
        // get the one row, and core's save that follows finds nothing to change.
        return DoorOpen::query()
            ->createOrFirst(['user_id' => $context->getActor()->id, 'door_id' => $door->id], ['created_at' => Carbon::now()])
            ->setRelation('door', $door);
    }
}
