<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Tests\integration\api;

use Carbon\Carbon;
use ErnestDefoe\FlarumDevKit\AssertsQueryCount;
use ErnestDefoe\Wintertide\Tests\integration\SeedsForum;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Illuminate\Contracts\Cache\Repository;
use PHPUnit\Framework\Attributes\Test;

/** The doors, the welcome and the member band cost the same for 1 discussion or 20. */
class QueryCountTest extends TestCase
{
    use AssertsQueryCount;
    use RetrievesAuthorizedUsers;
    use SeedsForum;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-tags', 'ernestdefoe-wintertide');
        $this->seedForum(0);
    }

    private function seed(int $count, int $existing): void
    {
        for ($i = $existing + 1; $i <= $count; $i++) {
            $this->database()->table('discussions')->insert($this->publicDiscussion($i));
            $this->database()->table('discussion_tag')->insert(['discussion_id' => $i, 'tag_id' => 1]);
        }
    }

    #[Test]
    public function the_doors(): void
    {
        $this->assertQueryCountStable(
            seed: $this->seed(...),
            makeRequest: function (?int $actor) {
                mt_srand(42);
                // Picked afresh each time, so every count includes the picking.
                $this->database()->table('wintertide_doors')->delete();

                return $this->request('GET', '/api/wintertide-doors', ['authenticatedAs' => $actor]);
            },
            actors: [null, 2, 1],
        );
    }

    #[Test]
    public function the_front_page_with_the_welcome_and_the_band(): void
    {
        $this->assertQueryCountStable(
            seed: $this->seed(...),
            makeRequest: function (?int $actor) {
                // Read afresh each time, not from the five- and two-minute caches.
                $cache = $this->app()->getContainer()->make(Repository::class);
                $cache->forget('ernestdefoe-wintertide.welcome');
                $cache->forget('ernestdefoe-wintertide.unread.'.($actor ?? 0));
                // Core's CollectGarbage cleans up on a 2% draw of mt_rand; seed it so the draw misses.
                mt_srand(42);
                // Core writes last_seen_at at most once a minute: keep it fresh so that write never lands in one count.
                $this->database()->table('users')->update(['last_seen_at' => Carbon::now()]);

                return $this->request('GET', '/', ['authenticatedAs' => $actor]);
            },
            actors: [null, 2, 1],
        );
    }
}
