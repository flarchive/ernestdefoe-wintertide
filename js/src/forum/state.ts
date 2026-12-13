import app from 'flarum/forum/app';
import extractText from 'flarum/common/utils/extractText';

export type Look = 'post' | 'globe' | 'paper';

export interface Door {
  day: number;
  kind: 'thread' | 'tip';
  discussionId: number | null;
  title: string;
  slug: string | null;
  opened: boolean;
}

export interface Latest {
  id: number;
  title: string;
  slug: string;
  author: string;
  createdAt: string;
}

export interface Payload {
  look: Look;
  looks: Record<Look, string>;
  preview: boolean;
  parts: Record<'hero' | 'band' | 'advent' | 'wall' | 'switcher', boolean>;
  christmas: string;
  today: string;
  open: number;
  calm: boolean;
  welcome?: { latest: Latest[]; discussions: number; posts: number; members: number; online: number };
  unread?: number;
  strings: Record<string, string>;
}

/** The phrases a look words its own way. */
const OWN_WORDS = [
  'ernestdefoe-wintertide.theme.post.hero.kicker',
  'ernestdefoe-wintertide.theme.post.hero.title',
  'ernestdefoe-wintertide.theme.post.hero.text',
  'ernestdefoe-wintertide.theme.post.band.unread',
  'ernestdefoe-wintertide.theme.post.band.start',
  'ernestdefoe-wintertide.theme.post.advent.title',
  'ernestdefoe-wintertide.theme.globe.hero.title',
  'ernestdefoe-wintertide.theme.globe.advent.title',
  'ernestdefoe-wintertide.theme.paper.hero.title',
  'ernestdefoe-wintertide.theme.paper.advent.title',
];

export const LOOK_NAMES: Record<Look, string> = {
  post: 'ernestdefoe-wintertide.theme.looks.post',
  globe: 'ernestdefoe-wintertide.theme.looks.globe',
  paper: 'ernestdefoe-wintertide.theme.looks.paper',
};

function stored(key: string): string | null {
  try {
    return localStorage.getItem(key);
  } catch {
    return null;
  }
}

function store(key: string, value: string): void {
  try {
    localStorage.setItem(key, value);
  } catch {
    // Private windows may refuse; the choice then lasts for this page only.
  }
}

/** Everything the theme's parts share: the look, the countdown and the advent calendar. */
export default class WintertideState {
  data: Payload;
  look: Look;
  doors: Door[] | null = null;
  picked: number;
  failed = false;
  private loading = false;

  constructor(data: Payload) {
    this.data = data;
    this.look = data.look;
    this.picked = data.open;
  }

  /** A phrase in the look's own words when it has them (see OWN_WORDS), else the theme's. */
  t(key: string, params: Record<string, unknown> = {}) {
    const own = key.replace('.theme.', `.theme.${this.look}.`);

    return app.translator.trans(OWN_WORDS.includes(own) ? own : key, params);
  }

  /** The same phrase as plain text, for attributes such as aria-label. */
  text(key: string, params: Record<string, unknown> = {}): string {
    return extractText(this.t(key, params));
  }

  setLook(look: Look): void {
    if (look === this.look) return;
    this.look = look;
    document.documentElement.setAttribute('data-wintertide', look);
    const link = document.getElementById('wintertide-look') as HTMLLinkElement | null;
    if (link) link.href = this.data.looks[look];

    if (app.session.user) {
      app.session.user.savePreferences({ wintertideLook: look });
    } else {
      // Read by the server, so the next page arrives in this look without fetching another.
      const path = new URL(app.forum.attribute<string>('baseUrl')).pathname || '/';
      document.cookie = `wintertide_look=${look}; path=${path}; max-age=31536000; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
    }
  }

  /** Whole days to Christmas in the forum's time zone (the server says which day it is). */
  daysLeft(): number {
    const [y, m, d] = this.data.today.split('-').map(Number);
    const [cy, cm, cd] = this.data.christmas.slice(0, 10).split('-').map(Number);

    return Math.round((Date.UTC(cy, cm - 1, cd) - Date.UTC(y, m - 1, d)) / 864e5);
  }

  private guestKey(): string {
    return `wintertide.doors.${this.data.christmas.slice(0, 4)}`;
  }

  loadDoors(): void {
    if (this.doors || this.loading || this.data.open < 1) return;
    this.loading = true;

    app
      .request<{ data: { attributes: Door }[] }>({ method: 'GET', url: app.forum.attribute('apiUrl') + '/wintertide-doors' })
      .then((response) => {
        const mine = app.session.user ? [] : (stored(this.guestKey()) || '').split(',').map(Number);
        this.doors = response.data.map(({ attributes }) => ({ ...attributes, opened: attributes.opened || mine.includes(attributes.day) }));
      })
      .catch(() => (this.failed = true))
      .finally(() => {
        this.loading = false;
        m.redraw();
      });
  }

  door(day: number): Door | undefined {
    return this.doors?.find((door) => door.day === day);
  }

  open(day: number): void {
    const door = this.door(day);
    this.picked = day;
    if (!door || door.opened) return;

    door.opened = true;

    if (!app.session.user) {
      const opened = (this.doors || []).filter((d) => d.opened).map((d) => d.day);
      store(this.guestKey(), opened.join(','));
      return;
    }

    app
      .request({
        method: 'POST',
        url: app.forum.attribute('apiUrl') + '/wintertide-door-opens',
        body: { data: { type: 'wintertide-door-opens', attributes: { day } } },
      })
      .catch(() => {
        door.opened = false;
        this.failed = true;
        m.redraw();
      });
  }
}
