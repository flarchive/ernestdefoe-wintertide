import app from 'flarum/forum/app';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Link from 'flarum/common/components/Link';
import humanTime from 'flarum/common/helpers/humanTime';
import type WintertideState from '../state';

const STATS = [
  ['discussions', 'ernestdefoe-wintertide.theme.hero.stats.discussions'],
  ['posts', 'ernestdefoe-wintertide.theme.hero.stats.posts'],
  ['members', 'ernestdefoe-wintertide.theme.hero.stats.members'],
] as const;

interface Attrs extends ComponentAttrs {
  state: WintertideState;
}

/** The guest welcome: what the forum is, a countdown, its numbers and the newest discussions. */
export default class WintertideHero extends Component<Attrs> {
  shaken = 0;

  view() {
    const state = this.attrs.state;

    return (
      <header className="Hero Wintertide-hero">
        <div className="Wintertide-snow" aria-hidden="true" />
        <div className="container Wintertide-hero-inner">
          <div className="Wintertide-hero-copy">
            <p className="Wintertide-kicker">{state.t('ernestdefoe-wintertide.theme.hero.kicker')}</p>
            <h1 className="Wintertide-title">{state.t('ernestdefoe-wintertide.theme.hero.title')}</h1>
            <p className="Wintertide-text">{state.t('ernestdefoe-wintertide.theme.hero.text')}</p>
            {this.actions()}
            {this.stats()}
          </div>
          <div className="Wintertide-hero-side">
            {this.countdown()}
            {state.look === 'globe' && !state.data.calm ? (
              <button type="button" className="Wintertide-shake" onclick={() => this.shaken++}>
                {state.t('ernestdefoe-wintertide.theme.hero.shake')}
              </button>
            ) : null}
            {this.latest()}
          </div>
        </div>
      </header>
    );
  }

  actions() {
    const state = this.attrs.state;

    return (
      <div className="Wintertide-actions">
        {app.forum.attribute('allowSignUp') ? (
          <button
            type="button"
            className="Wintertide-button Wintertide-button--primary"
            onclick={() => app.modal.show(() => import('flarum/forum/components/SignUpModal'))}
          >
            {state.t('ernestdefoe-wintertide.theme.hero.join')}
          </button>
        ) : null}
        <a className="Wintertide-button" href="#wintertide-list" onclick={(e: MouseEvent) => this.browse(e)}>
          {state.t('ernestdefoe-wintertide.theme.hero.browse')}
        </a>
      </div>
    );
  }

  stats() {
    const state = this.attrs.state;
    const welcome = state.data.welcome;
    if (!welcome) return null;
    const fmt = (n: number) => n.toLocaleString(app.translator.getLocale() || undefined);

    return (
      <ul className="Wintertide-stats">
        {STATS.map(([key, phrase]) => (
          <li className={`Wintertide-stat Wintertide-stat--${key}`}>
            <b>{fmt(welcome[key])}</b>
            <span>{state.t(phrase, { count: welcome[key] })}</span>
          </li>
        ))}
        {welcome.online > 0 ? (
          <li className="Wintertide-stat Wintertide-stat--online">
            <b>{fmt(welcome.online)}</b>
            <span>{state.t('ernestdefoe-wintertide.theme.hero.stats.online')}</span>
          </li>
        ) : null}
      </ul>
    );
  }

  countdown() {
    const state = this.attrs.state;
    const left = state.daysLeft();
    // Snowglobe's globe shakes when tapped, like the button under it.
    const shakes = state.look === 'globe' && !state.data.calm;
    const shake = () => this.shaken++;

    return (
      <div
        className={'Wintertide-art' + (this.shaken ? ` is-shaken-${(this.shaken % 2) + 1}` : '') + (shakes ? ' is-shakable' : '')}
        aria-live="polite"
        role={shakes ? 'button' : undefined}
        tabindex={shakes ? 0 : undefined}
        aria-label={shakes ? state.text('ernestdefoe-wintertide.theme.hero.shake') : undefined}
        onclick={shakes ? shake : undefined}
        onkeydown={
          shakes
            ? (e: KeyboardEvent) => {
                if (e.key === 'Enter' || e.key === ' ') {
                  e.preventDefault();
                  shake();
                }
              }
            : undefined
        }
      >
        <span className="Wintertide-art-snow" aria-hidden="true" />
        {left > 0 ? (
          <p className="Wintertide-countdown">
            <b>{left}</b>
            <span>{state.t('ernestdefoe-wintertide.theme.hero.countdown', { count: left })}</span>
          </p>
        ) : (
          <p className="Wintertide-countdown Wintertide-countdown--day">
            <span>{state.t(left === 0 ? 'ernestdefoe-wintertide.theme.hero.christmas' : 'ernestdefoe-wintertide.theme.hero.after')}</span>
          </p>
        )}
      </div>
    );
  }

  latest() {
    const state = this.attrs.state;
    const latest = state.data.welcome?.latest || [];
    if (!latest.length) return null;

    return (
      <ul className="Wintertide-latest">
        {latest.map((item, i) => (
          <li className={`Wintertide-latest-item Wintertide-latest-item--${i + 1}`}>
            <Link href={app.route('discussion', { id: item.id + (item.slug ? '-' + item.slug : '') })}>
              <strong>{item.title}</strong>
              <small>{state.t('ernestdefoe-wintertide.theme.hero.by', { name: item.author, time: humanTime(new Date(item.createdAt)) })}</small>
            </Link>
          </li>
        ))}
      </ul>
    );
  }

  browse(e: MouseEvent) {
    e.preventDefault();
    document.querySelector('.IndexPage-results, .DiscussionList')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}
