import { TestFlow } from "tirian-testing";
import { AccountLogin } from "../Tasks/AccountLogin.js";
import { AccountLogout } from "../Tasks/AccountLogout.js";
import { NavbarCheck } from "../Tasks/NavbarCheck.js";
import { NotificationOpen } from "../Tasks/NotificationOpen.js";
import { Archive } from "./Archive.js";
import { Badges } from "./Badges.js";
import { Comments } from "./Comments.js";
import { Home } from "./Home.js";
import { Medals } from "./Medals.js";
import { Profile } from "./Profile.js";
import { Rankings } from "./Rankings.js";

export class Full extends TestFlow {
    async Run() {
        await this.Do(AccountLogin);
        await this.Do(NavbarCheck);
        await this.Do(AccountLogout);
        await this.Do(Home);
        await this.Do(Comments);
        await this.Do(NotificationOpen);
        await this.Do(Profile);
        await this.Do(Medals);
        await this.Do(Badges);
        await this.Do(Rankings);
        await this.Do(Archive);
    }
}
