import { D2, DoRequest, DoRequestWithLoader } from "tirian";
import { Overlay, PushToast } from "tirian/ui";
import { MedalData } from "./MedalData.js";
import "../Elements/AdvancedCodeField.js";

const GAMEMODES = ["osu", "taiko", "catch", "mania"];

// only for people with medal.edit
export class MedalEditor {
    // called when there's something new to show
    onChange = null;
    unsaved = document.getElementById("unsaved-medals");

    constructor(onChange) {
        this.onChange = onChange;
        document.getElementById("medal-edit-button").addEventListener("click", () => {
            this.Open(MedalData.Current);
        });
    }

    async Open(medal) {
        // from the database and not the page, saving without them would remove them
        const packs = await DoRequest("GET", `/api/medals/${medal.Medal_ID}/packs`);

        const inputs = {};
        let save, preview, close;
        const panel = D2.Div("panel", () => {
            D2.Text("h1", "Edit " + medal.Name);
            D2.Div("divider");
            D2.Div("inputs", () => {
                inputs.Solution = this.Field("Solution", () => {
                    const field = D2.Custom("advanced-code-field");
                    field.value = medal.Solution ?? "";
                    return field;
                });
                D2.Div("row", () => {
                    inputs.Video_URL = this.TextField("Video URL", "text", medal.Video_URL);
                    inputs.Mods = this.TextField("Mods", "text", medal.Mods);
                    D2.Div("", () => {
                        inputs.Supports_Lazer = D2.Checkbox("Supports Lazer", medal.Supports_Lazer == 1).input;
                        inputs.Supports_Stable = D2.Checkbox("Supports Stable", medal.Supports_Stable == 1).input;
                        inputs.Is_Restricted = D2.Checkbox("Restrict Beatmaps", medal.Is_Restricted == 1).input;
                        inputs.Is_Restricted.parentElement.style.marginTop = "10px";
                    });
                });
                D2.Div("row", () => {
                    inputs.Date_Released = this.DateField("Date Released", medal.Date_Released);
                    inputs.First_Achieved_Date = this.DateField("First Achieved", medal.First_Achieved_Date);
                    inputs.First_Achieved_User_ID = this.TextField("First Achieved By", "number", medal.First_Achieved_User_ID);
                });
                D2.Text("h2", "Packs");
                D2.Div("row", () => {
                    for (const gamemode of GAMEMODES) {
                        const pack = packs.content.find((item) => item.Gamemode === gamemode);
                        inputs["Pack_" + gamemode] = this.TextField("Pack " + gamemode, "text", pack?.Pack_ID);
                    }
                });
            });
            D2.Div("button-row", () => {
                close = D2.Button("Close without saving", "warning");
                preview = D2.Button("Preview Changes");
                save = D2.Button("Save Changes", "cta");
            });
        });
        const overlay = new Overlay(panel);
        overlay.allowclickoff = false;

        close.addEventListener("click", () => {
            overlay.remove();
        });
        preview.addEventListener("click", () => {
            overlay.remove();
            medal.Unsaved = true;
            this.Apply(medal, this.Values(inputs));
        });
        save.addEventListener("click", async () => {
            const values = this.Values(inputs);
            const resp = await DoRequestWithLoader("POST", `/api/medals/${medal.Medal_ID}/save`, values,
                "If this is taking a while, you've probably added a new beatmap pack. This could take 1-5 minutes!");
            if (!resp.success) {
                return;
            }
            overlay.remove();
            PushToast({ theme: "success", content: "Saved " + medal.Name });
            medal.Unsaved = false;
            this.Apply(medal, values);
        });
    }

    Field(label, create) {
        let input;
        D2.Div("", () => {
            D2.Text("h3", label);
            input = create();
        });
        return input;
    }

    TextField(label, type, value) {
        return this.Field(label, () => D2.Input(label, type, value ?? ""));
    }

    DateField(label, value) {
        const input = this.TextField(label, "datetime-local", (value ?? "").replace(" ", "T"));
        input.step = 1;
        return input;
    }

    // null for empty ones, checkboxes are 0 or 1
    Values(inputs) {
        const values = {};
        for (const key in inputs) {
            const input = inputs[key];
            if (input.type === "checkbox") {
                values[key] = Number(input.checked);
            } else if (input.value === "") {
                values[key] = null;
            } else if (input.type === "datetime-local") {
                values[key] = input.value.replace("T", " ");
            } else {
                // solutions are saved with windows line endings, the code field gives back unix ones
                values[key] = input.value.replace(/\r?\n/g, "\r\n");
            }
        }
        return values;
    }

    Apply(medal, values) {
        const packs = [];
        for (const key in values) {
            if (key.startsWith("Pack_")) {
                if (values[key] !== null) {
                    packs.push(values[key]);
                }
                continue;
            }
            // the translation was for the old text, show the edit instead
            if (key === "Solution" && values[key] !== medal.Solution) {
                medal.Solution_Translated = null;
            }
            medal[key] = values[key];
        }
        medal.Packs = null;
        if (packs.length > 0) {
            medal.Packs = packs.join(",");
        }

        this.ShowUnsaved();
        this.onChange(medal);
    }

    ShowUnsaved() {
        const names = MedalData.Medals.filter((medal) => medal.Unsaved).map((medal) => medal.Name);
        this.unsaved.classList.toggle("hidden", names.length === 0);
        this.unsaved.innerText = "!! You have unsaved medals! : " + names.join(", ");
    }
}
