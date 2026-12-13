import app from 'flarum/forum/app';
import { extend, override } from 'flarum/common/extend';
import type ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';
import WintertideState, { type Payload } from './state';
import WintertideHero from './components/WintertideHero';
import MemberBand from './components/MemberBand';
import AdventCard from './components/AdventCard';
import LookSwitcher from './components/LookSwitcher';
import FieldSet from 'flarum/common/components/FieldSet';
import Select from 'flarum/common/components/Select';
import { LOOK_NAMES, type Look } from './state';

export { default as extend } from './extend';

/*
 * The server adds this script only during the season, with the look's stylesheet and the data in
 * app.data.wintertide. Without that data (a cached page from before the season ended) it does nothing.
 */
app.initializers.add('ernestdefoe-wintertide', () => {
  const data = app.data.wintertide as Payload | undefined;
  if (!data) return;

  app.translator.addTranslations(data.strings);
  const state = new WintertideState(data);
  const { parts } = data;

  if (data.calm) document.documentElement.classList.add('Wintertide-calm');

  // The front page only: a tag's page keeps its own hero, and the Tags page shares the sidebar.
  const onFrontPage = () => app.current.get('routeName') === 'index' && !m.route.param('tags');

  override('flarum/forum/components/IndexPage', 'hero', function (original: () => Mithril.Children) {
    if (!onFrontPage()) return original();

    let hero: Mithril.Children = original();
    if (!app.session.user && parts.hero) hero = <WintertideHero state={state} />;
    if (app.session.user && parts.band) hero = <MemberBand state={state} />;

    // On phones the calendar folds into a strip right under the welcome, ahead of the sidebar's
    // widgets, which a phone stacks above the list. Wider screens show the sidebar card instead.
    return parts.advent ? [hero, <div className="container Wintertide-strip">{<AdventCard state={state} place="inline" />}</div>] : hero;
  });

  if (parts.advent) {
    // Beside the sidebar's nav, not inside it: themes like Bespoke move the nav into the header and hide it.
    override('flarum/forum/components/IndexPage', 'sidebar', function (original: () => Mithril.Children) {
      return onFrontPage() ? [original(), <AdventCard state={state} place="side" />] : original();
    });
  }

  // On the Tags page, Snowglobe lights the windows of tags with posts since the visitor last caught up.
  if (parts.wall && 'flarum-tags' in flarum.extensions) {
    extend('ext:flarum/tags/forum/components/TagsPage', 'tagTileView', function (vnode: any, tag: any) {
      const last: Date | null | undefined = tag.lastPostedAt?.();
      const since: Date = app.session.user?.markedAllAsReadAt?.() || new Date(Date.now() - 864e5);
      if (last && last > since && vnode?.attrs) vnode.attrs.className = `${vnode.attrs.className || ''} Wintertide-lit`;
    });
  }

  if (parts.switcher && !data.preview) {
    extend('flarum/forum/components/HeaderSecondary', 'items', function (items: ItemList<Mithril.Children>) {
      items.add('wintertide-look', <LookSwitcher state={state} />, 15);
    });

    // The same choice on the member's Settings page, saved with their account.
    extend('flarum/forum/components/SettingsPage', 'settingsItems', function (items: ItemList<Mithril.Children>) {
      const options = Object.fromEntries((Object.keys(LOOK_NAMES) as Look[]).map((look) => [look, state.text(LOOK_NAMES[look])]));

      items.add(
        'wintertide',
        <FieldSet className="Settings-wintertide FieldSet--min" label={state.t('ernestdefoe-wintertide.theme.settings.heading')}>
          <Select options={options} value={state.look} onchange={(look: Look) => state.setLook(look)} />
        </FieldSet>,
        45
      );
    });
  }
});
