import app from 'flarum/forum/app';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Link from 'flarum/common/components/Link';
import type WintertideState from '../state';

interface Attrs extends ComponentAttrs {
  state: WintertideState;
}

/** The member's band: a greeting by their own clock, their unread discussions and new alerts. */
export default class MemberBand extends Component<Attrs> {
  view() {
    const state = this.attrs.state;
    const user = app.session.user!;
    const hour = new Date().getHours();
    const greeting =
      hour < 12
        ? 'ernestdefoe-wintertide.theme.band.morning'
        : hour < 18
          ? 'ernestdefoe-wintertide.theme.band.afternoon'
          : 'ernestdefoe-wintertide.theme.band.evening';
    const unread = state.data.unread ?? 0;
    const alerts = user.unreadNotificationCount() ?? 0;

    return (
      <header className="Hero Wintertide-band">
        <div className="container Wintertide-band-inner">
          <h1 className="Wintertide-band-title">{state.t(greeting, { name: user.displayName() })}</h1>
          <ul className="Wintertide-slips">
            <li>
              <Link className="Wintertide-slip" href={app.route('index', { q: 'is:unread' })}>
                {unread >= 100
                  ? state.t('ernestdefoe-wintertide.theme.band.unread_many')
                  : state.t('ernestdefoe-wintertide.theme.band.unread', { count: unread })}
              </Link>
            </li>
            {alerts > 0 ? (
              <li>
                <Link className="Wintertide-slip Wintertide-slip--alerts" href={app.route('notifications')}>
                  {state.t('ernestdefoe-wintertide.theme.band.alerts', { count: alerts })}
                </Link>
              </li>
            ) : null}
          </ul>
          <button type="button" className="Wintertide-button Wintertide-button--primary" onclick={() => this.start()}>
            {state.t('ernestdefoe-wintertide.theme.band.start')}
          </button>
        </div>
      </header>
    );
  }

  start() {
    app.composer.load(() => import('flarum/forum/components/DiscussionComposer'), { user: app.session.user }).then(() => app.composer.show());
  }
}
