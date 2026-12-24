import { D2, DoRequest, DoRequestWithLoader, View } from "tirian";
import { Modal, ModalButton, ModalIcon, PushToast } from "tirian/ui";
import "../../Css/Views/AdminDonations.css";

const CURRENCIES = ["GBP", "EUR", "USD"];
const CURRENCY_SYMBOLS = {"GBP": "£", "EUR": "€", "USD": "$"};

function FormatMoney(amount, currency) {
    return CURRENCY_SYMBOLS[currency] + Number(amount).toFixed(2);
}

function RenderList(outer, users) {
    outer.innerHTML = "";
    if (users.length == 0) {
        outer.appendChild(D2.Text("p", "No donations yet.", "admin-donations-info"));
        return;
    }

    for (let user of users) {
        outer.appendChild(D2.Div("admin-donations-user", () => {
            D2.Div("admin-donations-user-header", () => {
                D2.Image("avatar", "https://a.ppy.sh/" + user.User_ID);
                D2.Div("info", () => {
                    D2.Link(user.Name, "", "/profiles/" + user.User_ID);
                    let sub = "#" + user.User_ID;
                    if (!user.Name_Found) {
                        sub += " · not in merged users, using fallback name";
                    }
                    D2.Text("p", sub);
                });
                D2.Text("span", "Tier " + user.Tier, "admin-donations-pill tier-" + user.Tier);
                D2.Text("span", FormatMoney(user.Total, "GBP"), "admin-donations-total");
            });

            for (let donation of user.Donations) {
                D2.Div("admin-donations-row", () => {
                    D2.Div("info", () => {
                        let title = FormatMoney(donation.Amount, donation.Currency);
                        if (donation.Currency != "GBP") {
                            title += " (" + donation.Currency + ")";
                        }
                        D2.Text("h1", title);
                        D2.Text("p", D2.TimeFull(donation.Donated_At, {style: "short"}));
                        if (donation.Note != null) D2.Text("p", donation.Note, "description");
                    });
                    let del = D2.Text("button", "Delete", "lumen-button border");
                    del.addEventListener("click", () => {
                        let modal = new Modal("Delete this donation?", FormatMoney(donation.Amount, donation.Currency) + " from " + user.Name + ", this cannot be undone!", [
                            new ModalButton("Delete", async () => {
                                modal.close();
                                let resp = await DoRequest("POST", "/api/admin/donations/" + donation.ID + "/delete");
                                if (!resp.success) {
                                    PushToast({theme: "error", content: resp.message});
                                    return;
                                }
                                RenderList(outer, resp.content);
                            }),
                            new ModalButton("Cancel", () => {
                                modal.close();
                            }),
                        ], new ModalIcon("triangle-alert", "#ff623e"));
                    });
                });
            }
        }));
    }
}

async function LoadCreate(list) {
    let outer = document.getElementById("create");

    let userId, lookup, amount, currency, date, nameFallback, note;
    D2._appendChildren(outer, () => {
        D2.Div("form", () => {
            D2.Div("input-with-text slide", () => {
                D2.Text("p", "osu! User ID");
                userId = D2.Input("", "number");
            });
            lookup = D2.Text("p", "", "admin-donations-lookup");
            D2.Div("input-with-text slide", () => {
                D2.Text("p", "Amount");
                amount = D2.Input("", "number");
                amount.step = "0.01";
            });
            D2.Div("input-with-text slide", () => {
                D2.Text("p", "Currency");
                let options = CURRENCIES.map(c => ({"name": c, "value": c}));
                currency = D2.Dropdown(options, "GBP");
            });
            D2.Div("input-with-text slide", () => {
                D2.Text("p", "Date");
                date = D2.Input("", "date", new Date().toISOString().slice(0, 10));
            });
            D2.Div("input-with-text slide", () => {
                D2.Text("p", "Fallback Name");
                nameFallback = D2.Input("only used if they're not in merged users", "text");
            });
            D2.Div("input-with-text slide", () => {
                D2.Text("p", "Note");
                note = D2.Input("", "text");
            });
        });

        let button = D2.Text("button", "Add Donation", "lumen-button");
        button.addEventListener("click", async () => {
            let resp = await DoRequestWithLoader("POST", "/api/admin/donations/create", {
                "user_id": userId.value,
                "amount": amount.value,
                "currency": currency.value,
                "date": date.value,
                "name_fallback": nameFallback.value,
                "note": note.value,
            }, "Adding");
            if (!resp.success) {
                PushToast({theme: "error", content: resp.message});
                return;
            }
            PushToast({theme: "success", content: "Added!"});
            amount.value = "";
            note.value = "";
            RenderList(list, resp.content);
        });
    });

    // shows who the id belongs to before adding
    let lookupTimeout = null;
    userId.addEventListener("input", () => {
        clearTimeout(lookupTimeout);
        lookup.innerText = "";
        if (userId.value == "") return;
        lookupTimeout = setTimeout(async () => {
            let resp = await DoRequest("GET", "/api/admin/donations/lookup/" + userId.value);
            if (!resp.success) {
                lookup.innerText = resp.message + ", set a fallback name";
                return;
            }
            lookup.innerText = "→ " + resp.content.Name;
        }, 300);
    });
}

async function Load() {
    let list = document.getElementById("list");
    LoadCreate(list);

    list.appendChild(D2.Loader(false));
    let resp = await DoRequest("GET", "/api/admin/donations");
    if (!resp.success) {
        list.innerHTML = "";
        list.appendChild(D2.Text("p", resp.message, "admin-donations-info"));
        return;
    }
    RenderList(list, resp.content);
}

export default class AdminDonations extends View {
    async init() {
        await Load();
    }
}
