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

    function start() {
        if (currentLanguage() == null) return;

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
