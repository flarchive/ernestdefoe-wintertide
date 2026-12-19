# Wintertide

![License](https://img.shields.io/badge/license-MIT-blue.svg) [![Latest Stable Version](https://img.shields.io/packagist/v/ernestdefoe/wintertide.svg)](https://packagist.org/packages/ernestdefoe/wintertide)

A Christmas theme for [Flarum 2](https://flarum.org) with three looks to choose from: **Night Post**, a winter post office; **Snowglobe**, glass and lit windows; and **Papercut**, Nordic paper-cut layers. Festoon brings the snow, the garland and the hats.

![Night Post: the welcome for guests, with a postmark countdown and the newest discussions as letters](https://raw.githubusercontent.com/ernestdefoe/wintertide/1.0.0/screenshots/night-post.png)

## What it does

- **A welcome for guests** on the front page: what the forum is, a countdown to Christmas, the forum's numbers and its three newest discussions. In Snowglobe, tap the globe to shake it.
- **A band for members** in its place: a greeting by their own clock, how many discussions have posts they haven't read, and their new alerts.
- **An advent calendar** beside the list (on phones, a strip right under the welcome). A door opens each day of December and the earlier ones stay openable. Two doors in three hold one of the most-read discussions of the month before; the rest hold a tip. Members keep their opened doors on every device; guests keep theirs in the browser.
  Running Wintertide together with Giveaways' advent calendar shows two calendars. Switch one off: turn off **Advent calendar** in Wintertide's settings, or don't publish a December calendar in Giveaways.
- **Three looks.** You pick the default; visitors can choose their own from the header.
- **Only in season.** You set the first and last day (November 24 to January 6 by default). The rest of the year the forum is exactly as it would be without the extension: no stylesheet, no script, no queries.

The welcome and the doors only ever show discussions a guest can read, whoever is looking.

![Snowglobe in the dark: shake the globe and the snow swirls](https://raw.githubusercontent.com/ernestdefoe/wintertide/1.0.0/screenshots/snowglobe-dark.png)

![Papercut: paper hills, and the countdown on a hanging tag](https://raw.githubusercontent.com/ernestdefoe/wintertide/1.0.0/screenshots/papercut.png)

![A member's band, and the advent calendar beside the list](https://raw.githubusercontent.com/ernestdefoe/wintertide/1.0.0/screenshots/member-band.png)

![The Tags page in Snowglobe: windows light up where there are new posts](https://raw.githubusercontent.com/ernestdefoe/wintertide/1.0.0/screenshots/tags-snowglobe.png)

![On a phone: the calendar folds into a strip under the welcome](https://raw.githubusercontent.com/ernestdefoe/wintertide/1.0.0/screenshots/phone-calendar.png) ![Papercut on a phone](https://raw.githubusercontent.com/ernestdefoe/wintertide/1.0.0/screenshots/phone-papercut.png)

## Install

```sh
composer require ernestdefoe/wintertide
php flarum extension:enable ernestdefoe-wintertide
php flarum cache:clear
```

Enabling runs its migrations. Festoon is installed with it.

## Update

```sh
composer update ernestdefoe/wintertide
php flarum migrate
php flarum cache:clear
```

## Settings

- **First day** and **last day** of the season (MM-DD), in the forum's time zone (Festoon's, unless you set one here).
- **Default look**, with a preview of each.
- **Parts**: the welcome, the band, the advent calendar and the look switcher, each on or off.
- **Advent tips**: your own, one a line, or the built-in ones.

With [fof/discussion-views](https://github.com/FriendsOfFlarum/discussion-views) enabled, the doors go to the most-viewed discussions instead of the most-replied.

## Links

- [Support](https://ernestdefoe.online)
- [Packagist](https://packagist.org/packages/ernestdefoe/wintertide)

MIT licensed.
