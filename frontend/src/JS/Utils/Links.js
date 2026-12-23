// turns plain urls into links in something that's already html, D2.LinkedText is for text
export function LinkUrls(container) {
    const nodes = [];
    const walker = document.createTreeWalker(container, NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) {
        if (walker.currentNode.parentElement.closest("a") === null) {
            nodes.push(walker.currentNode);
        }
    }

    for (const node of nodes) {
        const parts = node.nodeValue.split(/(https?:\/\/[^\s]+)/g);
        if (parts.length === 1) {
            continue;
        }

        const fragment = document.createDocumentFragment();
        for (const part of parts) {
            if (!/^https?:\/\//.test(part)) {
                fragment.append(part);
                continue;
            }
            const link = document.createElement("a");
            link.href = part;
            link.target = "_blank";
            link.rel = "noopener noreferrer";
            link.innerText = part;
            fragment.append(link);
        }
        node.replaceWith(fragment);
    }
}
