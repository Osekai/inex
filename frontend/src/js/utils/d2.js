import {getMousePosition} from "./mouse";
import {IconButton} from "./dom";
import {t} from "@lingui/core/macro";
import {timeAgo, timeAgoApprox, timeAgoLarge} from "./timeago";

export class D2 {
    static _currentParent = null;

    static _appendChildren(parent, children) {
        if (typeof children === "function") {
            const prevParent = D2._currentParent;
            D2._currentParent = parent;
            const ret = children(parent);
            if (ret instanceof Node) {
                parent.appendChild(ret);
            } else if (Array.isArray(ret)) {
                for (const child of ret) {
                    if (child instanceof Node) parent.appendChild(child);
                }
            }
            D2._currentParent = prevParent;
        } else if (Array.isArray(children)) {
            for (const child of children) {
                D2._appendChildren(parent, child);
            }
        } else if (children instanceof Node) {
            parent.appendChild(children);
        } else if (typeof children === "string" || typeof children === "number") {
            parent.appendChild(document.createTextNode(children));
        }
    }


    static _createElement(tag, className = "", children) {
        const el = document.createElement(tag);
        if (className) el.className = className;
        D2._appendChildren(el, children);
        if (D2._currentParent) {
            D2._currentParent.appendChild(el);
        }
        return el;
    }

    static Div(className, children) {
        return D2._createElement("div", className, children);
    }

    static DivLink(link, className, children) {
        var el = D2._createElement("a", className, children);
        el.href = link;
        return el;
    }

    static Image(className, src, children, alt = "", lazyload = false) {
        const img = D2._createElement("img", className, children);
        // an unset src would request "undefined" relative to the current page
        if (src) {
            if (lazyload) {
                img.setAttribute("data-src", src);
                img.classList.add("lazy");
            } else {
                img.src = src;
            }
        }
        img.alt = alt;
        return img;
    }
    static LazyImage(className, src, baseSrc, children) {
        const img = D2._createElement("img", className, children);
        img.setAttribute("data-src", src);
        img.src = baseSrc;
        img.classList.add("lazy");
        return img;
    }

    static Icon(name, children) {
        const icon = D2._createElement("i", `icon ${name}`, children);
        icon.setAttribute("data-lucide", name);
        return icon;
    }

    static Custom(tag, className, children) {
        return D2._createElement(tag, className, children);
    }

    static CustomPlus(tag, className, attr, children) {
        var el = D2._createElement(tag, className, children);
        if (attr) {
            for (let key in attr) {
                el.setAttribute(key, attr[key]);
                if(key == "innerText") {
                    el.innerText = attr[key];
                }
            }
        }
        return el;
    }

    static Text(tag, text = "", className = "") {
        const el = document.createElement(tag);
        el.innerText = text;
        if (className) el.className = className;
        if (D2._currentParent) D2._currentParent.appendChild(el);
        return el;
    }
    static StyledText(tag, text, className = "") {
        const el = document.createElement(tag);
        el.innerHTML = text;
        if (className) el.className = className;
        if (D2._currentParent) D2._currentParent.appendChild(el);
        return el;
    }

    // translated text with <0>text</0> and <0/> tags, same as tr() in php
    // each tag is either an element to put there or a tag name to wrap the text in
    static TaggedText(tag, message, tags = [], className = "") {
        const el = document.createElement(tag);
        D2.FillTagged(el, message, tags);
        if (className) el.className = className;
        if (D2._currentParent) D2._currentParent.appendChild(el);
        return el;
    }

    // same as TaggedText, but fills an element that's already on the page
    static FillTagged(el, message, tags = []) {
        el.replaceChildren();
        let last = 0;
        for (const match of message.matchAll(/<(\d+)>(.*?)<\/\1>|<(\d+)\/>/gs)) {
            el.append(message.slice(last, match.index));
            last = match.index + match[0].length;

            let index = match[3];
            if (match[1] !== undefined) {
                index = match[1];
            }
            let child = tags[parseInt(index)];
            if (child === undefined) continue;
            if (typeof child === "string") {
                child = document.createElement(child);
            }

            // <0>text</0> puts the text inside, <0/> drops the element in as is
            if (match[1] !== undefined) {
                child.replaceChildren(match[2]);
            }
            el.append(child);
        }
        el.append(message.slice(last));
    }

    static OTabButton(text, page) {
        const button = D2.Custom("button", "tab");
        button.innerText = text;
        button.setAttribute("otab-button", page);
        return button;
    }

    static OTabPage(className, page, children) {
        const pageEl = D2.Div(className);
        pageEl.setAttribute("otab-name", page);
        if (children) D2._appendChildren(pageEl, children);
        return pageEl;
    }

