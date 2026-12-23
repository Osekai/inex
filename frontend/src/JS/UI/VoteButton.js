import { DoRequest } from "tirian";

// table is what's voted on, item is its row with ID, VoteCount and HasVoted
export function InitVoteButton(button, countElement, table, item) {
    button.classList.toggle("active", item.HasVoted == 1);

    button.addEventListener("click", async () => {
        button.classList.add("loading");
        try {
            const resp = await DoRequest("POST", `/api/vote/${table}/${item.ID}`);
            if (resp.content === "vote_add") {
                item.VoteCount++;
                button.classList.add("active");
            } else if (resp.content === "vote_remove") {
                item.VoteCount--;
                button.classList.remove("active");
            }
            countElement.innerText = item.VoteCount;
        } finally {
            button.classList.remove("loading");
        }
    });
}
