import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

// AccountAdminTake takes it away again, the other tests are for a normal user
export class AccountAdmin extends TestTask {
    requires = [AccountLogin];

    async Run() {
        await this.Harmony("roles:give", this.user, "SuperAdmin");
    }
}
