import { t } from "@lingui/core/macro";
import { D2, DoRequestCache, PaginationEl, View } from "tirian";
import { getParam, getSections, groupBy, insertParam, removeParam, Timings } from "tirian/utils";
import { RankingColumns } from "../Rankings/RankingColumns.js";
import {
    GetCategoryLabel,
    GetOptionLabel,
    GetSearchableLabel,
    GetTypeName,
    RankingTypes
} from "../Rankings/RankingTypes.js";
import { CurrentUser } from "../Utils/User.js";
import "../../Css/Views/Rankings.css";

const LIMIT = 50;

function AutoParam(key, val, def = "") {
    if (val === def || val === "" || val === null || val === undefined) {
        removeParam(key);
    } else {
        insertParam(key, val);
    }
}

export default class Rankings extends View {
    table = document.getElementById("ranking-table-area");
    searchBar = document.getElementById("search-bar");
    // the one above the table and the one below, they follow each other
    paginations = document.querySelectorAll("pagination-el");

    key = getSections("/rankings/{ranking}").ranking;
    ranking = RankingTypes[this.key];
    options = {};
    loading = false;

    async init() {
        this.options.query = getParam("q", "");
        this.searchBar.value = this.options.query;

        this.ShowPages();
        this.InitOptions();
        this.InitSearch();
        await this.InitPagination();

        AutoParam("q", this.searchBar.value.trim());
        AutoParam("col", this.options.queryColumn, this.ranking.searchable[0]);
    }

    // links to all the other rankings
    ShowPages() {
        const pages = document.getElementById("pages");
        const categories = groupBy(Object.keys(RankingTypes), (key) => RankingTypes[key].category);
        for (const [category, keys] of categories) {
            const name = category.toLowerCase().replaceAll(" ", "-");
            pages.appendChild(D2.CustomPlus("div", "test", {"otab-name": name}, () => {
                D2.Text("p", GetCategoryLabel(category));
                for (const key of keys) {
                    const link = D2.CustomPlus("a", "", {"href": "/rankings/" + key, "page-button": key}, () => {
                        D2.Text("span", GetTypeName(key));
                    });
                    link.classList.toggle("active", key === this.key);
                }
            }));
        }

        document.getElementById("pages-toggle-text").innerText = GetCategoryLabel(this.ranking.category) + " / " + GetTypeName(this.key);
        document.getElementById("pages-toggle").addEventListener("click", () => {
            document.getElementById("categories-outer").classList.toggle("pages-open");
        });
    }

    InitOptions() {
        const area = document.getElementById("ranking-options-area");
        for (const key in this.ranking.options) {
            const option = this.ranking.options[key];
            const defaultValue = Object.keys(option.options)[0];

            this.options[key] = defaultValue;
            const urlValue = getParam(key, "");
            if (Object.hasOwn(option.options, urlValue)) {
                this.options[key] = urlValue;
            }
            area.appendChild(this.CreateToggle(key, option, defaultValue));
        }
    }

    CreateToggle(key, option, defaultValue) {
        return D2.Div("option-group", () => {
            for (const value in option.options) {
                const id = "opt-" + key + "-" + value;
                const input = D2.CustomPlus("input", "", {type: "radio", name: key, value: value, id: id});
                input.checked = value === this.options[key];
                input.addEventListener("change", () => {
                    this.options[key] = value;
                    AutoParam(key, value, defaultValue);
                    this.LoadPage(0, false);
                });
                D2.Label(id, GetOptionLabel(value));
            }
        });
    }

    InitSearch() {
        const columns = this.ranking.searchable;
        this.options.queryColumn = columns[0];
        const urlColumn = getParam("col", null);
        if (columns.includes(urlColumn)) {
            this.options.queryColumn = urlColumn;
        }

        document.getElementById("searchtype-dropdown").create(
            columns.map((column) => ({Name: GetSearchableLabel(column), Key: column})),
            "Name",
            columns.indexOf(this.options.queryColumn),
            "",
            (item) => {
                // it runs for the default one too
                if (item.Key === this.options.queryColumn) {
                    return;
                }
                this.options.queryColumn = item.Key;
                AutoParam("col", item.Key, columns[0]);
                this.LoadPage(0, false);
            }
        );

        this.searchBar.addEventListener("keydown", (e) => {
            if (e.key === "Enter") {
                this.options.query = this.searchBar.value.trim();
                AutoParam("q", this.options.query);
                this.LoadPage(0, false);
            }
        });
    }

