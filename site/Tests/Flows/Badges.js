import { TestFlow } from "tirian-testing";
import { BadgesClose } from "../Tasks/BadgesClose.js";
import { BadgesDisplay } from "../Tasks/BadgesDisplay.js";
import { BadgesHistory } from "../Tasks/BadgesHistory.js";
import { BadgesMissing } from "../Tasks/BadgesMissing.js";
import { BadgesOpen } from "../Tasks/BadgesOpen.js";
import { BadgesOwner } from "../Tasks/BadgesOwner.js";
import { BadgesScroll } from "../Tasks/BadgesScroll.js";
import { BadgesSearch } from "../Tasks/BadgesSearch.js";
import { BadgesSort } from "../Tasks/BadgesSort.js";
import { BadgesSwitch } from "../Tasks/BadgesSwitch.js";

// all of it works logged out
export class Badges extends TestFlow {
    async Run() {
        await this.Do(BadgesScroll);
        await this.Do(BadgesSearch);
        await this.Do(BadgesSort);
        await this.Do(BadgesDisplay);

        await this.Do(BadgesOpen);
        await this.Do(BadgesOwner);
        await this.Do(BadgesClose);
        await this.Do(BadgesSwitch);
        await this.Do(BadgesHistory);
        await this.Do(BadgesMissing);
    }
}
