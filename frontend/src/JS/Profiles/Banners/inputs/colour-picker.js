// ported from anthera (frontend/src/js/views/me_edit/inputs/colour-picker.js)

import {Input} from "../input.js";
import {D2} from "tirian";
import {ColourPicker as Picker} from "tirian/ui";

export class ColourPicker extends Input {
    constructor(data, cb) {
        super();
        
        const startColour = data.default || "#ffffff";
        
        let swatchBtn, outerHexInput;
        
        let container = null;
        if (data.compact) {
            // just a hex chip filled with the colour, used by the gradient input
            container = D2.Div("colour-picker-input compact", () => {
                outerHexInput = D2.Input("", "text", startColour);
                swatchBtn = D2.CustomPlus("button", "colour-picker-swatch", {type: "button"});
            });
        } else {
            container = D2.Div("colour-picker-input", () => {
                D2.Div("input-with-text slide colour-picker-input-outer", () => {
                    D2.Text("p", data.name);
                    outerHexInput = D2.Input(" ", "text", startColour);
                    swatchBtn = D2.CustomPlus("button", "colour-picker-swatch", {type: "button"});
                });
            });
        }

        const showColour = (colour) => {
            this.value = colour;
            swatchBtn.style.setProperty("--swatch-colour", colour);
            container.style.setProperty("--swatch-colour", colour);
            outerHexInput.value = colour;
        };

        const picker = new Picker(swatchBtn, startColour, (colour) => {
            showColour(colour);
            cb(colour);
        });
        // the site's own look for the hex field in the popup
        picker.hexRow.classList.add("input-with-text", "slide");
        
        showColour(picker.value);
        this.el = container;
        
        outerHexInput.addEventListener("change", () => {
            if (!picker.pick(outerHexInput.value)) {
                outerHexInput.value = this.value;
            }
        });

        // clicking into the hex field opens the picker too, without pulling focus out of it
        outerHexInput.setAttribute("dropdown-button", "");
        outerHexInput.addEventListener("focus", () => {
            picker.open(false);
        });
    }
}
