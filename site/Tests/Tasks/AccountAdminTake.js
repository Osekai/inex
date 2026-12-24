import { TestTask } from "tirian-testing";
import { AccountAdmin } from "./AccountAdmin.js";

export class AccountAdminTake extends TestTask {
    requires = [AccountAdmin];
    undoes = [AccountAdmin];

    async Run() {
        await this.Harmony("roles:take", this.user, "SuperAdmin");
    }
}
