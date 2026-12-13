<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Tests\integration\api;

use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;

class SettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('ernestdefoe-wintertide');
    }

    private function save(array $settings): int
    {
        return $this->send($this->request('POST', '/api/settings', ['authenticatedAs' => 1, 'json' => $settings]))->getStatusCode();
    }

    #[Test]
    public function dates_a_look_and_a_time_zone_the_theme_cannot_use_are_refused(): void
    {
        $this->assertSame(422, $this->save(['ernestdefoe-wintertide.starts' => '24-12']));
        $this->assertSame(422, $this->save(['ernestdefoe-wintertide.ends' => 'January']));
        $this->assertSame(422, $this->save(['ernestdefoe-wintertide.look' => 'tinsel']));
        $this->assertSame(422, $this->save(['ernestdefoe-wintertide.timezone' => 'Mars/Olympus']));
    }

    #[Test]
    public function good_values_are_saved(): void
    {
        $this->assertSame(204, $this->save([
            'ernestdefoe-wintertide.starts' => '12-01',
            'ernestdefoe-wintertide.ends' => '12-26',
            'ernestdefoe-wintertide.look' => 'globe',
            'ernestdefoe-wintertide.timezone' => '',
        ]));
        $this->assertSame('globe', $this->database()->table('settings')->where('key', 'ernestdefoe-wintertide.look')->value('value'));
    }
}
