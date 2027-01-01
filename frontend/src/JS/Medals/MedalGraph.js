import { PageData } from "tirian";
import { Graph } from "../UI/Graph.js";
import "../../Css/Base/Vars.css";
import "../../Css/Views/Medals/MedalGraph.css";

// for site/Routes/Views/Medals/{medal}/Graph.php
const adoption = PageData("adoption");

if (adoption.length > 0) {
    // we only track some people
    const scale = PageData("achieved-by") / adoption[adoption.length - 1].Total;
    const graph = new Graph(document.getElementById("graph"));
    graph.H = 200;
    graph.PAD_L = 52;
    graph.PAD_R = 40;
    graph.defaultColour = "#5865f2";
    graph.load(adoption.map((day) => ({
        date: day.Date,
        value: Math.round(day.Total * scale),
    })));
}
