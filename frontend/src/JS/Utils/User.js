import { PageData } from "tirian";

// id, username, avatar_url, medals (ids) and roles. null when logged out
export function CurrentUser() {
    return PageData("user", null);
}
