import "../../css/views/archive.css";
// <solution-note> and friends, same as medal solutions
import "./medals/SolutionElements.js";

import {getSections, setSections, removeSection} from "../utils/urlQuery";
import {ArchiveData} from "./archive/ArchiveData";
import {ArchiveUI} from "./archive/ArchiveUI";
import {ArchiveSidebar} from "./archive/ui/ArchiveSidebar";
import {ArchiveEditor} from "./archive/ArchiveEditor";
import {ArchiveSubmit} from "./archive/ArchiveSubmit";
import {ArchiveHome} from "./archive/ArchiveHome";
import {GetSetting, SetSettings} from "../utils/usersettings";
import {Modal, ModalButton} from "../ui/overlay";

function GetVersionFromUrl() {
    let sections = getSections(`/archive/{version}`);
    let id = null;
    if (sections != null) {
        id = sections['version'];
    }
    SetVersion(id, false, true);
}

document.getElementById("back").addEventListener("click", () => {
    SetVersion("", true);
});

// sidebar toolbar and homepage both have one, logged out they're links to /login instead
for (let button of document.querySelectorAll("button[submit-version]")) {
    button.addEventListener("click", () => {
        ArchiveSubmit.Open();
    });
}

document.getElementById("archive_home").addEventListener("click", () => {
    SetVersion("", true);
});

// mobile version drawer
document.getElementById("archive_sidebar_open").addEventListener("click", () => {
    if (sidebar != null) sidebar.Open();
});
document.getElementById("archive_browse").addEventListener("click", () => {
    if (sidebar != null) sidebar.Open();
});
document.getElementById("archive_sidebar_close").addEventListener("click", () => {
    if (sidebar != null) sidebar.Close();
});
document.getElementById("archive_sidebar_backdrop").addEventListener("click", () => {
    if (sidebar != null) sidebar.Close();
});
window.addEventListener("keydown", (e) => {
    if (e.key == "Escape" && sidebar != null) sidebar.Close();
});

window.addEventListener("popstate", () => {
    GetVersionFromUrl();
});

/**
 * Sets the version on the page
 * @param id : number Version ID, empty for the homepage
 * @param setUrl : boolean Should we update the URL? this manages history, too.
 * @param scrollTo : boolean Scroll the sidebar to the version
 */
export function SetVersion(id, setUrl = false, scrollTo = false) {
    // unsaved edits on the current version
    if (id != ArchiveData.CurrentVersion && ArchiveEditor.HasChanges()) {
        ArchiveEditor.ConfirmDiscard(() => {
            SetVersion(id, setUrl, scrollTo);
        });
        return;
    }

    // picking anything closes the mobile drawer
    if (sidebar != null) sidebar.Close();

    if (id == null || id === "" || id === "undefined") {
        ArchiveData.CurrentVersion = null;
        ArchiveUI.ShowHome();
        if (sidebar != null) sidebar.SetActive(null);
        // plain /archive, setSections would leave a trailing slash
        if (setUrl && window.location.pathname != "/archive") {
            removeSection(`/archive/{version}`, "version");
        }
        return;
    }

    let version = ArchiveData.GetVersionFromID(id);
    if (version == null) {
        SetVersion("", setUrl);
        return;
    }

    if (setUrl) {
        setSections(`/archive/{version}`, {"version": version.ID});
    }

    ArchiveData.CurrentVersion = version.ID;
    if (sidebar != null) {
        sidebar.SetActive(version.ID);
        if (scrollTo) sidebar.ScrollTo(version.ID);
    }
    ArchiveUI.LoadVersion(version);
}

var sidebar = null;

ArchiveUI.OnVersionLink = (id) => {
    SetVersion(id, true, true);
};

ArchiveUI.OnFullLoaded = (full) => {
    ArchiveEditor.Load(full);
};

// admin changed something, redraw with the fresh data
ArchiveEditor.OnChanged = (full) => {
    sidebar.RenderAll();
    let version = ArchiveData.GetVersionFromID(full.ID);
    if (version != null) {
        ArchiveUI.Refresh(version, full);
    }
};

window.addEventListener("beforeunload", (e) => {
    if (ArchiveEditor.HasChanges()) e.preventDefault();
});

ArchiveEditor.OnDeleted = () => {
    sidebar.RenderAll();
    SetVersion("", true);
};

async function Load() {
    await ArchiveData.GetVersions();
    await ArchiveData.GetGroups();

    sidebar = new ArchiveSidebar();
    sidebar.LoadSidebar();
    ArchiveHome.Load();

    GetVersionFromUrl();
}

Load();

if(GetSetting("archive.seen_warning", false, true) === false) {
    let modal = new Modal("Early Access", "Osekai Archive is a work in progress, most data from Osekai Snapshots should be here but please let us know of any missing. This string is left intentionally untranslatable. You'll only see this popup once.", [new ModalButton("Confirm", () => {
        SetSettings("archive.seen_warning", true, true);
        modal.close();
    })])
}