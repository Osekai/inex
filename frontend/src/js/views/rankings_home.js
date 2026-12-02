import "../../css/views/rankings_home.css";
import {columnTypes, types, getCategoryLabel, getTypeName} from "./rankings/RankingsUtils";
import {D2} from "../utils/d2";
import {DoRequest} from "../utils/requests";
import {PushToast} from "../ui/toasts";
import {t} from "@lingui/core/macro";

let categoryIcons = {
    "Medals": "hexagon",
    "Mappers": "pencil",
    "Badges": "award"
}

let cats = [];
for(var key in types) {
    if(cats.indexOf(types[key].category) == -1) cats.push(types[key].category);
}

for(let cat of cats) {
    let panel = D2.Div("category-panel", () => {
        D2.Div("", () => {
            D2.Icon(categoryIcons[cat] ?? "circle")
            D2.Text("h1", getCategoryLabel(cat))
        })
        D2.Div("buttongrid", () => {
            for(var key in types) {
                if(types[key].category == cat) {
                    D2.CustomPlus("a", "buttonpanel", {"href": "/rankings/"+key}, () => [
                        D2.Text("p", getTypeName(key)),
                        D2.Icon(types[key].icon ?? "circle")
                    ])
                }
            }
        })
    })
    document.getElementById("rankings-home-panels").appendChild(panel);
}

document.getElementById("add_addbutton").addEventListener("click", async () => {
    let addpanel = document.getElementById("addpanel");
    addpanel.classList.add("loading");

    console.log("gay?");
    let id = document.getElementById("add_userid").value;
    let resp = await DoRequest("POST", "/api/rankings/add", {
        id: id
    });

    if(resp.success == false) {
        PushToast({"theme": "warning", "content": resp.message});
    }
    else {
        PushToast({"theme": "success", "content": t`Added user to ranking`});
    }

    addpanel.classList.remove("loading");
})