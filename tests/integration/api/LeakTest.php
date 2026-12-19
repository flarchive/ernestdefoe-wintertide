<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Tests\integration\api;

use ErnestDefoe\Wintertide\Tests\integration\SeedsForum;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Nothing a guest may not read reaches the welcome, the doors or the page around them, whoever is
 * looking: the doors are shared, so even an admin's calendar holds only what a guest could read.
 */
class LeakTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsForum;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-tags', 'ernestdefoe-wintertide');
        $this->seedForum();
    }

    private function assertNoSecrets(string $body, string $where): void
    {
        foreach ($this->secrets() as $secret) {
            $this->assertStringNotContainsString($secret, $body, "$where shows \"$secret\".");
        }
    }

    #[Test]
    public function the_guest_page_and_its_welcome_hold_no_secret(): void
    {
        $body = (string) $this->send($this->request('GET', '/'))->getBody();

        $this->assertStringContainsString('"wintertide"', $body);
        $this->assertNoSecrets($body, 'The guest front page (head, welcome payload, noscript list)');
    }

    #[Test]
    public function no_door_holds_a_secret_for_anyone(): void
    {
        foreach ([null, 2, 1] as $actor) {
            $body = (string) $this->send($this->request('GET', '/api/wintertide-doors', ['authenticatedAs' => $actor]))->getBody();
            $this->assertNoSecrets($body, 'The doors as '.($actor ?? 'guest'));
            $this->assertStringNotContainsString('"discussionId":90', $body);
        }
    }

    #[Test]
    public function a_door_opened_by_a_member_holds_no_secret(): void
    {
        $response = $this->send($this->request('POST', '/api/wintertide-door-opens', [
            'authenticatedAs' => 1,
            'json' => ['data' => ['type' => 'wintertide-door-opens', 'attributes' => ['day' => 1]]],
        ]));

        $this->assertNoSecrets((string) $response->getBody(), 'Opening a door');
    }
}
