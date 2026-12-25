import { Markdown } from "tirian/markdown";
import { SanitizeHTML } from "tirian/utils";

// everything solutions use on top of the defaults, translations go through the same thing
const SOLUTION = {
    tags: ["solution-note", "star-rating", "stable-difference", "comments-section", "style"],
    attributes: ["advice", "important", "extra", "section", "ref"],
};

// a row from Site\DataControllers\Medals::GetAll(), with what the page knows about it
export class Medal {
    Obtained = false;
    // its button in the sidebar
    Button = null;
    // edited, but only here
    Unsaved = false;

    constructor(row) {
        Object.assign(this, row);
    }

    // anyone on weblate can write these, so never innerHTML a solution without this
    SolutionHtml() {
        // null when there's no translation for the current text
        const solution = this.Solution_Translated ?? this.Solution;
        if (solution === null || solution === "") {
            return "";
        }
        return Markdown(solution, SOLUTION);
    }

    // some have <i> in them
    InstructionsHtml() {
        return SanitizeHTML(this.Instructions ?? "");
    }

    // the folder it's under in the sidebar
    GamemodeKey() {
        if (this.Gamemode === "fruits") {
            return "catch";
        }
        return this.Gamemode ?? "all";
    }
}
