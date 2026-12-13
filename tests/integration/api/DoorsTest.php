<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Tests\integration\api;

use Carbon\Carbon;
use ErnestDefoe\Wintertide\Tests\integration\SeedsForum;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;

class DoorsTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsForum;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-tags', 'ernestdefoe-wintertide');
        $this->seedForum(12);
    }

    /** @return list<array<string, mixed>> */
    private function doors(?int $actor = null): array
    {
        $response = $this->send($this->request('GET', '/api/wintertide-doors', ['authenticatedAs' => $actor]));
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        return array_map(fn (array $d): array => $d['attributes'], json_decode((string) $response->getBody(), true)['data']);
    }

    private function open(int $day, ?int $actor = 2): int
    {
        return $this->send($this->request('POST', '/api/wintertide-door-opens', [
            'authenticatedAs' => $actor,
            'json' => ['data' => ['type' => 'wintertide-door-opens', 'attributes' => ['day' => $day]]],
        ]))->getStatusCode();
    }

    #[Test]
    public function doors_open_up_to_today_with_a_tip_behind_every_third(): void
    {
        $doors = $this->doors();

        $this->assertSame(range(1, 12), array_column($doors, 'day'));
        foreach ($doors as $door) {
            $this->assertSame($door['day'] % 3 === 2 ? 'tip' : 'thread', $door['kind'], "door {$door['day']}");
            $this->assertNotSame('', $door['title']);
            $this->assertFalse($door['opened']);
        }

        $threads = array_filter(array_column($doors, 'discussionId'));
        $this->assertSame(count($threads), count(array_unique($threads)), 'No discussion is behind two doors.');
    }

    #[Test]
    public function the_most_replied_discussion_is_behind_the_first_thread_door(): void
    {
        $this->assertSame(12, $this->doors()[0]['discussionId']);
    }

    #[Test]
    public function before_december_no_door_is_listed(): void
    {
        Carbon::setTestNow('2026-11-28 12:00:00');

        $this->assertSame([], $this->doors());
    }

    #[Test]
    public function a_member_keeps_the_doors_they_opened(): void
    {
        $this->assertSame(201, $this->open(3));
        $this->assertContains($this->open(3), [200, 201], 'Opening a door again is harmless.');

        $opened = array_column(array_filter($this->doors(2), fn (array $d): bool => $d['opened']), 'day');
        $this->assertSame([3], array_values($opened));
        $this->assertSame([], array_filter($this->doors(1), fn (array $d): bool => $d['opened']), 'Not someone else\'s.');
    }

    #[Test]
    public function a_door_cannot_be_opened_early_or_by_a_guest(): void
    {
        $this->assertSame(422, $this->open(13));
        $this->assertGreaterThanOrEqual(400, $this->open(3, null));
        $this->assertSame(0, $this->database()->table('wintertide_door_opens')->count());
    }

    #[Test]
    public function a_door_whose_discussion_is_gone_shows_a_tip(): void
    {
        $first = $this->doors()[0];
        $this->database()->table('discussions')->where('id', $first['discussionId'])->update(['hidden_at' => Carbon::now()]);

        $again = $this->doors()[0];
        $this->assertSame('tip', $again['kind']);
        $this->assertNull($again['discussionId']);
    }
}
