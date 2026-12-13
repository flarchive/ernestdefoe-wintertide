<?php

declare(strict_types=1);

/*
 * Wintertide for Flarum 2: a Christmas theme with three looks (Night Post, Snowglobe, Papercut).
 *
 * Nothing of it is in forum.js or forum.css. During the season the page links one look's
 * stylesheet and the theme's script (Content\InjectWintertide, Assets\Publisher); outside it the
 * forum is exactly as it would be without the extension. Festoon brings the snow, garland and hats.
 *
 * String literals only below, never one of our class constants read at load time: it would
 * autoload during boot and fatal every request while a deploy swaps composer's autoload map.
 */

use ErnestDefoe\Wintertide\Api\DoorOpenResource;
use ErnestDefoe\Wintertide\Api\DoorResource;
use ErnestDefoe\Wintertide\Assets\Publisher;
use ErnestDefoe\Wintertide\Content\InjectWintertide;
use ErnestDefoe\Wintertide\Listener\ValidateSettings;
use Flarum\Extend;
use Flarum\Settings\Event\Saving;

return [
    (new Extend\Frontend('forum'))
        ->content(InjectWintertide::class),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js'),

    new Extend\Locales(__DIR__.'/locale'),

    new Extend\ApiResource(DoorResource::class),
    new Extend\ApiResource(DoorOpenResource::class),

    (new Extend\Settings())
        ->default('ernestdefoe-wintertide.starts', '11-24')
        ->default('ernestdefoe-wintertide.ends', '01-06')
        ->default('ernestdefoe-wintertide.look', 'post')
        ->default('ernestdefoe-wintertide.show_hero', true)
        ->default('ernestdefoe-wintertide.show_band', true)
        ->default('ernestdefoe-wintertide.show_advent', true)
        ->default('ernestdefoe-wintertide.show_wall', true)
        ->default('ernestdefoe-wintertide.show_switcher', true),

    // The member's chosen look; null follows the forum's default.
    (new Extend\User())
        ->registerPreference('wintertideLook', fn (mixed $value): ?string => in_array($value, ['post', 'globe', 'paper'], true) ? $value : null),

    (new Extend\Event())
        ->subscribe(Publisher::class)
        ->listen(Saving::class, ValidateSettings::class),

    // With fof/discussion-views the advent doors go to the most-viewed discussions, not the most-replied.
    (new Extend\Conditional())
        ->whenExtensionEnabled('fof-discussion-views', fn (): array => [
            (new Extend\ServiceProvider())->register(ErnestDefoe\Wintertide\Advent\ViewsRanking::class),
        ]),
];
