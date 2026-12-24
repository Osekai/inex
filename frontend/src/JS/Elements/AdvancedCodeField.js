import { basicSetup, EditorView } from "codemirror";
import { html } from "@codemirror/lang-html";
import { dracula } from "thememirror";

// <advanced-code-field>, .value works like a textarea's
class AdvancedCodeField extends HTMLElement {
    view = null;
    // set before it's on the page
    pending = "";

    connectedCallback() {
        if (this.view !== null) {
            return;
        }
        this.view = new EditorView({
            doc: this.pending,
            extensions: [
                basicSetup, html(), EditorView.lineWrapping, dracula,
                // bubbles so forms can tell something changed
                EditorView.updateListener.of((update) => {
                    if (update.docChanged) this.dispatchEvent(new Event("valuechange", { bubbles: true }));
                }),
            ],
            parent: this,
        });
    }

    get value() {
        if (this.view === null) {
            return this.pending;
        }
        return this.view.state.doc.toString();
    }

    set value(text) {
        this.pending = text;
        if (this.view !== null) {
            this.view.dispatch({ changes: { from: 0, to: this.view.state.doc.length, insert: text } });
        }
    }
}

customElements.define("advanced-code-field", AdvancedCodeField);
