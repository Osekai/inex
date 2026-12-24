import './eclipse.css';
import {GetClub} from "../../src/JS/Utils/Clubs.js";
import {DoRequest} from "tirian";
export * from '../profiles-banners.js';

let club = GetClub(data.User.Statistics.Medals.Percentage);
document.getElementById('banner').classList.add(club.className);
document.getElementById("clubname").innerText = club.name;