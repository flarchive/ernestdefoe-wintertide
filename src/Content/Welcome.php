<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Content;

use Carbon\Carbon;
use Flarum\Discussion\Discussion;
use Flarum\User\Guest;
use Flarum\User\User;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;

/**
 * What the welcome and the member band show. The guest welcome is the same for everyone, so it is
 * read every five minutes, not per page; it only ever holds what a guest may read, whoever is
 * looking. A member's unread count is theirs alone and kept for two minutes.
 */
class Welcome
{
    private const UNREAD_CAP = 100;

    public function __construct(private readonly Cache $cache)
    {
    }

    /**
     * @return array{latest: list<array{id: int, title: string, slug: string, author: string, createdAt: string}>, discussions: int, posts: int, members: int, online: int}
     */
    public function forGuests(): array
    {
        /** @var array{latest: list<array{id: int, title: string, slug: string, author: string, createdAt: string}>, discussions: int, posts: int, members: int, online: int} */
        return $this->cache->remember('ernestdefoe-wintertide.welcome', 300, function (): array {
            $visible = fn () => Discussion::query()->whereVisibleTo(new Guest());

            $latest = $visible()
                ->with('user')
                ->orderByDesc('discussions.created_at')
                ->limit(3)
                ->get(['discussions.id', 'discussions.title', 'discussions.slug', 'discussions.user_id', 'discussions.created_at'])
                ->map(fn (Discussion $d): array => [
                    'id' => (int) $d->id,
                    'title' => (string) $d->title,
                    'slug' => (string) $d->slug,
                    'author' => $d->user->display_name ?? '',
                    'createdAt' => $d->created_at?->toIso8601String() ?? '',
                ])
                ->values()
                ->all();

            return [
                'latest' => $latest,
                'discussions' => $visible()->count(),
                'posts' => (int) $visible()->sum('discussions.comment_count'),
                'members' => User::query()->where('is_email_confirmed', true)->count(),
                // Members who hide their online status aren't counted, as core's own list leaves them out.
                'online' => User::query()
                    ->where('last_seen_at', '>', Carbon::now()->subMinutes(5))
                    ->limit(1000)
                    ->get(['id', 'preferences'])
                    ->filter(fn (User $user): bool => $user->getPreference('discloseOnline') !== false)
                    ->count(),
            ];
        });
    }

    /** Discussions with posts the member hasn't read, up to 100. */
    public function unread(User $member): int
    {
        return (int) $this->cache->remember("ernestdefoe-wintertide.unread.$member->id", 120, function () use ($member): int {
            $query = Discussion::query()
                ->whereVisibleTo($member)
                ->leftJoin('discussion_user as wintertide_state', function (JoinClause $join) use ($member): void {
                    $join->on('wintertide_state.discussion_id', '=', 'discussions.id')
                        ->where('wintertide_state.user_id', '=', $member->id);
                })
                ->where(function (Builder $q): void {
                    $q->whereNull('wintertide_state.last_read_post_number')
                        ->orWhereColumn('discussions.last_post_number', '>', 'wintertide_state.last_read_post_number');
                })
                ->whereNotNull('discussions.last_posted_at')
                ->select('discussions.id')
                ->limit(self::UNREAD_CAP);

            if ($member->marked_all_as_read_at !== null) {
                $query->where('discussions.last_posted_at', '>', $member->marked_all_as_read_at);
            }

            $base = $query->toBase();

            return $base->newQuery()->fromSub($base, 'wintertide_unread')->count();
        });
    }
}
