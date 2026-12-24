import { TestFlow } from "tirian-testing";
import { AccountAdminTake } from "../Tasks/AccountAdminTake.js";
import { AccountLogin } from "../Tasks/AccountLogin.js";
import { ArchiveAdminBlocked } from "../Tasks/ArchiveAdminBlocked.js";
import { ArchiveChangelog } from "../Tasks/ArchiveChangelog.js";
import { ArchiveDownload } from "../Tasks/ArchiveDownload.js";
import { ArchiveFeaturedAdd } from "../Tasks/ArchiveFeaturedAdd.js";
import { ArchiveFeaturedRemove } from "../Tasks/ArchiveFeaturedRemove.js";
import { ArchiveGroups } from "../Tasks/ArchiveGroups.js";
import { ArchiveHome } from "../Tasks/ArchiveHome.js";
import { ArchiveLegacyLink } from "../Tasks/ArchiveLegacyLink.js";
import { ArchiveLoggedOut } from "../Tasks/ArchiveLoggedOut.js";
import { ArchiveMobile } from "../Tasks/ArchiveMobile.js";
import { ArchiveNotFound } from "../Tasks/ArchiveNotFound.js";
import { ArchiveScreenshots } from "../Tasks/ArchiveScreenshots.js";
import { ArchiveSearch } from "../Tasks/ArchiveSearch.js";
import { ArchiveSubmissionHandle } from "../Tasks/ArchiveSubmissionHandle.js";
import { ArchiveSubmit } from "../Tasks/ArchiveSubmit.js";
import { ArchiveVersionChangelog } from "../Tasks/ArchiveVersionChangelog.js";
import { ArchiveVersionCreate } from "../Tasks/ArchiveVersionCreate.js";
import { ArchiveVersionDelete } from "../Tasks/ArchiveVersionDelete.js";
import { ArchiveVersionDiscard } from "../Tasks/ArchiveVersionDiscard.js";
import { ArchiveVersionEdit } from "../Tasks/ArchiveVersionEdit.js";
import { ArchiveVersionMirrors } from "../Tasks/ArchiveVersionMirrors.js";
import { ArchiveVersionOpen } from "../Tasks/ArchiveVersionOpen.js";
import { ArchiveVersionPublish } from "../Tasks/ArchiveVersionPublish.js";
import { ArchiveVersionUnpublish } from "../Tasks/ArchiveVersionUnpublish.js";
import { ArchiveYears } from "../Tasks/ArchiveYears.js";

export class Archive extends TestFlow {
    requires = [AccountLogin];

    async Run() {
        await this.Do(ArchiveHome);
        await this.Do(ArchiveGroups);
        await this.Do(ArchiveYears);
        await this.Do(ArchiveSearch);
        await this.Do(ArchiveMobile);

        await this.Do(ArchiveVersionOpen);
        await this.Do(ArchiveScreenshots);
        await this.Do(ArchiveDownload);
        await this.Do(ArchiveChangelog);
        await this.Do(ArchiveLegacyLink);
        await this.Do(ArchiveNotFound);

        await this.Do(ArchiveLoggedOut, { as: 2 });
        await this.Do(ArchiveAdminBlocked);
        await this.Do(ArchiveSubmit);

        await this.Do(ArchiveSubmissionHandle);

        await this.Do(ArchiveVersionCreate);
        await this.Do(ArchiveVersionEdit);
        await this.Do(ArchiveVersionDiscard);
        await this.Do(ArchiveVersionChangelog);
        await this.Do(ArchiveVersionMirrors);
        await this.Do(ArchiveVersionPublish);

        await this.Do(ArchiveFeaturedAdd);
        await this.Do(ArchiveFeaturedRemove);

        await this.Do(ArchiveVersionUnpublish);
        await this.Do(ArchiveVersionDelete);

        await this.Do(AccountAdminTake);
    }
}
