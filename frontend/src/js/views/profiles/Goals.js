import {DoRequest} from "../../utils/requests";
import {D2} from "../../utils/d2";
import {UTCify} from "../../utils/time";
import {formatNumber} from "../../utils/numbers";
import {PushToast} from "../../ui/toasts";
import {Modal, ModalButton, ModalIcon} from "../../ui/overlay";
import {plural, t} from "@lingui/core/macro";

function WelcomeTitle() {
    return t`Welcome to Goals`;
}

function WelcomeBody() {
    return t`Goals are a way to keep track of what you're working towards in osu!, from medal counts and pp to badges and rank. Pick a goal type, set a target and hit add, and we'll keep your progress updated and mark it complete once you get there!`;
}

function Modes() {
    return [
        {"Key": "osu", "Name": "osu!", "Short": "standard"},
        {"Key": "taiko", "Name": "osu!taiko", "Short": "taiko"},
        {"Key": "catch", "Name": "osu!catch", "Short": "catch"},
        {"Key": "mania", "Name": "osu!mania", "Short": "mania"},
    ];
}

export default class Goals {
    main;
    constructor(main) {
        this.main = main;
        this.init()
    }

    el = null;
    els = [];

    goals = [];
    types = [];

    selectedType = null;
    selectedMode = null;

    async init() {
        this.goals = this.main.profile.Goals.content ?? [];

        this.selectedMode = this.main.gamemode;
        if (this.selectedMode == "fruits") this.selectedMode = "catch";

        this.el = D2.Div("goals", () => {
            this.els.list = D2.Div("goal-list", () => {

            });
        })

        document.getElementById("goals-outer").appendChild(this.el);

        let types = await DoRequest("GET", "/api/profiles/goals/types");
        this.types = types['content'];
        this.selectedType = this.types[0];

        this.renderList();

        if (this.main.Am_User()) {
            this.el.appendChild(this.renderInput());

            let help = document.getElementById("goals-help");
            help.style.display = "";
            help.addEventListener("click", () => {
                let modal = new Modal(WelcomeTitle(), WelcomeBody(), [
                    new ModalButton(t`Got it`, () => {
                        modal.close();
                    })
                ], new ModalIcon("flag", "#7E95FB"));
            });
        }
    }

    getType(key) {
        let type = this.types.find(t => t.Key == key);
        if (type) return type;
        return {"Key": key, "Name": key, "Icon": "icon-goals-pp", "Per_Mode": true};
    }

    getModeName(key) {
        let mode = Modes().find(m => m.Key == key);
        if (mode) return mode.Name;
        return key;
    }

    getModeShort(key) {
        let mode = Modes().find(m => m.Key == key);
        if (mode) return mode.Short;
        return key;
    }

    format(value) {
        if (value === null) return "?";
        return formatNumber(value);
    }

    // "Reach 2 Medals" style wording per goal type, falls back to reach + the type name
    getTitle(goal, type) {
        let value = this.format(goal.Value);

        if (goal.Type == "rank") return D2.TaggedText("h2", t`Reach <0>#${value}</0> Global Rank`, ["strong"]);
        if (goal.Type == "country-rank") return D2.TaggedText("h2", t`Reach <0>#${value}</0> Country Rank`, ["strong"]);
        if (goal.Type == "medals-percent") return D2.TaggedText("h2", t`Reach <0>${value}%</0> of all Medals`, ["strong"]);
        if (goal.Type == "level") return D2.TaggedText("h2", t`Reach Level <0>${value}</0>`, ["strong"]);
        // counted ones need plural forms, unknown (null) values fall through to the generic title
        if (goal.Value !== null) {
            let count = Number(goal.Value);
            if (goal.Type == "ss-count") return D2.TaggedText("h2", t({message: plural(count, {one: "Get <0>#</0> SS Rank", other: "Get <0>#</0> SS Ranks"}), comment: "SS is an osu! rank, keep it in English"}), ["strong"]);
            if (goal.Type == "badges") return D2.TaggedText("h2", plural(count, {one: "Earn <0>#</0> Badge", other: "Earn <0>#</0> Badges"}), ["strong"]);
        }

        let typeName = type.Name;
        return D2.TaggedText("h2", t`Reach <0>${value}</0> ${typeName}`, ["strong"]);
    }

