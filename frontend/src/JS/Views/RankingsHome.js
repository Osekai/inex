import { t } from "@lingui/core/macro";
import { D2, DoRequest, Icons, View } from "tirian";
import { PushToast } from "tirian/ui";
import { groupBy } from "tirian/utils";
import { GetCategoryLabel, GetTypeName, RankingTypes } from "../Rankings/RankingTypes.js";
import "tirian/icons/lucide-thin.css";
import "../../Css/Views/RankingsHome.css";

const CATEGORY_ICONS = {
    "Medals": "hexagon",
    "Mappers": "pencil",
    "Badges": "award"
};

export default class RankingsHome extends View {
    panel = document.getElementById("addpanel");
    input = document.getElementById("add_userid");

    async init() {
        this.ShowCategories();
        document.getElementById("add_addbutton").addEventListener("click", () => {
            this.AddUser();
        });
    }

    ShowCategories() {
        const categories = groupBy(Object.keys(RankingTypes), (key) => RankingTypes[key].category);
        for (const [category, keys] of categories) {
            document.getElementById("rankings-home-panels").appendChild(D2.Div("category-panel", () => {
                D2.Div("", () => {
                    D2.IconExt(CATEGORY_ICONS[category] ?? "circle", Icons.Lucide_Thin);
                    D2.Text("h1", GetCategoryLabel(category));
                });
                D2.Div("buttongrid", () => {
                    for (const key of keys) {
                        D2.CustomPlus("a", "buttonpanel", {"href": "/rankings/" + key}, () => {
                            D2.Text("p", GetTypeName(key));
                            D2.IconExt(RankingTypes[key].icon, Icons.Lucide_Thin);
                        });
                    }
                });
            }));
        }
    }

    async AddUser() {
        this.panel.classList.add("loading");
        try {
            const response = await DoRequest("POST", "/api/rankings/add", {
                id: this.input.value
            });
            if (response.success === true) {
                PushToast({"theme": "success", "content": t`Added user to ranking`});
            } else {
                PushToast({"theme": "warning", "content": response.message});
            }
        } finally {
            this.panel.classList.remove("loading");
        }
    }
}