    static OTabArea(className, name, defaultPage, options, children) {
        const area = D2.Div(className);
        area.setAttribute("otab-no-replace", "");
        area.setAttribute("otab-default", defaultPage);
        area.setAttribute("otab-container", name);
        for (var option of options) {
            area.setAttribute(option, "");
        }
        if (children) D2._appendChildren(area, children);
        return area;
    }

    static AntheraIcon(icon) {
        const i = document.createElement("i");
        i.setAttribute("anthera-icon", icon);
        if (D2._currentParent) D2._currentParent.appendChild(i);
        return i;
    }

    static SimpleIcon(icon) {
        const i = document.createElement("i");
        i.setAttribute("simple-icon", icon);
        if (D2._currentParent) D2._currentParent.appendChild(i);
        return i;
    }

    static BaseIcon(icon) {
        const i = document.createElement("i");
        i.classList.add(icon);
        if (D2._currentParent) D2._currentParent.appendChild(i);
        return i;
    }

    static Button(text, type = "", cb) {
        let button = D2._interactableBase(text, type, "button");
        if (cb) button.addEventListener("click", cb);
        return button;
    }

    static IconButton(icon, text, type = "", buttonType = "button icon-button") {
        const button = D2._interactableBase("", type, buttonType);
        const iconEl = D2.LucideIcon(icon);
        button.appendChild(iconEl);
        if (text !== "") {
            const textEl = D2.Text("p", text);
            button.appendChild(textEl)
        }
        return button;
    }

    static Input(placeholder = "", type = "text", value = "") {
        const input = document.createElement("input");
        input.className = "input " + type;
        input.placeholder = placeholder;
        input.value = value;
        input.type = type;
        if (D2._currentParent) D2._currentParent.appendChild(input);
        return input;
    }

    static TextArea(placeholder, rows = 2, value = "") {
        const textarea = document.createElement("textarea");
        textarea.className = "input";
        textarea.placeholder = placeholder;
        textarea.value = value;
        textarea.rows = rows;
        if (D2._currentParent) D2._currentParent.appendChild(textarea);
        return textarea;
    }

    static InputWaiter(placeholder, type = "", value = "", doneCallback = () => {
    }, hitCallback = () => {
    }) {
        const el = document.createElement("input-waiter");
        el.placeholder = placeholder;
        el.value = value;
        el.input.value = value;
        el.doneCallback = doneCallback;
        el.hitCallback = hitCallback;
        if (D2._currentParent) D2._currentParent.appendChild(el);
        return el;
    }

    static LucideIcon(icon) {
        const i = document.createElement("i");
        i.setAttribute("data-lucide", icon);
        if (D2._currentParent) D2._currentParent.appendChild(i);
        return i;
    }

    static _interactableBase(text, type = "", baseType, tag = "button") {
        const el = document.createElement(tag);
        el.className = `${baseType} ${type}`.trim();

        if (typeof text === "string") {
            el.innerText = text;
        } else {
            el.innerText = "";
            el.appendChild(text);
        }

        if (D2._currentParent) D2._currentParent.appendChild(el);
        return el;
    }

    static Wrap(el) {
        return el;
    }


    static LimitedInput(label, type, limit) {
        var outer = D2.Div("input-limited");
        var input = D2.Input(label, type);
        input.classList.add("slideinput");
        var limitCounter = D2.Text("p", "/" + limit);
        var limitCounterBig = D2.Text("span", "");
        limitCounter.prepend(limitCounterBig);

        outer.appendChild(input);
        outer.appendChild(limitCounter);

        input.addEventListener("input", () => {
            const length = input.value.length;
            limitCounterBig.textContent = length;

            if (length > limit) {
                input.classList.add("invalid");
                input.setCustomValidity(`Input cannot exceed ${limit} characters`);
            } else {
                input.classList.remove("invalid");
                input.setCustomValidity(""); // clear error
            }
        });

        limitCounterBig.textContent = input.value.length;

        return {
            el: outer, input
        };
    }

    static BaseButton(text, className, children = null) {
        const button = document.createElement("button");
        button.className = className;
        button.innerText = text;
        if (D2._currentParent) D2._currentParent.appendChild(button);
        if (children) D2._appendChildren(button, children);
        return button;
    }

    // searchable-dropdown wrapper, .value works like a select's. options are [{name, value}]
    static Dropdown(options, value, searchable = false, onChange = null) {
        let dropdown = document.createElement("searchable-dropdown");
        dropdown.searchable = searchable;

        let index = 0;
        for (let i = 0; i < options.length; i++) {
            if (options[i].value == value) index = i;
        }
        dropdown.value = options[index]?.value ?? "";

        dropdown.create(options, "name", index, null, (item) => {
            // create() fires this for the default too, same check as the banner enum input
            if (item.value == dropdown.value) return;
            dropdown.value = item.value;
            if (onChange != null) onChange(item.value);
        });
        // create always shows the first item, show the real selection
        dropdown.querySelector(".dropdown").innerText = options[index]?.name ?? "";

        if (D2._currentParent) D2._currentParent.appendChild(dropdown);
        return dropdown;
    }

