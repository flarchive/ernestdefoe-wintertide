<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Tests\unit;

use DateTimeImmutable;
use ErnestDefoe\Wintertide\Config;
use Flarum\Settings\OverrideSettingsRepository;
use Flarum\Settings\UninstalledSettingsRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    private function config(array $settings = []): Config
    {
        // The defaults extend.php registers, then the test's own values.
        $defaults = ['ernestdefoe-wintertide.starts' => '11-24', 'ernestdefoe-wintertide.ends' => '01-06', 'ernestdefoe-wintertide.look' => 'post'];

        return new Config(new OverrideSettingsRepository(new UninstalledSettingsRepository(), $settings + $defaults));
    }

    /** @return iterable<string, array{string, string, string, bool}> */
    public static function windows(): iterable
    {
        yield 'over New Year, December' => ['11-24', '01-06', '2026-12-12', true];
        yield 'over New Year, January' => ['11-24', '01-06', '2027-01-06', true];
        yield 'over New Year, the day after' => ['11-24', '01-06', '2027-01-07', false];
        yield 'over New Year, the day before' => ['11-24', '01-06', '2026-11-23', false];
        yield 'within a year' => ['12-01', '12-26', '2026-12-26', true];
        yield 'within a year, after' => ['12-01', '12-26', '2026-12-27', false];
    }

    #[Test]
    #[DataProvider('windows')]
    public function the_season_is_its_window(string $starts, string $ends, string $day, bool $in): void
    {
        $config = $this->config(['ernestdefoe-wintertide.starts' => $starts, 'ernestdefoe-wintertide.ends' => $ends]);

        $this->assertSame($in, $config->inSeason(new DateTimeImmutable($day)));
    }

    #[Test]
    public function a_date_that_slipped_past_validation_turns_the_season_off(): void
    {
        $config = $this->config(['ernestdefoe-wintertide.starts' => '13-40', 'ernestdefoe-wintertide.ends' => 'soon']);

        $this->assertFalse($config->inSeason(new DateTimeImmutable('2026-12-12')));
    }

    #[Test]
    public function doors_open_through_december_and_stay_open_after(): void
    {
        $config = $this->config();

        $this->assertSame(0, $config->openDoors(new DateTimeImmutable('2026-11-30')));
        $this->assertSame(1, $config->openDoors(new DateTimeImmutable('2026-12-01')));
        $this->assertSame(12, $config->openDoors(new DateTimeImmutable('2026-12-12')));
        $this->assertSame(24, $config->openDoors(new DateTimeImmutable('2026-12-31')));
        $this->assertSame(24, $config->openDoors(new DateTimeImmutable('2027-01-05')));
    }

    #[Test]
    public function january_belongs_to_last_december(): void
    {
        $config = $this->config();

        $this->assertSame(2026, $config->adventYear(new DateTimeImmutable('2026-11-30')));
        $this->assertSame(2026, $config->adventYear(new DateTimeImmutable('2026-12-24')));
        $this->assertSame(2026, $config->adventYear(new DateTimeImmutable('2027-01-03')));
    }

    #[Test]
    public function only_the_three_looks_are_known(): void
    {
        $this->assertNull($this->config()->look('tinsel'));
        $this->assertSame('paper', $this->config(['ernestdefoe-wintertide.look' => 'paper'])->defaultLook());
    }

    #[Test]
    public function tips_are_one_a_line(): void
    {
        $config = $this->config(['ernestdefoe-wintertide.tips' => "First\r\n\n  Second  \n"]);

        $this->assertSame(['First', 'Second'], $config->tips());
    }
}
