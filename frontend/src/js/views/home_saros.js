import "../../css/views/home_saros.css";
import * as UnicornStudio from '../external/unicornStudio.umd.js'
import lottie from "lottie-web";

var conf = {
    elementId: "unicorn-holder",
    fps: 60,
    scale: 1,
    dpi: 1,
    filePath: "/public/inex-saros.json",
    fixed: true
};
if (window.innerWidth < 600) {
    conf.scale = 0.5;
}

UnicornStudio.addScene(conf)
    .then((scene) => {
        document.body.classList.add("saros-loaded");
        const el = document.getElementById("saros-loaded");
        window.addEventListener("resize", () => {
            el.style.width = window.innerWidth + "px";
            scene.resize();
            scene.requestSceneRender?.();
        });
    })
    .catch((err) => {
        console.error(err);
        document.body.classList.add("saros-loaded");
        document.body.classList.add("saros-loaded-fail");

    });
