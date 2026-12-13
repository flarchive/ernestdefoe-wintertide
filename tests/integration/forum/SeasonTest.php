<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Tests\integration\forum;

use Carbon\Carbon;
use ErnestDefoe\FlarumDevKit\AssertsQueryCount;
use ErnestDefoe\Wintertide\Tests\integration\SeedsForum;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;

/**
 * Outside its season the forum is what it would be without the extension: not a byte of the theme
 * in the page (a member's JSON names the empty look preference, nothing more) and not one query.
 */
class SeasonTest extends TestCase
{
    use AssertsQueryCount;
    use RetrievesAuthorizedUsers;
    use SeedsForum;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-tags');
        $this->seedForum();
    }

    /** @return array{guest: int, member: int} */
    private function home(): array
    {
        $counts = [];
        foreach (['guest' => null, 'member' => 2] as $who => $actor) {
            // Warm the caches first, so both runs count the same work, then take the least of three:
            // core's own occasional writes (session clean-up, last seen) must not land in one count.
            $this->sendCountingQueries($this->request('GET', '/', ['authenticatedAs' => $actor]));
            $least = PHP_INT_MAX;
            for ($run = 0; $run < 3; $run++) {
                // Core's CollectGarbage cleans up on a 2% draw of mt_rand; seed it so the draw misses.
                mt_srand(42);
                [$response, $queries] = $this->sendCountingQueries($this->request('GET', '/', ['authenticatedAs' => $actor]));
                $this->assertSame(200, $response->getStatusCode());
                $least = min($least, count($queries));
            }
            $counts[$who] = $least;
            $counts["{$who}Body"] = (string) $response->getBody();
        }

        return $counts;
    }

    /** @return array<string, int|string> */
    #[Test]
    public function without_the_extension(): array
    {
        Carbon::setTestNow('2026-07-01 12:00:00');

        return $this->home();
    }

    /** @param array<string, int|string> $baseline */
    #[Test]
    #[Depends('without_the_extension')]
    public function out_of_season_adds_nothing(array $baseline): void
    {
        $this->extension('ernestdefoe-wintertide');
        Carbon::setTestNow('2026-07-01 12:00:00');

        $home = $this->home();

        $this->assertSame($baseline['guest'], $home['guest'], 'guest queries');
        $this->assertSame($baseline['member'], $home['member'], 'member queries');
        $this->assertStringNotContainsStringIgnoringCase('wintertide', (string) $home['guestBody']);
        $this->assertSame(
            substr_count((string) $home['memberBody'], 'wintertideLook'),
            substr_count(strtolower((string) $home['memberBody']), 'wintertide'),
            'A member page names nothing of the theme but the look preference.'
        );
    }

    #[Test]
    public function in_season_the_page_links_one_look_and_the_script(): void
    {
        $this->extension('ernestdefoe-wintertide');

        $body = (string) $this->send($this->request('GET', '/'))->getBody();

        $this->assertStringContainsString('data-wintertide="post"', $body);
        $this->assertMatchesRegularExpression('~<link rel="stylesheet" id="wintertide-look" href="[^"]*/extensions/ernestdefoe-wintertide/post-[0-9a-f]{10}\.css">~', $body);
        $this->assertMatchesRegularExpression('~<script src="[^"]*/extensions/ernestdefoe-wintertide/js-[0-9a-f]{10}\.js"></script>~', $body);
        $this->assertSame(1, preg_match_all('~<link[^>]+/extensions/ernestdefoe-wintertide/~', $body), 'Only the active look is linked.');
        $this->assertStringNotContainsString('<script>try', $body, 'No inline script.');
    }

    #[Test]
    public function a_member_sees_the_look_they_chose(): void
    {
        $this->extension('ernestdefoe-wintertide');
        $this->app();
        $this->database()->table('users')->where('id', 2)->update(['preferences' => json_encode(['wintertideLook' => 'globe'])]);

        $body = (string) $this->send($this->request('GET', '/', ['authenticatedAs' => 2]))->getBody();

        $this->assertStringContainsString('data-wintertide="globe"', $body);
    }

    #[Test]
    public function a_guest_sees_the_look_they_chose_and_only_that_one_is_linked(): void
    {
        $this->extension('ernestdefoe-wintertide');

        $body = (string) $this->send($this->request('GET', '/')->withCookieParams(['wintertide_look' => 'paper']))->getBody();
        $nonsense = (string) $this->send($this->request('GET', '/')->withCookieParams(['wintertide_look' => '"><script>']))->getBody();

        $this->assertStringContainsString('data-wintertide="paper"', $body);
        $this->assertMatchesRegularExpression('~<link rel="stylesheet" id="wintertide-look" href="[^"]*/paper-[0-9a-f]{10}\.css">~', $body);
        $this->assertStringContainsString('data-wintertide="post"', $nonsense);
    }

    #[Test]
    public function only_an_admin_may_preview_a_look(): void
    {
        $this->extension('ernestdefoe-wintertide');

        $admin = (string) $this->send($this->request('GET', '/', ['authenticatedAs' => 1])->withQueryParams(['wintertide' => 'paper']))->getBody();
        $member = (string) $this->send($this->request('GET', '/', ['authenticatedAs' => 2])->withQueryParams(['wintertide' => 'paper']))->getBody();

        $this->assertStringContainsString('data-wintertide="paper"', $admin);
        $this->assertStringContainsString('data-wintertide="post"', $member);
    }
}
