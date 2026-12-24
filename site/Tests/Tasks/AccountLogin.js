import { TestTask } from "tirian-testing";

export class AccountLogin extends TestTask {
    async Run() {
        if (this.user === null) {
            throw new Error("TEST_USERS needs an osu! id for this user");
        }
        // no &fresh, it deletes their rankings and only scripts-rust can bring those back
        await this.Go("/dev/login?id=" + this.user);
        // only there when logged in
        await this.Sees("[id=notif-button]");
    }
}
