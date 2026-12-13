import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Button from 'flarum/common/components/Button';
import SelectDropdown from 'flarum/common/components/SelectDropdown';
import type WintertideState from '../state';
import { LOOK_NAMES, type Look } from '../state';

interface Attrs extends ComponentAttrs {
  state: WintertideState;
}

/** The header's choice of look; a member's is saved with their account, a guest's in the browser. */
export default class LookSwitcher extends Component<Attrs> {
  view() {
    const state = this.attrs.state;

    return (
      <SelectDropdown
        className="Wintertide-switcher"
        buttonClassName="Button Button--link"
        icon="fas fa-snowflake"
        accessibleToggleLabel={state.text('ernestdefoe-wintertide.theme.switcher.label')}
      >
        {(Object.keys(state.data.looks) as Look[]).map((look) => (
          <Button active={state.look === look} icon={state.look === look ? 'fas fa-check' : true} onclick={() => state.setLook(look)}>
            {state.t(LOOK_NAMES[look])}
          </Button>
        ))}
      </SelectDropdown>
    );
  }
}
