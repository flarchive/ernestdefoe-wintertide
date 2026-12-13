<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Advent;

use DateTimeImmutable;
use DateTimeZone;
use ErnestDefoe\Wintertide\Config;
use Flarum\Discussion\Discussion;
use Flarum\User\Guest;

/**
 * Fills each door the first time it may open. Two of every three doors get one of the most-read
 * discussions of the month before (replies, or views with fof/discussion-views), never one an
 * earlier door had; the rest get a tip. Only discussions a guest can read are ever picked, and the
 * door resource checks that again when it shows one.
 */
class Picker
{
    public function __construct(private readonly Config $config, private readonly Ranking $ranking)
    {
    }

    public static function holdsTip(int $day): bool
    {
        return $day % 3 === 2;
    }

    /** Doors 1 to $open of $year, creating the ones missing. */
    public function fill(int $year, int $open): void
    {
        if ($open < 1) {
            return;
        }

        $doors = Door::query()->where('year', $year)->get(['day', 'discussion_id']);
        $missing = array_values(array_diff(range(1, $open), $doors->map(fn (Door $door): int => $door->day)->all()));
        if ($missing === []) {
            return;
        }

        $taken = $doors->map(fn (Door $door): ?int => $door->discussion_id)->filter(fn (?int $id): bool => $id !== null)->all();
        $candidates = $this->candidates($year, $missing[0], $open, array_values($taken));
        $tips = max(1, count($this->config->tips()));
        $rows = [];

        foreach ($missing as $day) {
            $thread = self::holdsTip($day) ? null : array_shift($candidates);
            $rows[] = ['year' => $year, 'day' => $day, 'discussion_id' => $thread, 'tip' => ($day - 1) % $tips];
        }

        // Two first visits at once may both get here; the unique (year, day) keeps the first.
        Door::query()->insertOrIgnore($rows);
    }

    /**
     * @param list<int> $taken
     *
     * @return list<int>
     */
    private function candidates(int $year, int $firstDay, int $lastDay, array $taken): array
    {
        $tz = $this->config->today()->getTimezone();
        $utc = new DateTimeZone('UTC');
        $from = (new DateTimeImmutable(sprintf('%d-12-%02d -30 days', $year, $firstDay), $tz))->setTimezone($utc);
        $to = (new DateTimeImmutable(sprintf('%d-12-%02d 23:59:59', $year, $lastDay), $tz))->setTimezone($utc);

        $ids = Discussion::query()
            ->whereVisibleTo(new Guest())
            ->whereBetween('discussions.created_at', [$from, $to])
            ->whereNotIn('discussions.id', $taken)
            ->orderByDesc('discussions.'.$this->ranking->column)
            ->orderByDesc('discussions.last_posted_at')
            ->limit(24)
            ->get(['discussions.id'])
            ->map(fn (Discussion $discussion): int => $discussion->id)
            ->all();

        return array_values($ids);
    }
}
