import { TestFlow } from "tirian-testing";
import { AccountLogin } from "../Tasks/AccountLogin.js";
import { ProfileBannerCreate } from "../Tasks/ProfileBannerCreate.js";
import { ProfileBannerDelete } from "../Tasks/ProfileBannerDelete.js";
import { ProfileBannerTheme } from "../Tasks/ProfileBannerTheme.js";
import { ProfileBioClear } from "../Tasks/ProfileBioClear.js";
import { ProfileBioSet } from "../Tasks/ProfileBioSet.js";
import { ProfileFavouriteMedalChange } from "../Tasks/ProfileFavouriteMedalChange.js";
import { ProfileFavouriteMedalSet } from "../Tasks/ProfileFavouriteMedalSet.js";
import { ProfileGamemode } from "../Tasks/ProfileGamemode.js";
import { ProfileGoalComplete } from "../Tasks/ProfileGoalComplete.js";
import { ProfileGoalDelete } from "../Tasks/ProfileGoalDelete.js";
import { ProfileGoalsAdd } from "../Tasks/ProfileGoalsAdd.js";
import { ProfileLeaderboard } from "../Tasks/ProfileLeaderboard.js";
import { ProfileMedalsTab } from "../Tasks/ProfileMedalsTab.js";
import { ProfileTimelineAdd } from "../Tasks/ProfileTimelineAdd.js";
import { ProfileTimelineDelete } from "../Tasks/ProfileTimelineDelete.js";
import { ProfileTimelineEdit } from "../Tasks/ProfileTimelineEdit.js";
import { ProfileVisit } from "../Tasks/ProfileVisit.js";

export class Profile extends TestFlow {
    requires = [AccountLogin];

    async Run() {
        await this.Do(ProfileBioSet);
        await this.Do(ProfileBioClear);

        await this.Do(ProfileFavouriteMedalSet);
        await this.Do(ProfileFavouriteMedalChange);

        await this.Do(ProfileGoalsAdd);
        await this.Do(ProfileGoalComplete);
        await this.Do(ProfileGoalDelete);

        await this.Do(ProfileTimelineAdd);
        await this.Do(ProfileTimelineEdit);
        await this.Do(ProfileTimelineDelete);

        await this.Do(ProfileBannerCreate);
        await this.Do(ProfileBannerTheme);
        await this.Do(ProfileBannerDelete);

        await this.Do(ProfileMedalsTab);
        await this.Do(ProfileGamemode);
        await this.Do(ProfileVisit);
        await this.Do(ProfileLeaderboard);
    }
}
