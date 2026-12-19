# Wintertide (ernestdefoe/wintertide)

Flarum 2 extension, id `ernestdefoe-wintertide`, namespace `ErnestDefoe\Wintertide\`.
Keep that exact case (capital D) in every psr-4 prefix and `namespace` line: listeners, container bindings and
Composer prefixes match class names letter for letter, and the CI's standards job fails `Ernestdefoe\`.

## What this extension is

A Christmas theme with three looks (post = Night Post, globe = Snowglobe, paper = Papercut) and a
switcher. Shared core: guest welcome with countdown + newest guest-visible discussions, member band
(unread capped at 100, cached 2 min), a 24-door advent calendar (`wintertide-doors`, opens in
`wintertide-door-opens`), admin page. Scope + plan: Command Center notes `christmas-theme-*.md`.

Decisions not to re-derive:
- NOTHING goes in forum.js/forum.css. `Content\InjectWintertide` links one look's CSS and the
  published script (`Assets\Publisher`: js/dist/forum.js wrapped as core wraps it, base.css +
  resources/css/<look>.css) only in season. Outside it: 0 bytes, 0 queries (SeasonTest proves it
  against the extension disabled). Forum phrases live under `theme.*`, sent in the payload in season.
- No PublishOnEnable: resolving the publisher during enable builds the API router early and every
  later route 404s in tests (Festoon's trap). The first page publishes; the cache key carries the version.
- Doors and the welcome show only what a GUEST can read, for everyone (LeakTest). A door re-checks
  at read time; a gone discussion turns its door into a tip.
- Look-specific phrases: list them in OWN_WORDS (state.ts) so the locale check sees them.

## First steps after generating

1. Check the names: `extra.flarum-extension.title` in composer.json and the README heading come from the
   repo name (a hyphenated name gives "Wintertide"); fix the wording, description, icon and category.
2. `composer install`
3. `cd js && npm ci && npm run build`, then commit `js/dist`. The template's dist was built under the
   template's own id, so CI's "committed js/dist must equal a fresh build" check fails until you do.
4. Push. CI runs on git.ernestdefoe.online: `fj status`, `fj wait`, `fj log <repo> "<job name>"`.

## Workflow

- Work on a branch, push to Forgejo (origin); CI runs every lane (style, standards, PHPStan 8.3-8.5,
  MySQL, MariaDB, PostgreSQL, SQLite with and without a prefix, the JS build). Never open a PR; commit
  subjects `feat:` / `fix:`.
- Run the checks locally first: `composer test:unit`, `DB_DRIVER=sqlite composer test:setup && composer test:integration`
  (confirm the driver in `vendor/flarum/testing/src/integration/tmp/config.php`), `composer analyse:phpstan`,
  and in `js/`: `npm run check-typings && npm run format-check && npm run build`.
- Every new list endpoint gets a query-count test (`ErnestDefoe\FlarumDevKit\AssertsQueryCount`, see
  `tests/integration/api/ItemsQueryCountTest.php`): 1 vs 20 items, guest and admin.
- `screens.json` lists the pages the screenshot matrix captures; add every new page.
- Before the first release: the `ship-check` skill (N+1 pass, lean pass, security audit, the
  all-enabled dev check) and `pre-floxum`.
- Rules and traps: `~/claude-memory/rules.md` (UI checklist, server traps, shipping steps).
