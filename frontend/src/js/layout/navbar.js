import {D2} from "../utils/d2";
import {GetSetting, SetSettings} from "../utils/usersettings";
import {DoRequest} from "../utils/requests";
import {Polling} from "../utils/polling";
import {UTCify} from "../utils/time";
import {t} from "@lingui/core/macro";
import {PushToast} from "../ui/toasts";

export class Settings {
    settings = {
        "global.profileLinks": {
            "type": "option",
            "default": "osekai",
            "options": {
                "osekai": {
                    "title": "Osekai"
                },
                "osu": {
                    "title": "osu!"
                }
            },
            "title": t`Profile links`,
            "description": t`Where to go when visiting a player link`,
            "optionType": "fieldset",
            "local": true,
        }
    }
    inputs = {
        "boolean": (callback, defaultValue) => {
            let input = D2.CustomPlus("input", "toggle", {
                "type": "checkbox"
            });
            input.checked = defaultValue;

            input.addEventListener("change", () => {
                callback(input.checked);
            });

            return input;
        },
        "option": (callback, defaultValue, options) => {
            let name = "option-" + Math.random().toString(36).slice(2);

            let fieldset = D2.Fieldset("", () => {
                for (let key in options) {
                    let optionData = options[key];
                    let id = name + "-" + key;

                    D2.Div("", () => {
                        let input = D2.CustomPlus("input", "", {
                            "type": "radio",
                            "name": name,
                            "id": id,
                            "value": key
                        });
                        if (key === defaultValue) input.checked = true;

                        input.addEventListener("change", () => {
                            if (input.checked) callback(key);
                        });

                        D2.Label(id, () => {
                            D2.Text("span", optionData.title);
                        });
                    })
                }
            });

            return fieldset;
        }
    }

    constructor() {
        let outer = document.getElementById("settings-v2-outer");

        if (window.be.lang.picker) {
            this.languagePicker = new LanguagePicker(outer);
        }

        for (let setting in this.settings) {
            let settingData = this.settings[setting];
            let inputType = settingData.type;
            let input = this.inputs[inputType];
            let defaultValue = GetSetting(setting, settingData.default, settingData.local);
            let callback = (value) => {
                SetSettings(setting, value, settingData.local);
            };
            let inputEl = input(callback, defaultValue, settingData.options);
            let div = D2.Div("setting", () => {
                D2.Div("info", () => {
                    D2.Text("h3", settingData.title);
                    D2.Text("h5", settingData.description);
                })
                D2.Div("inputarea", () => [
                    inputEl
                ])
            })

            outer.appendChild(div);
        }

        if (loggedIn) {
            this.weblateLink = new WeblateLink(outer);
        }
    }


}

// linking your weblate account so you get credited for translations, the weblate side is public/static/weblate-bridge.js
export class WeblateLink {
    elements = {};
    frame = null;

    constructor(outer) {
        this.elements['setting'] = D2.Div("setting", () => {
            D2.Div("info", () => {
                D2.Text("h3", t`Weblate account`);
                this.elements['description'] = D2.Text("h5");
            })
            this.elements['inputarea'] = D2.Div("inputarea");
        })
        this.elements['frame-area'] = D2.Div("weblate-link-frame");

        outer.appendChild(this.elements['setting']);
        outer.appendChild(this.elements['frame-area']);

        window.addEventListener("message", (event) => {
            this.OnMessage(event);
        });

        this.Render();
    }

    Render() {
        let username = window.be.weblate.username;
        let inputarea = this.elements['inputarea'];
        inputarea.replaceChildren();

        if (username == null) {
            this.elements['description'].innerText = t`Link it to get credited for your translations`;
            inputarea.appendChild(D2.Button(t`Link Weblate`, "", () => {
                this.Start();
            }));
            return;
        }

        this.elements['description'].innerText = t`Linked to ${username}`;
        inputarea.appendChild(D2.Image("weblate-link-avatar", window.be.weblate.url + "/avatar/128/" + encodeURIComponent(username) + ".png"));
        inputarea.appendChild(D2.Button(t`Unlink`, "", () => {
            this.Unlink();
        }));
    }

    async Start() {
        let resp = await DoRequest("POST", "/api/translate/link/start");
        if (!resp.success) {
            PushToast({theme: "error", content: resp.message});
            return;
        }

        this.CloseFrame();
        this.frame = D2.CustomPlus("iframe", "weblate-link-iframe", {
            "src": resp.content.Url
        });
        this.elements['frame-area'].appendChild(this.frame);
    }

    CloseFrame() {
        if (this.frame == null) return;
        this.frame.remove();
        this.frame = null;
    }

    OnMessage(event) {
        if (this.frame == null) return;
        if (event.source !== this.frame.contentWindow) return;
        if (event.origin !== new URL(window.be.weblate.url).origin) return;

        let message = event.data;
        if (message == null || message.source !== "weblate-bridge") return;

        if (message.type === "link-done") {
            window.be.weblate.username = message.username;
            this.CloseFrame();
            this.Render();
        }
        if (message.type === "link-cancel") {
            this.CloseFrame();
        }
    }

    async Unlink() {
        let resp = await DoRequest("POST", "/api/translate/link/unlink");
        if (!resp.success) {
            PushToast({theme: "error", content: resp.message});
            return;
        }

        window.be.weblate.username = null;
        this.Render();
    }
}


export class Process {
    polling;

