import { TestTask } from "tirian-testing";

export class MedalsDetails extends TestTask {
    async Run() {
        await this.Go("/medals/1");
        await this.Sees("[id=medal_description] >> text=/500 big ones/");
        await this.Sees("[id=medal_solution] >> text=/500 combo/i");
        await this.Sees("[id=support-stable]:not(.unsupported)");
        await this.Sees("[id=medal_release_date] >> text=/2008/");
        await this.Sees("[id=medal_first_achieved_by_link][href=\"/profiles/431\"]");
        await this.ImageLoaded("[id=medal_first_achieved_by_pfp]");
        await this.Sees("[id=medal_adoption_users] >> text=/\\d/");
        await this.Sees("[id=medal_adoption_graph] .graph-outer");
        await this.DoesntSee("[id=medal_video_panel]");
        await this.DoesntSee("[id=mods]");

        // hard rock, only for certain maps so nobody can add any
        await this.Click("[test=medal-121]");
        await this.Sees("[id=medal_name] >> text=\"Rock Around The Clock\"");
        await this.Sees("[id=mods] >> text=\"HR\"");
        await this.DoesntSee("[id=medal_beatmaps_add]");

        // this one has a video
        await this.Click("[test=medal-15]");
        await this.Sees("[id=medal_name] >> text=\"S-Ranker\"");
        await this.Sees("[id=medal_video] iframe[src^=\"https://www.youtube-nocookie.com/embed/\"]");
    }
}
