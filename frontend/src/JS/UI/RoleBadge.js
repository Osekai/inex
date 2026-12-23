import { D2 } from "tirian";

// "icon:name" in a short name is a lucide icon
export function RoleBadge(role) {
    const badge = D2.Div("role-badge", () => {
        for (const part of role.Short_Name.split(" ")) {
            if (part.startsWith("icon:")) {
                D2.LucideIcon(part.replace("icon:", ""));
            } else {
                D2.Text("p", part);
            }
        }
    });
    badge.style.setProperty("--colour", role.Colour);
    badge.setAttribute("tooltip", role.Name);
    return badge;
}