    elements = [];
    constructor() {
        let ui = document.getElementById("process-state-ui");

        this.elements['outer'] = D2.Div("process-state-outer", () => {
            this.elements['user'] = D2.Div("process-state-user", () => {
                this.elements['avatar'] = D2.Image("avatar", "https://a.ppy.sh/" + userData.id);
                this.elements['username'] = D2.Text("h1", userData.username);
                this.elements['text-last'] = D2.Text("small", t`Last processed`);
            })
            this.elements['next'] = D2.Div("process-state-next", () => {
                this.elements['ring'] = D2.Div("process-state-ring");
                this.elements['texts'] = D2.Div("process-state-texts", () => {
                    this.elements['text-header'] = D2.Text("h1", t`You're not in the queue.`);
                    this.elements['text-best'] = D2.Text("h2", ":(");
                    this.elements['text-worse'] = D2.Text("small")
                })
            })
            D2.Div("info", () => {
                D2.Icon("info")
                D2.Text("p", t`We slowly refresh everyone's osu! data, prioritizing top players first. This shows when yours is next. Changes can take a few hours to appear.`)
            })

        })
        ui.appendChild(this.elements['outer']);
        let polling = new Polling(60, async () => {
            let state = await DoRequest("GET", window.be.SCRIPTS_API_URL + "queue/user/" + userData.id);
            // not tracked, keeps the "not in the queue" text
            if (!state.success) {
                document.getElementById("process-state-button").style.setProperty("--progress", "0%");
                this.elements['ring'].style.setProperty("--progress", "0%");
                return;
            }
            const start = UTCify(state.data.lastProcessed).getTime();
            const end = UTCify(state.data.estimatedNext).getTime();

            let percent = Math.min(Math.max((Date.now() - start) / (end - start) * 100, 0), 100);
            if(percent > 99) percent = 99;
            if(percent < 1) percent = 1;
            document.getElementById("process-state-button").style.setProperty("--progress", Math.round(percent) + "%");

            this.elements['ring'].style.setProperty("--progress", Math.round(percent) + "%");
            const position = state.data.position;
            this.elements['text-header'].innerText = t`You're #${position} in the queue.`;

            D2.FillTagged(this.elements['text-best'], t`Best case you'll be processed <0/>`, [
                D2.Text("span", D2.TimeRelative(UTCify(state.data.estimatedNext), {mode: "approx"}))
            ]);
            D2.FillTagged(this.elements['text-worse'], t`Worst case you'll be processed <0/>`, [
                D2.Text("span", D2.TimeRelative(UTCify(state.data.due), {mode: "approx"}))
            ]);

            D2.FillTagged(this.elements['text-last'], t`Last processed <0/>`, [
                D2.Text("span", D2.TimeRelative(UTCify(state.data.lastProcessed)))
            ]);
        });

        this.polling = polling;

        document.getElementById("process-state-button").addEventListener("click", () => {
            polling.forceRun();
        })
    }

}

export class Navbar {
    constructor() {
        this.settings = new Settings();
        if (loggedIn) {
            this.process = new Process();
        }
    }
}

// language is per client, so it's just the lang cookie php reads
export class LanguagePicker {
    elements = {};
    open = false;

    constructor(outer) {
        let current = window.be.lang.languages.find(language => language.Code === window.be.lang.locale);

        this.elements['setting'] = D2.Div("setting", () => {
            D2.Div("info", () => {
                D2.Text("h3", t`Language`);
                D2.Text("h5", current.Name);
            })
            this.elements['inputarea'] = D2.Div("inputarea", () => {
                D2.Image("language-picker-flag", current.FlagUrl);
                this.elements['button'] = D2.Button(t`Change`, "", () => {
                    this.Toggle();
                });
            });
        })
        this.elements['panel'] = D2.Div("language-picker-panel");

        outer.appendChild(this.elements['setting']);
        outer.appendChild(this.elements['panel']);
    }

    Toggle() {
        this.open = !this.open;

        if (!this.open) {
            this.elements['panel'].replaceChildren();
            this.elements['button'].innerText = t`Change`;
            return;
        }

        this.elements['button'].innerText = t`Close`;
        this.elements['panel'].appendChild(this.CreateList());
    }

    CreateList() {
        let picker = D2.Div("language-picker");

        let experimental = [];
        for (let language of window.be.lang.languages) {
            // hidden ones only show up if you're already on them
            if (language.Hidden && language.Code !== window.be.lang.locale) {
                continue;
            }
            if (language.Experimental) {
                experimental.push(language);
                continue;
            }
            picker.appendChild(this.CreateItem(language));
        }

        if (experimental.length === 0) return picker;

        let toggle = D2.Custom("button", "navbar-pfp-dropdown-item language-picker-toggle", () => {
            D2.Text("p", t`Show experimental`);
            D2.LucideIcon("chevron-down");
        });
        picker.appendChild(toggle);

        let list = D2.Div("language-picker-experimental", () => {
            for (let language of experimental) {
                this.CreateItem(language);
            }
        });
        picker.appendChild(list);

        // open by default if you're already on an experimental one
        if (experimental.some(language => language.Code === window.be.lang.locale)) {
            picker.classList.add("experimental-open");
        }

        toggle.addEventListener("click", () => {
            picker.classList.toggle("experimental-open");
        });

        return picker;
    }

    CreateItem(language) {
        let className = "navbar-pfp-dropdown-item language-picker-item";
        if (language.Code === window.be.lang.locale) {
            className += " active";
        }

        let item = D2.Custom("button", className, () => {
            D2.Image("language-picker-flag", language.FlagUrl);
            D2.Div("language-picker-names", () => {
                D2.Text("p", language.Name);
                if (language.EnglishName !== language.Name) {
                    D2.Text("small", language.EnglishName);
                }
            });
        });

        item.addEventListener("click", () => {
            this.SetLanguage(language.Code);
        });

        return item;
    }

    SetLanguage(code) {
        document.cookie = "lang=" + code + "; path=/; max-age=31536000; samesite=lax";
        location.reload();
    }
}
