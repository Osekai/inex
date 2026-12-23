// how many of the medals someone has, highest first
const CLUBS = [
    { name: "100% Club", rank: 100, colour: "#f72585" },
    { name: "98% Club", rank: 98, colour: "#FAD82E" },
    { name: "95% Club", rank: 95, colour: "#FF445A" },
    { name: "90% Club", rank: 90, colour: "#E44AFF" },
    { name: "80% Club", rank: 80, colour: "#65C4FF" },
    { name: "60% Club", rank: 60, colour: "#5AFFC3" },
    { name: "40% Club", rank: 40, colour: "#9FB5D8" },
    { name: "No Club", rank: 0, colour: "#ffffff44" },
];

export function GetClub(percentage) {
    const club = CLUBS.find((item) => percentage >= item.rank) ?? CLUBS[CLUBS.length - 1];
    let className = "colnoclub";
    if (club.rank > 0) {
        className = "col" + club.rank + "club";
    }
    return { ...club, className, icon: "/img/clubs/" + club.rank + ".png" };
}