    static Copied() {
        const {x, y} = getMousePosition();

        const el = D2.Div("copied-popup", () => {
            D2.Text("p", t`copied!`);
        });

        el.style.position = "fixed";
        el.style.left = `${x}px`;
        el.style.top = `${y}px`;

        setTimeout(() => {
            el.remove();
        }, 2000)

        return el;
    }


    static IconPicker() {
        const picker = document.createElement("icon-picker");
        if (D2._currentParent) D2._currentParent.appendChild(picker);
        return picker;
    }

    static IconOnlyButton(icon, type = "", buttonType = "button icon-button only-icon-button") {
        return D2.IconButton(icon, "", type, buttonType);
    }

    static Fieldset(className = "", children) {
        const el = document.createElement("fieldset");
        if (className) el.className = className;
        D2._appendChildren(el, children);
        if (D2._currentParent) D2._currentParent.appendChild(el);
        return el;
    }

    static Label(forId = "", children) {
        const el = document.createElement("label");
        if (forId) el.htmlFor = forId;
        D2._appendChildren(el, children);
        if (D2._currentParent) D2._currentParent.appendChild(el);
        return el;
    }

    static Link(text, className = "", link = "") {
        const el = document.createElement("a");
        el.innerText = text;
        if (className) el.className = className;
        if (D2._currentParent) D2._currentParent.appendChild(el);
        el.href = link;
        return el;
    }

    // plain text with any urls in it turned into links, no html allowed through
    static LinkedText(tag, text = "", className = "") {
        const el = document.createElement(tag);
        if (className) el.className = className;
        let last = 0;
        for (const match of text.matchAll(/https?:\/\/[^\s<>"]+/g)) {
            let url = match[0];
            // trailing punctuation is almost always the sentence, not the link
            while (/[.,;:!?)\]]$/.test(url)) {
                if (url.endsWith(")") && url.split("(").length > url.split(")").length - 1) break;
                url = url.slice(0, -1);
            }
            el.append(text.slice(last, match.index));
            const link = document.createElement("a");
            link.href = url;
            link.target = "_blank";
            link.rel = "noopener";
            link.innerText = url;
            el.append(link);
            last = match.index + url.length;
        }
        el.append(text.slice(last));
        if (D2._currentParent) D2._currentParent.appendChild(el);
        return el;
    }

    static Loader(small = true) {
        const el = document.createElement("div");
        el.classList.add("loader");
        el.innerHTML = window.be[(small === true ? "loaderSmall" : "loader")];
        if (D2._currentParent) D2._currentParent.appendChild(el);
        return el;
    }


    static LoaderArea() {
        return D2.Div("loader-container", () => {
            D2.Loader(true);
            D2.Text("p", t`Loading...`);
        })
    }

    static _toDate(time) {
        if (time instanceof Date) {
            return time;
        }
        return new Date(time);
    }

    // mode: "default", "approx" ("in around 2 hours") or "large" ("4 years 2 months ago")
    static TimeRelative(time, settings = {}) {
        const date = D2._toDate(time);

        if (settings.mode === "approx") {
            return timeAgoApprox(date);
        }
        if (settings.mode === "large") {
            return timeAgoLarge(date);
        }
        return timeAgo(date);
    }

    // uses the visitor's regional format
    // time: "none", "minutes" or "seconds" - style: "numeric" (22/08/2012) or "short" (22 Aug 2012)
    static TimeFull(time, settings = {}) {
        const date = D2._toDate(time);
        const options = {};

        if (settings.style === "short") {
            options.day = "numeric";
            options.month = "short";
            options.year = "numeric";
        } else {
            options.day = "2-digit";
            options.month = "2-digit";
            options.year = "numeric";
        }

        if (settings.time === "minutes" || settings.time === "seconds") {
            options.hour = "2-digit";
            options.minute = "2-digit";
        }
        if (settings.time === "seconds") {
            options.second = "2-digit";
        }

        return date.toLocaleString(undefined, options);
    }

    static MedalIcon(src, fancy = false, image = false) {
        const el = document.createElement("medal-icon");
        // fancy and image go first, otherwise the icon loads twice
        if (fancy) el.setAttribute("fancy", "true");
        if (image) el.setAttribute("image", "true");
        el.setAttribute("src", src);
        if (D2._currentParent) D2._currentParent.appendChild(el);
        return el;
    }
}
