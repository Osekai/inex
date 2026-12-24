// ported from anthera (frontend/src/js/views/me_edit/inputs/enum.js)

import {Input} from "../input.js";
import {D2} from "tirian";

export class Enum extends Input {
    constructor(data, cb) {
        super();
        var dropdown = document.createElement("searchable-dropdown");
        var defaultNum = 0;
        for (var i of data.values) {
            if (i.key !== data.default) {
                defaultNum++;
            } else {
                break;
            }
        }

        var last = data.default;
        dropdown.searchable = false;
        dropdown.create(data.values, "name", defaultNum, null, (item) => {
            this.value = item.key;
            if(item.key !== last) {
                cb(this.value);
                last = item.key;
            }
        });

        this.el = D2.Div("input-with-text slide", () => {
            D2.Text("p", data.name);
            return dropdown;
        });
    }
}
