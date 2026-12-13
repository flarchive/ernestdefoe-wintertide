<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Listener;

use ErnestDefoe\Wintertide\Config;
use Flarum\Foundation\ValidationException;
use Flarum\Settings\Event\Saving;
use Symfony\Contracts\Translation\TranslatorInterface;

/** Refuses season dates, a look or a time zone the theme couldn't use, so reading them needs no fallback. */
class ValidateSettings
{
    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    public function handle(Saving $event): void
    {
        $errors = [];

        foreach (['starts', 'ends'] as $field) {
            $value = $event->settings["ernestdefoe-wintertide.$field"] ?? null;
            if ($value !== null && (! is_string($value) || preg_match(Config::MONTH_DAY, $value) !== 1)) {
                $errors["ernestdefoe-wintertide.$field"] = $this->translator->trans('ernestdefoe-wintertide.admin.season.invalid_day');
            }
        }

        $look = $event->settings['ernestdefoe-wintertide.look'] ?? null;
        if ($look !== null && ! in_array($look, Config::LOOKS, true)) {
            $errors['ernestdefoe-wintertide.look'] = $this->translator->trans('ernestdefoe-wintertide.admin.look.invalid');
        }

        $timezone = $event->settings['ernestdefoe-wintertide.timezone'] ?? null;
        if ($timezone !== null && $timezone !== '' && ! in_array($timezone, timezone_identifiers_list(), true)) {
            $errors['ernestdefoe-wintertide.timezone'] = $this->translator->trans('ernestdefoe-wintertide.admin.season.invalid_timezone');
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }
    }
}
