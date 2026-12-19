<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Tests\integration;

use Carbon\Carbon;
use Flarum\Discussion\Discussion;
use Flarum\Tags\Tag;
use Flarum\User\User;

/**
 * A forum on 12 December 2026: public discussions in an open tag, and three a guest must never see
 * in the theme, each the most replied so a leak would pick it first: one in a restricted tag, one
 * hidden and one private.
 */
trait SeedsForum
{
    protected function seedForum(int $public = 6): void
    {
        Carbon::setTestNow('2026-12-12 12:00:00');

        $discussions = [];
        for ($i = 1; $i <= $public; $i++) {
            $discussions[] = $this->publicDiscussion($i);
        }

        $secret = ['user_id' => 1, 'comment_count' => 900, 'created_at' => Carbon::parse('2026-12-10')];

        $this->prepareDatabase([
            User::class => [$this->normalUser()],
            Tag::class => [
                ['id' => 1, 'name' => 'Harbour', 'slug' => 'harbour'],
                ['id' => 2, 'name' => 'Staff room', 'slug' => 'staff', 'is_restricted' => true],
            ],
            Discussion::class => [
                ...$discussions,
                ['id' => 900, 'title' => 'Secret plans in the staff room', 'slug' => 'secret-plans'] + $secret,
                ['id' => 901, 'title' => 'Hidden spam thread', 'slug' => 'hidden-spam', 'hidden_at' => Carbon::parse('2026-12-11'), 'hidden_user_id' => 1] + $secret,
                ['id' => 902, 'title' => 'Private conversation thread', 'slug' => 'private-convo', 'is_private' => 1] + $secret,
            ],
            'discussion_tag' => [
                ...array_map(fn (array $d): array => ['discussion_id' => $d['id'], 'tag_id' => 1, 'created_at' => Carbon::now()], $discussions),
                ['discussion_id' => 900, 'tag_id' => 2, 'created_at' => Carbon::now()],
                ['discussion_id' => 901, 'tag_id' => 1, 'created_at' => Carbon::now()],
                ['discussion_id' => 902, 'tag_id' => 1, 'created_at' => Carbon::now()],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    protected function publicDiscussion(int $i): array
    {
        return [
            'id' => $i,
            'title' => "Harbour thread $i",
            'slug' => "harbour-thread-$i",
            'user_id' => 1,
            'comment_count' => $i,
            'last_post_number' => $i,
            'created_at' => Carbon::parse('2026-12-01')->addHours($i),
            'last_posted_at' => Carbon::parse('2026-12-01')->addHours($i),
        ];
    }

    /** Every secret's title, to look for in a response. */
    protected function secrets(): array
    {
        return ['Secret plans', 'Hidden spam', 'Private conversation'];
    }
}
