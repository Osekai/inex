// weblate side of osekai's /translate page, injected into weblate.untone.uk by nginx (sub_filter)
// idea from A-pigeon's "INEX Weblate Translation Locator" userscript
// plain js on purpose, it's served as is and has to survive on someone else's page

(function () {
    "use strict";

    // only inside the /translate iframe
    if (window.parent === window) return;

    // inex is wherever this script came from, so dev and prod both work
    const script = document.currentScript;
    if (script == null) return;
    const inexOrigin = new URL(script.src).origin;

    // everything that depends on weblate's markup is up here, fix these when a weblate update breaks things
    const PATH_PATTERN = /^\/translate\/[^/]+\/[^/]+\/([^/]+)\//;

    function currentLanguage() {
        const match = window.location.pathname.match(PATH_PATTERN);
        if (match == null) return null;
        return match[1];
    }

    // the url only has ?checksum= on permalinks, weblate usually moves between units with ?offset=,
    // but the canonical link always points at the current unit
    function currentChecksum() {
        const canonical = document.querySelector("link[rel=canonical]");
        if (canonical) {
            const checksum = new URL(canonical.href, window.location.href).searchParams.get("checksum");
            if (checksum) return checksum;
        }

        const input = document.getElementById("id_checksum");
        if (input && input.value) return input.value;

        return new URLSearchParams(window.location.search).get("checksum");
    }

    function send(message) {
        message.source = "weblate-bridge";
        message.lang = currentLanguage();
        window.parent.postMessage(message, inexOrigin);
    }

    let button = null;
    let lastChecksum = null;

    function buildButton() {
        const style = document.createElement("style");
        style.textContent = ".osekai-bridge-button{position:fixed;right:16px;bottom:16px;z-index:2147483000;padding:10px 16px;border:none;border-radius:12px;background:#3d63c2;color:#fff;font:600 14px/1.2 system-ui,sans-serif;cursor:pointer;box-shadow:0 4px 14px rgba(0,0,0,.35)}"
            + ".osekai-bridge-button:hover{background:#4b74dc}"
            + ".osekai-bridge-button[disabled]{opacity:.5;cursor:default}";
        document.head.appendChild(style);

        button = document.createElement("button");
        button.className = "osekai-bridge-button";
        button.type = "button";
        button.textContent = "Show on Osekai";
        button.addEventListener("click", function () {
            const checksum = currentChecksum();
            if (checksum == null) return;
            send({type: "unit", checksum: checksum});
        });
        document.body.appendChild(button);
    }

    // weblate can swap units without a full load, so keep the button in step with the url
    function update() {
        if (button == null) return;
        const checksum = currentChecksum();
        button.disabled = checksum == null;

        // so /translate can come back to this string after a reload
        if (checksum !== lastChecksum) {
            lastChecksum = checksum;
            send({type: "current", checksum: checksum, url: window.location.href});
        }
    }

    // linking a weblate account from osekai's settings popup
    // the popup opens /accounts/profile/?osekai_link=<code>, weblate's login redirect can lose the code so it's kept for the tab
    const LINK_PARAM = "osekai_link";
    const PROFILE_PATH = "/accounts/profile/";
    const TOKEN_PATTERN = /wlu_[A-Za-z0-9]+/;

    function linkCode() {
        const fromUrl = new URLSearchParams(window.location.search).get(LINK_PARAM);
        try {
            if (fromUrl) {
                sessionStorage.setItem(LINK_PARAM, fromUrl);
                return fromUrl;
            }
            return sessionStorage.getItem(LINK_PARAM);
        } catch (e) {
            return fromUrl;
        }
    }

    function forgetLinkCode() {
        try {
            sessionStorage.removeItem(LINK_PARAM);
        } catch (e) {
        }
    }

    // api token and username off the profile page, null when logged out (weblate redirects to its login page)
    async function readProfile() {
        const response = await fetch(PROFILE_PATH, {credentials: "same-origin"});
        if (!response.ok) return null;
        if (!new URL(response.url).pathname.startsWith(PROFILE_PATH)) return null;

        const html = await response.text();
        const token = html.match(TOKEN_PATTERN);
        const page = new DOMParser().parseFromString(html, "text/html");
        const usernameInput = page.getElementById("id_username");

        let username = null;
        if (usernameInput && usernameInput.value) {
            username = usernameInput.value;
        }

        let foundToken = null;
        if (token) {
            foundToken = token[0];
        }

        return {token: foundToken, username: username};
    }

    function linkElement(tag, className, text) {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text) element.textContent = text;
        return element;
    }

    function linkAccount(avatar, name, label) {
        const account = linkElement("div", "osekai-link-account");
        const image = linkElement("img", "osekai-link-avatar");
        image.src = avatar;
        image.alt = "";
        image.addEventListener("error", function () {
            image.style.visibility = "hidden";
        });
        account.appendChild(image);
        account.appendChild(linkElement("strong", "", name));
        account.appendChild(linkElement("small", "", label));
        return account;
    }

    function buildLinkUi(code, profile, osekaiUser) {
        const style = document.createElement("style");
        style.textContent = ".osekai-link{position:fixed;inset:0;z-index:2147483001;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(10,12,20,.75);font:14px/1.4 system-ui,sans-serif;color:#fff}"
            + ".osekai-link-card{width:100%;max-width:420px;padding:24px;border-radius:18px;background:#1e2230;box-shadow:0 10px 40px rgba(0,0,0,.5);text-align:center}"
            + ".osekai-link-card h2{margin:0 0 20px;font-size:20px;font-weight:600}"
            + ".osekai-link-accounts{display:flex;align-items:center;justify-content:center;gap:16px;margin-bottom:20px}"
            + ".osekai-link-account{display:flex;flex-direction:column;align-items:center;gap:4px;width:130px;overflow-wrap:anywhere}"
            + ".osekai-link-account small{opacity:.6}"
            + ".osekai-link-avatar{width:72px;height:72px;border-radius:16px;object-fit:cover;background:#2c3142}"
            + ".osekai-link-arrow{font-size:24px;opacity:.6}"
            + ".osekai-link-card p{margin:0 0 20px;opacity:.8}"
            + ".osekai-link-error{color:#ff8a8a;opacity:1!important}"
            + ".osekai-link-buttons{display:flex;gap:10px;justify-content:center}"
            + ".osekai-link-buttons button{padding:10px 18px;border:none;border-radius:12px;font:600 14px/1.2 system-ui,sans-serif;cursor:pointer;background:#2c3142;color:#fff}"
            + ".osekai-link-buttons button.osekai-link-confirm{background:#3d63c2}"
            + ".osekai-link-buttons button:hover{filter:brightness(1.15)}"
            + ".osekai-link-buttons button[disabled]{opacity:.5;cursor:default}";
        document.head.appendChild(style);

        const outer = linkElement("div", "osekai-link");
        const card = linkElement("div", "osekai-link-card");
        outer.appendChild(card);

        card.appendChild(linkElement("h2", "", "Link to Osekai"));

        const accounts = linkElement("div", "osekai-link-accounts");
        let weblateName = profile.username;
        let weblateAvatar = "";
        if (weblateName == null) {
            weblateName = "Your account";
        } else {
            weblateAvatar = "/avatar/128/" + encodeURIComponent(weblateName) + ".png";
        }
        accounts.appendChild(linkAccount(weblateAvatar, weblateName, "Weblate"));
        accounts.appendChild(linkElement("div", "osekai-link-arrow", "\u2192"));
        accounts.appendChild(linkAccount(osekaiUser.Avatar, osekaiUser.Name, "Osekai"));
        card.appendChild(accounts);

        const text = linkElement("p", "", "Your translations will be credited to your osu! account on Osekai.");
        card.appendChild(text);

        const buttons = linkElement("div", "osekai-link-buttons");
        const cancel = linkElement("button", "", "Cancel");
        cancel.type = "button";
        const confirm = linkElement("button", "osekai-link-confirm", "Link accounts");
        confirm.type = "button";
        buttons.appendChild(cancel);
        buttons.appendChild(confirm);
        card.appendChild(buttons);

        cancel.addEventListener("click", function () {
            forgetLinkCode();
            outer.remove();
            send({type: "link-cancel"});
        });

        confirm.addEventListener("click", async function () {
            confirm.disabled = true;
            cancel.disabled = true;

            let username = "";
            if (profile.username != null) {
                username = profile.username;
            }

            let result = null;
            try {
                const response = await fetch(inexOrigin + "/api/translate/link/confirm", {
                    method: "POST",
                    body: new URLSearchParams({code: code, token: profile.token, username: username}),
                });
                result = await response.json();
            } catch (e) {
                result = {success: false, message: "Couldn't reach Osekai, try again"};
            }

            if (!result.success) {
                text.textContent = result.message;
                text.className = "osekai-link-error";
                confirm.disabled = false;
                cancel.disabled = false;
                return;
            }

            forgetLinkCode();
            outer.remove();
            send({type: "link-done", username: result.content.Username});
        });

        document.body.appendChild(outer);
    }

    function buildLinkError(message) {
        const style = document.createElement("style");
        style.textContent = ".osekai-link-error-bar{position:fixed;left:16px;right:16px;bottom:16px;z-index:2147483001;padding:12px 16px;border-radius:12px;background:#5c2330;color:#fff;font:600 14px/1.3 system-ui,sans-serif}";
        document.head.appendChild(style);
        document.body.appendChild(linkElement("div", "osekai-link-error-bar", message));
    }

    async function startLink() {
        const code = linkCode();
        if (code == null) return;

        const profile = await readProfile();
        // logged out, weblate's login page is showing, this runs again once they're back
        if (profile == null) return;

        if (profile.token == null) {
            buildLinkError("Couldn't find your API token on your Weblate profile, let us know on Osekai!");
            return;
        }

        let info = null;
        try {
            const response = await fetch(inexOrigin + "/api/translate/link/info?code=" + encodeURIComponent(code));
            info = await response.json();
        } catch (e) {
            info = {success: false, message: "Couldn't reach Osekai, try again"};
        }

        if (!info.success) {
            forgetLinkCode();
            buildLinkError(info.message);
            return;
        }

        buildLinkUi(code, profile, info.content);
    }

    function start() {
        if (currentLanguage() == null) {
            startLink();
            return;
        }

        buildButton();
        update();
        setInterval(update, 500);

        send({type: "ready"});
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", start);
    } else {
        start();
    }
})();