    async InitPagination() {
        PaginationEl.strings.previous = t`Previous page`;
        PaginationEl.strings.next = t`Next page`;
        for (const pagination of this.paginations) {
            pagination.addEventListener("page", (e) => {
                this.LoadPage(e.page);
            });
            pagination.perPage = LIMIT;
        }

        const response = await this.FetchPage(0);
        const max = response?.content?.max || 0;
        if (max === 0) {
            await this.LoadPage(0, false);
            return;
        }
        // sends the page event, so this loads the first one
        this.paginations[0].initialize(LIMIT, max);
    }

    async FetchPage(page) {
        if (this.options.query === "") {
            this.options.query = null;
        }
        return await DoRequestCache("POST", "/api/rankings/get", {
            offset: page * LIMIT,
            type: this.key,
            options: this.options
        }, 5);
    }

    // some options can need a login
    NeedsLogin() {
        if (CurrentUser() !== null) {
            return false;
        }
        for (const key in this.ranking.options) {
            if (this.ranking.options[key].options[this.options[key]].requiresLogin === true) {
                return true;
            }
        }
        return false;
    }

    async LoadPage(page = 0, fromPagination = true) {
        if (this.loading) {
            return;
        }
        if (this.NeedsLogin()) {
            this.ShowLoginRequired();
            return;
        }

        this.loading = true;
        try {
            await this.ShowPage(page, fromPagination);
        } finally {
            this.loading = false;
        }
    }

    async ShowPage(page, fromPagination) {
        this.table.replaceChildren(D2.Div("ranking-loader", () => {
            D2.Loader(false);
        }));

        const response = await this.FetchPage(page);
        if (!response?.content?.data) {
            return;
        }

        // a new search or option starts over, the url would still ask for the old page
        if (!fromPagination) {
            insertParam("ranking", page + 1);
        }

        const data = response.content.data;
        if (data.length === 0) {
            if (page === 0) {
                this.paginations[0].setTotal(0);
            }
            this.table.replaceChildren(D2.Div("ranking-empty", () => {
                D2.Text("p", t`No results found`);
            }));
            return;
        }

        const timing = new Timings("RenderRanking");
        this.table.replaceChildren(this.CreateTable(data));
        timing.End();

        this.paginations[0].setTotal(response.content.max);
        if (!fromPagination) {
            this.paginations[0].setPage(page);
        }
    }

    ShowLoginRequired() {
        this.table.replaceChildren(D2.Div("ranking-log-in", () => {
            D2.Text("p", t`You need to log in to view this ranking!`);
            D2.Link(t`Log In`, "button cta", "/login");
        }));
    }

    CreateTable(data) {
        return D2.Custom("table", "ranking-table", () => {
            D2.Custom("thead", "", () => {
                D2.Custom("tr", "", () => {
                    for (const column of this.ranking.columns) {
                        D2.Text("th", this.GetColumnLabel(column, data[0]));
                    }
                });
            });
            D2.Custom("tbody", "", () => {
                for (const item of data) {
                    D2.Custom("tr", "", () => {
                        for (const column of this.ranking.columns) {
                            this.CreateCell(column, item);
                        }
                    });
                }
            });
        });
    }

    GetColumnLabel(column, firstItem) {
        const label = column.data(firstItem, this.options).label;
        if (label) {
            return label;
        }

        const labels = {
            user: t`User`,
            text: t`Text`,
            medal: t`Medal`,
            scoreGraph: t`Graph`
        };
        return labels[column.type] ?? t`Column`;
    }

    CreateCell(column, item) {
        const data = column.data(item, this.options);
        const cell = D2.Custom("td", "", () => {
            RankingColumns[column.type](data);
        });
        if (column.fill === true) {
            cell.classList.add("fill");
        }

        // the header row is hidden on mobile, so text columns show their label inline instead
        if (column.type === "text" || column.type === "text-short") {
            const label = (data.label ?? "").trim();
            if (label !== "" && !String(data.content).toLowerCase().includes(label.toLowerCase())) {
                cell.dataset.label = label;
            }
        }
    }
}
