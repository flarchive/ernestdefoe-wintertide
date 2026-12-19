import app from 'flarum/admin/app';
import Extend from 'flarum/common/extenders';

const KEY = 'ernestdefoe-wintertide';
const t = (key: string) => app.translator.trans(key);
const looks = ['post', 'globe', 'paper'] as const;
const LOOK_NAMES = {
  post: 'ernestdefoe-wintertide.admin.looks.post',
  globe: 'ernestdefoe-wintertide.admin.looks.globe',
  paper: 'ernestdefoe-wintertide.admin.looks.paper',
};

/* Every setting; the defaults live in extend.php (Extend\Settings). */
export default [
  new Extend.Admin()
    .setting(
      () => ({
        setting: `${KEY}.starts`,
        type: 'text',
        label: t('ernestdefoe-wintertide.admin.season.starts'),
        placeholder: t('ernestdefoe-wintertide.admin.season.placeholder'),
        help: t('ernestdefoe-wintertide.admin.season.help'),
      }),
      100
    )
    .setting(
      () => ({
        setting: `${KEY}.ends`,
        type: 'text',
        label: t('ernestdefoe-wintertide.admin.season.ends'),
        placeholder: t('ernestdefoe-wintertide.admin.season.placeholder'),
      }),
      95
    )
    .setting(
      () => ({
        setting: `${KEY}.timezone`,
        type: 'text',
        label: t('ernestdefoe-wintertide.admin.season.timezone'),
        help: t('ernestdefoe-wintertide.admin.season.timezone_help'),
      }),
      90
    )
    .setting(
      () => ({
        setting: `${KEY}.look`,
        type: 'select',
        label: t('ernestdefoe-wintertide.admin.look.heading'),
        help: t('ernestdefoe-wintertide.admin.look.help'),
        options: Object.fromEntries(looks.map((look) => [look, t(LOOK_NAMES[look])])),
      }),
      80
    )
    .customSetting(
      () =>
        m('div', { className: 'Form-group' }, [
          m('label', t('ernestdefoe-wintertide.admin.look.preview')),
          m(
            'div',
            { className: 'ButtonGroup' },
            looks.map((look) =>
              m(
                'a',
                { className: 'Button', href: `${app.forum.attribute('baseUrl')}/?wintertide=${look}`, target: '_blank', rel: 'noopener' },
                t(LOOK_NAMES[look])
              )
            )
          ),
        ]),
      75
    )
    .setting(() => ({ setting: `${KEY}.show_hero`, type: 'boolean', label: t('ernestdefoe-wintertide.admin.parts.hero') }), 60)
    .setting(() => ({ setting: `${KEY}.show_band`, type: 'boolean', label: t('ernestdefoe-wintertide.admin.parts.band') }), 59)
    .setting(() => ({ setting: `${KEY}.show_advent`, type: 'boolean', label: t('ernestdefoe-wintertide.admin.parts.advent') }), 58)
    .setting(() => ({ setting: `${KEY}.show_wall`, type: 'boolean', label: t('ernestdefoe-wintertide.admin.parts.wall') }), 57)
    .setting(() => ({ setting: `${KEY}.show_switcher`, type: 'boolean', label: t('ernestdefoe-wintertide.admin.parts.switcher') }), 56)
    .setting(
      () => ({
        setting: `${KEY}.tips`,
        type: 'textarea',
        label: t('ernestdefoe-wintertide.admin.tips.label'),
        help: t('ernestdefoe-wintertide.admin.tips.help'),
      }),
      40
    ),
];
