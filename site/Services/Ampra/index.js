import { Client, Events, GatewayIntentBits, Status } from "discord.js";
import { Messages, Service } from "tirian-services";
import { BioEmbed, BugEmbed, CommentEmbed, FeedbackEmbed } from "./Embeds.js";

// discord.js reconnects by itself, so only a longer drop is a problem
const RECONNECT_GRACE_MS = 60000;

// the discord bot, php and other code tell it what to post
export default class Ampra extends Service {
    // ms between retries when logging in failed
    interval = 60000;

    client = null;
    loginError = null;
    retryLogin = false;
    offlineSince = null;

    async Start() {
        Messages.On("comment", async (data) => {
            await this.Post("comments", () => CommentEmbed(data, this.SiteUrl()));
        });
        Messages.On("profile-bio", async (data) => {
            await this.Post("profile-bios", () => BioEmbed(data, this.SiteUrl()));
        });
        Messages.On("bug", async (data) => {
            await this.Post("bugs", () => BugEmbed(data));
        });
        Messages.On("feedback", async (data) => {
            await this.Post("feedback", () => FeedbackEmbed(data));
        });

        // embed links have to be full urls, so URL is needed too
        if (this.Skip("the discord bot", ["AMPRA_TOKEN", "AMPRA_SERVER", "URL"])) {
            return;
        }
        this.Login();
    }

    // not awaited, messages shouldn't wait for discord and a failed login mustn't end the process
    Login() {
        this.loginError = null;
        this.retryLogin = false;
        this.client = new Client({
            intents: [GatewayIntentBits.Guilds],
            // people write what's in the embeds, none of it may ping anyone
            allowedMentions: { parse: [] },
        });

        // an error event nobody listens for would crash the process
        this.client.on(Events.Error, (e) => {
            this.Error("Discord error: " + (e.stack ?? e.message));
        });
        this.client.on(Events.ShardError, (e) => {
            this.Error("Discord connection error: " + e.message);
        });
        this.client.once(Events.ClientReady, () => {
            this.Log("Logged in as " + this.client.user.tag);
        });

        this.client.login(this.config.AMPRA_TOKEN).catch((e) => {
            this.loginError = e.message;
            // a wrong token stays wrong until someone changes it
            this.retryLogin = e.code !== "TokenInvalid";
            this.Error("Discord login failed: " + e.message);
        });
    }

    async Tick() {
        if (this.retryLogin) {
            await this.client.destroy();
            this.Login();
        }
    }

    async Post(channelName, buildEmbed) {
        // no token, already logged in Start()
        if (this.client === null) {
            return;
        }
        // a failure is caught and logged by Messages
        await this.GetChannel(channelName).send({ embeds: [buildEmbed()] });
    }

    GetChannel(name) {
        const guild = this.client.guilds.cache.get(this.config.AMPRA_SERVER);
        if (guild === undefined) {
            throw new Error("The bot isn't logged in or isn't in the server AMPRA_SERVER");
        }

        const channel = guild.channels.cache.find((channel) => channel.name === name);
        if (channel === undefined) {
            throw new Error("There's no channel called " + name);
        }
        return channel;
    }

    SiteUrl() {
        return this.config.URL.replace(/\/+$/, "");
    }

    Connected() {
        const ws = this.client.ws;
        return this.client.isReady() && ws.shards.every((shard) => shard.status === Status.Ready);
    }

    async Check() {
        if (this.client === null) {
            return null;
        }
        if (this.loginError !== null) {
            return "The Discord bot couldn't log in: " + this.loginError;
        }
        if (this.Connected()) {
            this.offlineSince = null;
            return null;
        }
        if (this.offlineSince === null) {
            this.offlineSince = Date.now();
        }
        if (Date.now() - this.offlineSince < RECONNECT_GRACE_MS) {
            return null;
        }
        return "The Discord bot lost its connection.";
    }

    async Stop() {
        if (this.client !== null) {
            await this.client.destroy();
        }
    }
}
