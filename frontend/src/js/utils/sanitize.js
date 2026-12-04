import DOMPurify from 'dompurify';

const allowedTags = [
    'font', 'b', 'i', 'em', 'strong', 'u', 'span', 'div', 'p', 'code', 'pre',
    'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'br', 'hr', 'del', 'ul', 'li', 'ol', 'blockquote',
    'table', 'thead', 'tbody', 'tr', 'th', 'td', 'a', 'img', 'sup', 'sub', 'dl', 'dt', 'dd', 'kbd'
];
const allowedAttributes = [
    'color', 'href', 'target', 'title', 'src', 'alt', 'width', 'height',
    'border', 'colspan', 'rowspan', 'class', 'style'
];

// added once, adding it per call stacked them up and removeAllHooks wiped everyone else's
DOMPurify.addHook('uponSanitizeElement', (node, data) => {
    if (!(data.tagName in data.allowedTags)) {
        console.log(data.tagName + " removed")
    }
});

// comments-section puts these straight into api urls, so no dots, slashes or query strings
DOMPurify.addHook('uponSanitizeAttribute', (node, data) => {
    if (node.nodeName.toLowerCase() !== "comments-section") return;
    if (data.attrName !== "section" && data.attrName !== "ref") return;

    if (!/^[\w-]+$/.test(data.attrValue)) {
        data.keepAttr = false;
    }
});

// extra: {tags: [], attributes: []} on top of the defaults, for things like custom elements
export function SanitizeHTML(html, extra = null) {
    let tags = allowedTags;
    let attributes = allowedAttributes;
    if (extra !== null) {
        tags = tags.concat(extra.tags ?? []);
        attributes = attributes.concat(extra.attributes ?? []);
    }

    // dompurify checks every attribute it doesn't know against the uri regex, which drops things like width="250".
    // only href and src are actually urls
    let notUrls = [];
    for (let attribute of attributes) {
        if (attribute !== "href" && attribute !== "src") {
            notUrls.push(attribute);
        }
    }

    return DOMPurify.sanitize(html, {
        ALLOWED_TAGS: tags,
        ALLOWED_ATTR: attributes,
        ADD_URI_SAFE_ATTR: notUrls,
        ALLOWED_URI_REGEXP: /^https?:/,
        // a <style> at the very start would otherwise get hoisted into <head> and dropped
        FORCE_BODY: true,
    });
}
