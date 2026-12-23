import { View } from "tirian";
import "../Elements/MedalIcon.js";
import "../../Css/Views/RetroAchiever.css";

// ported from eclipse: omh/retro_achiever
export default class RetroAchiever extends View {
    init() {
        document.addEventListener("mousemove", (event) => {
            const width = window.visualViewport.width;
            const height = window.visualViewport.height;
            const x = ((event.clientX / width) * 2) - 1;
            const y = ((event.clientY / height) * 2) - 1;

            document.body.style.setProperty("--mousex", (-x * 5) + "deg");
            document.body.style.setProperty("--mousey", (-y * 5) + "deg");
        }, { signal: this.signal });
    }
}
