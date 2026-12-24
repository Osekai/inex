import { TestFlow } from "tirian-testing";
import { AccountAdminTake } from "../Tasks/AccountAdminTake.js";
import { MedalsBeatmapAdd } from "../Tasks/MedalsBeatmapAdd.js";
import { MedalsBeatmapAdminDelete } from "../Tasks/MedalsBeatmapAdminDelete.js";
import { MedalsBeatmapDelete } from "../Tasks/MedalsBeatmapDelete.js";
import { MedalsBeatmapReport } from "../Tasks/MedalsBeatmapReport.js";
import { MedalsBeatmapVote } from "../Tasks/MedalsBeatmapVote.js";
import { MedalsBeatmapWrong } from "../Tasks/MedalsBeatmapWrong.js";
import { MedalsCollapse } from "../Tasks/MedalsCollapse.js";
import { MedalsDetails } from "../Tasks/MedalsDetails.js";
import { MedalsEditorPreview } from "../Tasks/MedalsEditorPreview.js";
import { MedalsEditorSave } from "../Tasks/MedalsEditorSave.js";
import { MedalsFilter } from "../Tasks/MedalsFilter.js";
import { MedalsFilterBottom } from "../Tasks/MedalsFilterBottom.js";
import { MedalsLoggedOut } from "../Tasks/MedalsLoggedOut.js";
import { MedalsOpen } from "../Tasks/MedalsOpen.js";
import { MedalsOpenUrl } from "../Tasks/MedalsOpenUrl.js";
import { MedalsOwners } from "../Tasks/MedalsOwners.js";
import { MedalsPacks } from "../Tasks/MedalsPacks.js";
import { MedalsSearch } from "../Tasks/MedalsSearch.js";
import { MedalsSuggestions } from "../Tasks/MedalsSuggestions.js";

// logs out first, whatever needs a login logs in again
export class Medals extends TestFlow {
    async Run() {
        await this.Do(MedalsLoggedOut);
        await this.Do(MedalsOpen);
        await this.Do(MedalsOpenUrl);
        await this.Do(MedalsSearch);
        await this.Do(MedalsCollapse);
        await this.Do(MedalsDetails);
        await this.Do(MedalsOwners);
        await this.Do(MedalsPacks);

        await this.Do(MedalsFilter);
        await this.Do(MedalsFilterBottom);
        await this.Do(MedalsSuggestions);
        await this.Do(MedalsBeatmapAdd);
        await this.Do(MedalsBeatmapVote);
        await this.Do(MedalsBeatmapWrong);
        await this.Do(MedalsBeatmapReport);
        await this.Do(MedalsBeatmapDelete);

        await this.Do(MedalsBeatmapAdminDelete);
        await this.Do(MedalsEditorPreview);
        await this.Do(MedalsEditorSave);
        await this.Do(AccountAdminTake);
    }
}
