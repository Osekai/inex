export class Medal {
    Obtained: boolean;
    BeatmapsType: string;

    constructor(medal: any) {
        this.Beatmaps = [];
        for (var x in medal) {
            
            this[x] = medal[x];
        }
    }

    Medal_ID: number;
    Name: string;
    Link: string;
    Description: string;
    Gamemode: string;
    Grouping: string;
    Instructions: string;
    Ordering: number;
    Frequency: string;
    Count_Achieved_By: number;
    Video_URL: string;
    First_Achieved_Date: string;
    First_Achieved_User_ID: number;
    First_Achieved_Username: string;
    Is_Solution_Found: string;
    Is_Restricted: number;
    Solution: string;
    Solution_Translated: string;
    Date_Released: string;
    Beatmaps;
    Mods: string;
    Packs: string;


    Supports_Lazer: number;
    Supports_Stable: number;

    MedalButton: HTMLAnchorElement;

    // translated solution if there is one for the current text
    GetSolution() {
        if (this.Solution_Translated != null) return this.Solution_Translated;
        return this.Solution;
    }

    GetGamemode() {
        if (this.Gamemode === "fruits") return "catch";
        return this.Gamemode ?? "all";
    }

    GetButton() {
        if (this.MedalButton == null) {
            this.MedalButton = document.querySelector("[medal-button-id='" + this.Medal_ID + "']");
        }
        return this.MedalButton;
    }
}