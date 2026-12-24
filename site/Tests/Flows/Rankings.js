import { TestFlow } from "tirian-testing";
import { RankingsAddUser } from "../Tasks/RankingsAddUser.js";
import { RankingsHome } from "../Tasks/RankingsHome.js";
import { RankingsLoggedOut } from "../Tasks/RankingsLoggedOut.js";
import { RankingsMedalsOwned } from "../Tasks/RankingsMedalsOwned.js";
import { RankingsMobile } from "../Tasks/RankingsMobile.js";
import { RankingsNotFound } from "../Tasks/RankingsNotFound.js";
import { RankingsOpenMedal } from "../Tasks/RankingsOpenMedal.js";
import { RankingsOpenProfile } from "../Tasks/RankingsOpenProfile.js";
import { RankingsOptions } from "../Tasks/RankingsOptions.js";
import { RankingsPages } from "../Tasks/RankingsPages.js";
import { RankingsSearchCountry } from "../Tasks/RankingsSearchCountry.js";
import { RankingsSearchEmpty } from "../Tasks/RankingsSearchEmpty.js";
import { RankingsSearchID } from "../Tasks/RankingsSearchID.js";
import { RankingsSearchMedal } from "../Tasks/RankingsSearchMedal.js";
import { RankingsSearchUser } from "../Tasks/RankingsSearchUser.js";
import { RankingsTypes } from "../Tasks/RankingsTypes.js";

export class Rankings extends TestFlow {
    async Run() {
        await this.Do(RankingsHome);
        await this.Do(RankingsAddUser);
        await this.Do(RankingsNotFound);

        await this.Do(RankingsTypes);
        await this.Do(RankingsOptions);
        await this.Do(RankingsPages);
        await this.Do(RankingsMobile);

        await this.Do(RankingsSearchUser);
        await this.Do(RankingsSearchID);
        await this.Do(RankingsSearchCountry);
        await this.Do(RankingsSearchMedal);
        await this.Do(RankingsSearchEmpty);

        await this.Do(RankingsOpenProfile);
        await this.Do(RankingsOpenMedal);
        await this.Do(RankingsMedalsOwned);
        // last, whatever comes after it logs in again
        await this.Do(RankingsLoggedOut);
    }
}
