import { EmbedBuilder } from "discord.js";

const RED = 0xFF2335;
const PRIORITY_COLOURS = {
    low: 0x6B9EED,
    medium: 0xEDE03D,
    high: 0xED8E3D,
    critical: 0xED3D3D,
};

// discord refuses the whole message when one part is too long
function Cut(value, limit) {
    const text = String(value);
    if (text.length <= limit) {
        return text;
    }
    return text.slice(0, limit - 1).trimEnd() + "…";
}

function UserUrl(id) {
    return "https://osu.ppy.sh/users/" + id;
}

export function CommentEmbed(data, siteUrl) {
    const { comment, user, url, title } = data;

    const userUrl = UserUrl(user.id);
    const postUrl = siteUrl + url;

    return new EmbedBuilder()
        .setTitle(Cut("💬 New Comment on " + title, 256))
        .setURL(postUrl)
        .setDescription(Cut(comment.Text, 4096))
        .addFields(
            { name: "Author", value: `[${user.username}](${userUrl}) (\`${user.id}\`)`, inline: true },
            { name: "Post", value: `[${url}](${postUrl})`, inline: true },
            { name: "Posted At", value: `<t:${Math.floor(new Date(comment.Date).getTime() / 1000)}:R>`, inline: true },
        )
        .setFooter({ text: `Comment #${comment.ID} on target #${comment.Target_ID}` })
        .setTimestamp(new Date(comment.Date))
        .setColor(RED);
}

export function BioEmbed(data, siteUrl) {
    const { user, bio, url } = data;

    const userUrl = UserUrl(user.id);
    const profileUrl = siteUrl + url;

    // embed descriptions cap at 4096, keep some room for the link
    const limit = 3800;
    let description = bio;
    if (bio.length > limit) {
        description = bio.slice(0, limit).trimEnd() + `…\n\n[Read the rest on their profile](${profileUrl})`;
    }

    return new EmbedBuilder()
        .setTitle(Cut("📝 " + user.username + " updated their bio", 256))
        .setURL(profileUrl)
        .setDescription(description)
        .addFields(
            { name: "Author", value: `[${user.username}](${userUrl}) (\`${user.id}\`)`, inline: true },
            { name: "Profile", value: `[${url}](${profileUrl})`, inline: true },
            { name: "Length", value: `${bio.length} characters`, inline: true },
        )
        .setThumbnail("https://a.ppy.sh/" + user.id)
        .setTimestamp()
        .setColor(RED);
}

function IssueUrl(data, textLimit) {
    const part = (value) => Cut(value || "N/A", textLimit);

    const issueTitle = encodeURIComponent(`[${data.Type}] ${data.Problem?.slice(0, 80).toWellFormed() || "Bug report"}`);
    const issueBody = encodeURIComponent((
        `## Problem\n${part(data.Problem)}\n\n` +
        `## Steps to Reproduce\n${part(data.Reproduce)}\n\n` +
        `## Expected Behaviour\n${part(data.Expected)}\n\n` +
        `## Meta\n` +
        `- **URL:** ${part(data.Url)}\n` +
        `- **Viewport:** ${part(data.Viewport)}\n` +
        `- **Priority:** ${part(data.Priority)}\n` +
        `- **User Agent:** ${part(data.UserAgent)}`
    ).toWellFormed());
    const issueLabels = encodeURIComponent("bug");
    return `https://github.com/osekai/inex/issues/new?title=${issueTitle}&body=${issueBody}&labels=${issueLabels}`;
}

// the link has to fit in one field, so the issue gets less of each text until it does
function IssueLink(data) {
    for (let textLimit = 600; textLimit > 0; textLimit -= 40) {
        const link = `[Create Issue](${IssueUrl(data, textLimit)})`;
        if (link.length <= 1024) {
            return link;
        }
    }
    return "[Create Issue](https://github.com/osekai/inex/issues/new?labels=bug)";
}

export function BugEmbed(data) {
    return new EmbedBuilder()
        .setTitle(Cut("🐛 Bug Report in " + data.TypeReadable + " from " + data.UserData.username, 256))
        .setDescription(Cut(`**Problem**\n${data.Problem || "N/A"}`, 1800))
        .addFields(
            { name: "Type", value: Cut(data.Type || "N/A", 100), inline: true },
            { name: "Priority", value: Cut(data.Priority || "N/A", 100), inline: true },
            { name: "Reproduce", value: Cut(data.Reproduce || "N/A", 1024), inline: false },
            { name: "Expected", value: Cut(data.Expected || "N/A", 1024), inline: false },
            { name: "URL", value: Cut(data.Url || "N/A", 400), inline: true },
            { name: "Viewport", value: Cut(data.Viewport || "N/A", 100), inline: true },
            { name: "Screen", value: Cut(data.Screen || "N/A", 100), inline: true },
            { name: "GitHub Issue", value: IssueLink(data), inline: true },
            { name: "Creator", value: `[${data.UserData.username}](${UserUrl(data.UserData.id)})`, inline: true }
        )
        .setFooter({ text: Cut(data.UserAgent || "N/A", 300) })
        .setTimestamp()
        .setThumbnail("https://a.ppy.sh/" + data.UserData.id)
        .setColor(RED);
}

function Stars(rating) {
    if (!(rating > 0)) {
        return "No rating";
    }
    const stars = Math.min(Number(rating), 5);
    let half = "";
    if (stars % 1 >= 0.5) {
        half = "½";
    }
    return "★".repeat(Math.floor(stars)) + half + "☆".repeat(5 - Math.ceil(stars));
}

export function FeedbackEmbed(data) {
    return new EmbedBuilder()
        .setTitle(Cut("💬 Feedback for " + data.TypeReadable + " from " + data.UserData.username, 256))
        .setDescription(Cut(data.Feedback || "N/A", 4096))
        .addFields(
            { name: "Type", value: Cut(data.Type || "N/A", 100), inline: true },
            { name: "Priority", value: Cut(data.Priority || "N/A", 100), inline: true },
            { name: "Rating", value: Stars(data.Rating), inline: true },
            { name: "Submitted", value: `<t:${Math.floor(new Date(data.Timestamp).getTime() / 1000)}:R>`, inline: true },
            { name: "Creator", value: `[${data.UserData.username}](${UserUrl(data.UserData.id)})`, inline: true }
        )
        .setTimestamp()
        .setThumbnail("https://a.ppy.sh/" + data.UserData.id)
        .setColor(PRIORITY_COLOURS[data.Priority?.toLowerCase()] ?? RED);
}