    // unfinished first (closest to done on top), then finished (newest on top)
    sortedGoals() {
        return [...this.goals].sort((a, b) => {
            let aDone = a.Claimed !== null;
            let bDone = b.Claimed !== null;
            if (aDone !== bDone) {
                if (aDone) return 1;
                return -1;
            }
            if (aDone) {
                return new Date(b.Claimed) - new Date(a.Claimed);
            }
            return (b.Progress ?? 0) - (a.Progress ?? 0);
        });
    }

    renderList() {
        this.els.list.innerHTML = "";

        if (this.goals.length == 0) {
            // first timers get the explainer, it goes away once they add one
            if (this.main.Am_User()) {
                this.els.list.appendChild(D2.Div("goal-welcome", () => {
                    D2.LucideIcon("flag");
                    D2.Text("h2", WelcomeTitle());
                    D2.Text("p", WelcomeBody());
                }));
                return;
            }

            this.els.list.appendChild(D2.Div("goal-empty", () => {
                D2.LucideIcon("flag");
                D2.Text("p", t`This user doesn't have any goals yet.`);
            }));
            return;
        }

        for (let goal of this.sortedGoals()) {
            this.els.list.appendChild(this.renderGoal(goal));
        }
    }

    renderGoal(goal) {
        let type = this.getType(goal.Type);
        let complete = goal.Claimed !== null;
        let progress = goal.Progress ?? 0;
        if (complete) progress = 1;

        let el = D2.Div("goal", () => {
            D2.Div("goal-body", () => {
                D2.Div("goal-top", () => {
                    D2.Custom("i", type.Icon + " goal-icon");
                    this.getTitle(goal, type);
                    if (goal.Gamemode !== null) {
                        let mode = D2.Div("goal-mode-tag", () => {
                            D2.Custom("i", "icon-gamemode-" + goal.Gamemode);
                            D2.Text("p", this.getModeShort(goal.Gamemode));
                        });
                        mode.setAttribute("tooltip", this.getModeName(goal.Gamemode));
                    }
                });

                D2.Div("goal-progress", () => {
                    D2.CustomPlus("div", "goal-progress-inner", {"style": `width: ${progress * 100}%`}, () => {
                    });
                });

                D2.Div("goal-numbers", () => {
                    if (complete) {
                        D2.Div("goal-done", () => {
                            D2.LucideIcon("check");
                            D2.Text("p", t`Done`);
                        });
                    } else {
                        D2.Text("p", Math.floor(progress * 100) + "%");
                    }

                    // a finished goal counts as hitting its target
                    let current = goal.Current_Value;
                    if (complete) current = goal.Value;

                    // ranks count down, so "50/25" reads wrong, show where they are and where they're going instead
                    if (type.Lower_Is_Better) {
                        if (complete) {
                            D2.Text("p", "#" + this.format(goal.Value));
                        } else {
                            D2.StyledText("p", "#" + this.format(current) + " <span>→</span> #" + this.format(goal.Value));
                        }
                    } else if (goal.Type == "medals-percent") {
                        D2.Text("p", this.format(current) + "%/" + this.format(goal.Value) + "%");
                    } else {
                        D2.Text("p", this.format(current) + "/" + this.format(goal.Value));
                    }
                });
            });

            D2.Div("goal-footer", () => {
                if (complete && goal.Claimed) {
                    let time = D2.TimeRelative(UTCify(goal.Claimed));
                    D2.TaggedText("p", t`Completed <0>${time}</0>`, ["strong"]);
                } else if (complete) {
                    D2.Text("p", t`Completed`);
                } else if (goal.Creation_Date) {
                    let time = D2.TimeRelative(UTCify(goal.Creation_Date));
                    D2.TaggedText("p", t`Started <0>${time}</0>`, ["strong"]);
                } else {
                    D2.Text("p", "");
                }

                if (this.main.Am_User()) {
                    let del = D2.IconButton("x", "", "goal-delete");
                    del.setAttribute("tooltip", t`Delete goal`);
                    del.addEventListener("click", () => {
                        this.confirmDelete(goal);
                    });
                }
            });
        });

        if (complete) el.classList.add("complete");
        return el;
    }

