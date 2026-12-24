import './medal-scoreboard.css';
import {GetClub} from "../../src/JS/Utils/Clubs.js";
export * from '../profiles-banners.js';

let club = GetClub(data.User.Statistics.Medals.Percentage);
document.getElementById('banner').classList.add(club.className);
document.getElementById("clubname").innerText = club.name;
