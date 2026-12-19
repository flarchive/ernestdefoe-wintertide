<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Api;

use ErnestDefoe\Wintertide\Advent\Door;
use ErnestDefoe\Wintertide\Advent\DoorOpen;
use ErnestDefoe\Wintertide\Advent\Picker;
use ErnestDefoe\Wintertide\Config;
use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\AbstractDatabaseResource;
use Flarum\Api\Schema;
use Flarum\Api\Sort\SortColumn;
use Flarum\Discussion\Discussion;
use Flarum\User\Guest;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tobyz\JsonApiServer\Context as BaseContext;
use WeakMap;

/**
 * The `wintertide-doors` type: GET /api/wintertide-doors lists this December's doors that may be
 * open today, filling any that are new.
 *
 * A door shows its discussion only while a guest can still read it; otherwise it shows a tip. The
 * titles and the actor's opened doors are read once per request for the whole calendar.
 *
 * @extends AbstractDatabaseResource<Door>
 */
class DoorResource extends AbstractDatabaseResource
{
    /** The built-in tips, for a forum that has written none of its own. */
    private const TIPS = [
        'ernestdefoe-wintertide.theme.tips.1',
        'ernestdefoe-wintertide.theme.tips.2',
        'ernestdefoe-wintertide.theme.tips.3',
        'ernestdefoe-wintertide.theme.tips.4',
        'ernestdefoe-wintertide.theme.tips.5',
        'ernestdefoe-wintertide.theme.tips.6',
        'ernestdefoe-wintertide.theme.tips.7',
        'ernestdefoe-wintertide.theme.tips.8',
    ];

    /** @var WeakMap<object, array<int, Discussion>> Readable discussions behind this year's doors, per request. */
    private WeakMap $discussions;

    /** @var WeakMap<object, list<int>> The actor's opened doors, per request. */
    private WeakMap $opened;

    public function __construct(
        private readonly Config $config,
        private readonly Picker $picker,
        private readonly TranslatorInterface $translator
    ) {
        $this->discussions = new WeakMap();
        $this->opened = new WeakMap();
    }

    public function type(): string
    {
        return 'wintertide-doors';
    }

    public function model(): string
    {
        return Door::class;
    }

    /** @param Builder<Door> $query */
    public function scope(Builder $query, BaseContext $context): void
    {
        $query->where('year', $this->config->adventYear())->where('day', '<=', $this->config->openDoors());
    }

    public function endpoints(): array
    {
        return [
            Endpoint\Index::make()
                ->before(fn () => $this->picker->fill($this->config->adventYear(), $this->config->openDoors()))
                ->defaultSort('day'),
        ];
    }

    public function fields(): array
    {
        return [
            Schema\Integer::make('day'),
            Schema\Str::make('kind')
                ->get(fn (Door $door, Context $context): string => $this->discussion($door, $context) === null ? 'tip' : 'thread'),
            Schema\Integer::make('discussionId')
                ->nullable()
                ->get(fn (Door $door, Context $context): ?int => $this->discussion($door, $context)?->id),
            Schema\Str::make('title')
                ->get(fn (Door $door, Context $context): string => $this->discussion($door, $context)->title ?? $this->tip($door)),
            Schema\Str::make('slug')
                ->nullable()
                ->get(fn (Door $door, Context $context): ?string => $this->discussion($door, $context)?->slug),
            Schema\Boolean::make('opened')
                ->get(fn (Door $door, Context $context): bool => in_array($door->id, $this->openedBy($context), true)),
        ];
    }

    /** @return list<SortColumn> */
    public function sorts(): array
    {
        return [SortColumn::make('day')];
    }

    private function discussion(Door $door, Context $context): ?Discussion
    {
        if ($door->discussion_id === null) {
            return null;
        }

        if (! isset($this->discussions[$context->request])) {
            $readable = [];
            $query = Discussion::query()
                ->whereVisibleTo(new Guest())
                ->whereIn('discussions.id', Door::query()->where('year', $door->year)->whereNotNull('discussion_id')->select('discussion_id'));
            foreach ($query->get(['discussions.id', 'discussions.title', 'discussions.slug']) as $discussion) {
                $readable[$discussion->id] = $discussion;
            }
            $this->discussions[$context->request] = $readable;
        }

        return $this->discussions[$context->request][$door->discussion_id] ?? null;
    }

    private function tip(Door $door): string
    {
        $tips = $this->config->tips();
        if ($tips !== []) {
            return $tips[$door->tip % count($tips)] ?? '';
        }

        $tip = $this->translator->trans(self::TIPS[$door->day % count(self::TIPS)]);

        return is_string($tip) ? $tip : '';
    }

    /** @return list<int> */
    private function openedBy(Context $context): array
    {
        $actor = $context->getActor();
        if ($actor->isGuest()) {
            return [];
        }

        return $this->opened[$context->request] ??= array_values(DoorOpen::query()
            ->where('user_id', $actor->id)
            ->whereIn('door_id', Door::query()->where('year', $this->config->adventYear())->select('id'))
            ->get(['door_id'])
            ->map(fn (DoorOpen $open): int => $open->door_id)
            ->all());
    }
}
