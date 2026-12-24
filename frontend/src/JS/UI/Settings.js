import { t } from "@lingui/core/macro";
import { D2 } from "tirian";
import { CurrentLanguage, Languages, SetLanguage } from "tirian/translations";
import { GetSetting, SetSetting } from "tirian/utils";
import { WeblateLink } from "tirian/weblate";
import { CurrentUser } from "../Utils/User.js";

// the framework's ones can't be extracted from here, so they're translated here
WeblateLink.strings = {
    title: t`Weblate account`,
    description: t`Link it to get credited for your translations`,
    link: t`Link Weblate`,
    linkedTo: (username) => t`Linked to ${username}`,
    unlink: t`Unlink`,
};

function CreateSetting(title, description, input) {
    return D2.Div("setting", () => {
        D2.Div("info", () => {
            D2.Text("h3", title);
            D2.Text("h5", description);
        });
        D2.Div("inputarea", input);
    });
}

// options is { value: title }
function CreateOptions(key, fallback, options) {
    const name = "option-" + key;
    const current = GetSetting(key, fallback);

    return D2.Fieldset("", () => {
        for (const value in options) {
            D2.Div("", () => {
                const id = name + "-" + value;
                const input = D2.CustomPlus("input", "", { type: "radio", name, id, value });
                input.checked = value === current;
                input.addEventListener("change", () => {
                    if (input.checked) {
                        SetSetting(key, value);
                    }
                });
                D2.Label(id, () => {
                    D2.Text("span", options[value]);
                });
            });
        }
    });
}

function CreateLanguage(language) {
    let className = "navbar-pfp-dropdown-item language-picker-item";
    if (language.Code === CurrentLanguage().Code) {
        className += " active";
    }

    const item = D2.Custom("button", className, () => {
        D2.Image("language-picker-flag", language.FlagUrl);
        D2.Div("language-picker-names", () => {
            D2.Text("p", language.Name);
            if (language.EnglishName !== language.Name) {
                D2.Text("small", language.EnglishName);
            }
        });
    });
    item.addEventListener("click", () => {
        SetLanguage(language.Code);
    });
    return item;
}

function CreateLanguageList() {
    const current = CurrentLanguage().Code;
    // hidden ones only show up when you're already on them
    const languages = Languages().filter((language) => !language.Hidden || language.Code === current);
    const experimental = languages.filter((language) => language.Experimental);

    const picker = D2.Div("language-picker", () => {
        for (const language of languages) {
            if (!language.Experimental) {
                CreateLanguage(language);
            }
        }
        if (experimental.length === 0) {
            return;
        }

        const toggle = D2.Custom("button", "navbar-pfp-dropdown-item language-picker-toggle", () => {
            D2.Text("p", t`Show experimental`);
            D2.LucideIcon("chevron-down");
        });
        toggle.addEventListener("click", () => {
            picker.classList.toggle("experimental-open");
        });
        D2.Div("language-picker-experimental", () => {
            for (const language of experimental) {
                CreateLanguage(language);
            }
        });
    });

    if (experimental.some((language) => language.Code === current)) {
        picker.classList.add("experimental-open");
    }
    return picker;
}

function CreateLanguagePicker() {
    const current = CurrentLanguage();
    let button;
    CreateSetting(t`Language`, current.Name, () => {
        D2.Image("language-picker-flag", current.FlagUrl);
        button = D2.Button(t`Change`);
    });
    const panel = D2.Div("language-picker-panel");

    button.addEventListener("click", () => {
        if (panel.childElementCount > 0) {
            panel.replaceChildren();
            button.innerText = t`Change`;
            return;
        }
        panel.appendChild(CreateLanguageList());
        button.innerText = t`Close`;
    });
}

export function InitSettings() {
    const popup = document.getElementById("settings-popup");
    // pages without a navbar have no settings
    if (popup === null) {
        return;
    }
    popup.addEventListener("click", (e) => {
        if (e.target === popup) {
            popup.dropdown.close();
        }
    });

    D2._appendChildren(document.getElementById("settings"), () => {
        CreateLanguagePicker();
        CreateSetting(t`Profile links`, t`Where to go when visiting a player link`, () => {
            CreateOptions("global.profileLinks", "osekai", { osekai: "Osekai", osu: "osu!" });
        });
    });

    if (CurrentUser() !== null) {
        new WeblateLink(document.getElementById("settings"));
    }
}