    renderInput() {
        let input = null;

        let el = D2.Div("goal-input", () => {
            this.els.typeButtons = D2.Div("goal-type-picker", () => {
                for (let type of this.types) {
                    let button = D2.Div("goal-type-button", () => {
                        D2.Custom("i", type.Icon);
                        D2.Text("p", type.Name);
                    });
                    button.typeKey = type.Key;
                    button.addEventListener("click", () => {
                        this.selectedType = type;
                        this.updatePickers();
                    });
                }
            });

            D2.Div("goal-input-row", () => {
                input = D2.Input(t`Target`, "number");
                input.min = "0";
                input.addEventListener("keydown", (e) => {
                    if (e.key == "Enter") this.addGoal(input);
                });

                this.els.modeSelector = document.createElement("gamemode-selector");
                this.els.modeSelector.value = this.selectedMode;
                this.els.modeSelector.addEventListener("change", (e) => {
                    this.selectedMode = e.detail;
                });
                D2._currentParent.appendChild(this.els.modeSelector);

                let add = D2.IconButton("plus", t`Add`, "lumen-button primary");
                add.addEventListener("click", () => {
                    this.addGoal(input);
                });
            });
        });

        this.updatePickers();
        return el;
    }

    updatePickers() {
        for (let button of this.els.typeButtons.children) {
            button.classList.toggle("active", button.typeKey == this.selectedType.Key);
        }
        // medals and badges don't care about mode
        this.els.modeSelector.toggleAttribute("disabled", !this.selectedType.Per_Mode);
    }

    // covers the whole goals panel while a request runs, so it's clear something is happening
    setLoading(loading) {
        if (!this.els.loading) {
            let panel = this.el.closest(".panel");
            panel.classList.add("goals-panel");

            this.els.loading = D2.Div("goals-loading", () => {
            });
            this.els.loading.innerHTML = loader;
            panel.appendChild(this.els.loading);
        }
        this.els.loading.classList.toggle("visible", loading);
    }

    async addGoal(input) {
        if (input.value == "") return;
        if (this.adding) return;

        this.adding = true;
        this.setLoading(true);

        let response = null;
        try {
            response = await DoRequest("POST", "/api/profiles/goals/add", {
                "type": this.selectedType.Key,
                "value": input.value,
                "gamemode": this.selectedMode
            });
        } finally {
            this.adding = false;
            this.setLoading(false);
        }

        if (!response.success) {
            PushToast({theme: "error", content: response.message});
            return;
        }

        input.value = "";
        this.goals = response.content;
        this.renderList();
    }

    confirmDelete(goal) {
        let type = this.getType(goal.Type);
        let goalValue = this.format(goal.Value);
        let typeName = type.Name;
        let modal = new Modal(t`Delete this goal?`, t`Your ${goalValue} ${typeName} goal will be gone for good.`, [
            new ModalButton(t`Delete`, async () => {
                modal.close();
                await this.deleteGoal(goal);
            }),
            new ModalButton(t`Cancel`, () => {
                modal.close();
            })
        ], new ModalIcon("alert-triangle", "#ff623e"));
    }

    async deleteGoal(goal) {
        let response = await DoRequest("POST", "/api/profiles/goals/" + goal.ID + "/delete");

        if (!response.success) {
            PushToast({theme: "error", content: response.message});
            return;
        }

        this.goals = response.content;
        this.renderList();
    }
}
