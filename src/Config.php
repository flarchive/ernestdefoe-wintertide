<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide;

use Carbon\Carbon;
use Composer\InstalledVersions;
use DateTimeImmutable;
use DateTimeZone;
use Flarum\Settings\SettingsRepositoryInterface;

/** The admin's settings, read and checked in one place. */
class Config
{
    public const LOOKS = ['post', 'globe', 'paper'];

    public const PARTS = ['hero', 'band', 'advent', 'wall', 'switcher'];

    public function __construct(private readonly SettingsRepositoryInterface $settings)
    {
    }

    /** Today in the forum's time zone: ours, else Festoon's, else the server's. */
    public function today(): DateTimeImmutable
    {
        return Carbon::now(new DateTimeZone($this->timezone()))->startOfDay()->toDateTimeImmutable();
    }

    public function timezone(): string
    {
        foreach (['ernestdefoe-wintertide.timezone', 'ernestdefoe-festoon.timezone'] as $key) {
            $tz = $this->string($key);
            if (in_array($tz, timezone_identifiers_list(), true)) {
                return $tz;
            }
        }

        return date_default_timezone_get();
    }

    public const MONTH_DAY = '/^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/';

    /** The season's first and last day as "MM-DD" (checked when saved); a window may run over New Year. */
    public function inSeason(?DateTimeImmutable $day = null): bool
    {
        $today = ($day ?? $this->today())->format('m-d');
        $start = $this->string('ernestdefoe-wintertide.starts');
        $end = $this->string('ernestdefoe-wintertide.ends');
        if (preg_match(self::MONTH_DAY, $start) !== 1 || preg_match(self::MONTH_DAY, $end) !== 1) {
            return false;
        }

        return $start <= $end
            ? $today >= $start && $today <= $end
            : $today >= $start || $today <= $end;
    }

    /** The December the advent calendar belongs to: this one, or last one in January. */
    public function adventYear(?DateTimeImmutable $day = null): int
    {
        $day ??= $this->today();

        return (int) $day->format('n') >= 11 ? (int) $day->format('Y') : (int) $day->format('Y') - 1;
    }

    /** How many doors may be open: none before December, the date through the 24th, then all. */
    public function openDoors(?DateTimeImmutable $day = null): int
    {
        $day ??= $this->today();

        return match ((int) $day->format('n')) {
            11 => 0,
            12 => min(24, (int) $day->format('j')),
            default => 24,
        };
    }

    public function defaultLook(): string
    {
        return $this->string('ernestdefoe-wintertide.look');
    }

    /** A known look's id, or null. */
    public function look(mixed $id): ?string
    {
        return is_string($id) && in_array($id, self::LOOKS, true) ? $id : null;
    }

    /** @return array<string, bool> */
    public function parts(): array
    {
        $parts = [];
        foreach (self::PARTS as $part) {
            $parts[$part] = (bool) $this->settings->get("ernestdefoe-wintertide.show_$part");
        }

        return $parts;
    }

    /**
     * The admin's tips, one a line; empty lines dropped.
     *
     * @return list<string>
     */
    public function tips(): array
    {
        $lines = preg_split('/\R/', $this->string('ernestdefoe-wintertide.tips'));
        if ($lines === false) {
            return [];
        }

        return array_values(array_filter(array_map('trim', $lines), fn (string $line): bool => $line !== ''));
    }

    public static function version(): string
    {
        return InstalledVersions::isInstalled('ernestdefoe/wintertide')
            ? (string) InstalledVersions::getReference('ernestdefoe/wintertide')
            : 'dev';
    }

    private function string(string $key): string
    {
        $value = $this->settings->get($key);

        return is_scalar($value) ? (string) $value : '';
    }
}
