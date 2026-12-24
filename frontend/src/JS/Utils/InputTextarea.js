import {D2} from "tirian";
import "../Elements/AdvancedCodeField.js";

// the old utils/dom InputTextarea, only the "code" kind the archive uses
export function InputTextarea(text, type = "code", content = "") {
    let input;
    let container = D2.Div("", () => {
        D2.Text("h3", text);
        input = D2.Custom("advanced-code-field");
        input.value = content;
    });
    return {
        element: container,
        value: () => {
            return input.value;
        }
    };
}
