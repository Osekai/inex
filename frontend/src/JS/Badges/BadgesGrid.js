import { plural, t } from "@lingui/core/macro";
import { D2 } from "tirian";
import { debounce, UTCify } from "tirian/utils";

const BUFFER = 5;
const TOP_BUFFER = 6;

export const DISPLAY_TYPES = {
    normal: { icon: "layout-grid", supposedHeight: 180, name: () => t`Normal` },
    compact: { icon: "grid-3x3", supposedHeight: 50, name: () => t`Compact` },
};

// only the rows on screen are in the page, there are thousands of badges
export class BadgesGrid {
    grid = document.getElementById("grid");
    spacer = document.getElementById("spacer");
    onSelect = null;

    // null while they're loading
    items = null;
    cleanedItems = [];
    listDirty = true;

    sorting = "date_achieved";
    dir = "desc";
    searchText = "";
    displayType = "normal";
    current = null;

    // null when they have to be measured again
    rowHeight = null;
    itemsPerRow = null;
    lastStartIdx = -1;
    lastEndIdx = -1;
    scrollQueued = false;

    // badge elements are built once and reused while scrolling
    elements = new Map();

    constructor(onSelect, signal) {
        this.onSelect = onSelect;

        window.addEventListener("scroll", () => {
            if (this.scrollQueued) {
                return;
            }
            this.scrollQueued = true;
            requestAnimationFrame(() => {
                this.scrollQueued = false;
                this.Render();
            });
        }, { passive: true, signal });

        window.addEventListener("resize", debounce(() => {
            // column count can change, so remeasure
            this.rowHeight = null;
            this.itemsPerRow = null;
            this.Render();
        }, 50), { signal });
    }

    SetItems(items) {
        this.items = items;
        this.listDirty = true;
        this.Render();
    }

    SetSorting(sorting, dir) {
        this.sorting = sorting;
        this.dir = dir;
        this.listDirty = true;
        this.Render();
    }

    SetSearch(text) {
        this.searchText = text;
        this.listDirty = true;
        this.Render();
    }

    SetDisplayType(type) {
        this.displayType = type;
        this.rowHeight = null;
        this.itemsPerRow = null;
        this.elements.clear();
        this.lastStartIdx = -1;
        this.grid.replaceChildren();
        this.Render();
    }

    // null when no badge is open
    SetActive(badge) {
        this.current = badge;
        for (const element of this.grid.querySelectorAll(".badges__badge.active")) {
            element.classList.remove("active");
        }
        if (this.elements.has(badge)) {
            this.elements.get(badge).classList.add("active");
        }
    }

    // measures the real row pitch (height + gap) and how many items fit per row
    MeasureRows() {
        const children = this.grid.children;
        if (children.length === 0) {
            return false;
        }

        const firstTop = children[0].offsetTop;
        let itemsPerRow = 0;
        let rowPitch = null;
        for (const child of children) {
            if (child.offsetTop === firstTop) {
                itemsPerRow++;
            } else {
                rowPitch = child.offsetTop - firstTop;
                break;
            }
        }

        // only one row rendered, fall back to height + gap
        if (rowPitch === null) {
            const gap = parseFloat(getComputedStyle(this.grid).rowGap) || 0;
            rowPitch = children[0].offsetHeight + gap;
        }

        const changed = rowPitch !== this.rowHeight || itemsPerRow !== this.itemsPerRow;
        this.rowHeight = rowPitch;
        this.itemsPerRow = itemsPerRow;
        return changed;
    }

    Compare(a, b) {
        if (this.sorting === "date_achieved") {
            if (a.First_Date_Awarded == null || b.First_Date_Awarded == null) {
                return 1;
            }
            const dateA = Date.parse(a.First_Date_Awarded.replace(" ", "T"));
            const dateB = Date.parse(b.First_Date_Awarded.replace(" ", "T"));
            return dateA - dateB;
        }
        if (this.sorting === "name") {
            return a.Name.localeCompare(b.Name);
        }
        if (this.sorting === "player_count") {
            return a.Users.length - b.Users.length;
        }
        return 0;
    }

    // sort + filter, only when sort/dir/search/items actually change
    RebuildList() {
        this.items.sort((a, b) => {
            if (this.dir === "desc") {
                return this.Compare(b, a);
            }
            return this.Compare(a, b);
        });

        this.cleanedItems = this.items.filter((item) => {
            if (this.searchText === "") {
                return true;
            }
            return item.Name.toLowerCase().includes(this.searchText) || item.Description.toLowerCase().includes(this.searchText);
        });

        this.listDirty = false;
        // force a dom update
        this.lastStartIdx = -1;
    }

    GetElement(item) {
        if (this.elements.has(item)) {
            return this.elements.get(item);
        }

        const element = D2.Div("badges__badge", () => {
            D2.Image("", item.Image_URL);
            if (this.displayType !== "compact") {
                D2.Text("h1", item.Description);

                const awardedDate = D2.TimeFull(UTCify(item.First_Date_Awarded));
                const playerCount = item.Users.length;
                D2.Div("", () => {
                    D2.Text("h3", t`first awarded ${awardedDate}`);
                    D2.Text("h3", " - " + plural(playerCount, { one: "# player", other: "# players" }));
                });
            }
        });
        element.addEventListener("click", () => {
            this.onSelect(item);
        });

        this.elements.set(item, element);
        return element;
    }

    Render(isRemeasure = false) {
        if (this.items === null) {
            return;
        }
        if (this.listDirty) {
            this.RebuildList();
        }

        for (const type in DISPLAY_TYPES) {
            this.grid.classList.toggle(type, type === this.displayType);
        }

        let rowHeight = this.rowHeight;
        let itemsPerRow = this.itemsPerRow;
        let needsMeasure = false;
        if (rowHeight === null || itemsPerRow === null) {
            needsMeasure = true;
            rowHeight = DISPLAY_TYPES[this.displayType].supposedHeight;
            itemsPerRow = 1;
        }

        // scroll position relative to the top of the grid, not the page
        const spacerTop = this.spacer.getBoundingClientRect().top + window.scrollY;
        const scrollTop = Math.max(0, window.scrollY - spacerTop);

        const totalRows = Math.ceil(this.cleanedItems.length / itemsPerRow);
        this.spacer.style.height = `${totalRows * rowHeight}px`;

        const startRow = Math.max(0, Math.floor(scrollTop / rowHeight) - TOP_BUFFER);
        const visibleRows = Math.ceil(window.innerHeight / rowHeight) + TOP_BUFFER + BUFFER;
        const startIdx = startRow * itemsPerRow;
        const endIdx = Math.min(startIdx + visibleRows * itemsPerRow, this.cleanedItems.length);

        // same range as last time, nothing to do
        if (startIdx === this.lastStartIdx && endIdx === this.lastEndIdx && !needsMeasure) {
            return;
        }
        this.lastStartIdx = startIdx;
        this.lastEndIdx = endIdx;

        const visibleElements = [];
        for (const item of this.cleanedItems.slice(startIdx, endIdx)) {
            const element = this.GetElement(item);
            element.classList.toggle("active", item === this.current);
            visibleElements.push(element);
        }

        this.grid.style.transform = `translateY(${startRow * rowHeight}px)`;
        this.grid.replaceChildren(...visibleElements);

        // only measure when we don't know the numbers yet (first render, resize, display change)
        // remeasuring while scrolling makes the spacer height jump around
        if (needsMeasure && this.MeasureRows() && !isRemeasure) {
            this.lastStartIdx = -1;
            this.Render(true);
        }
    }
}
