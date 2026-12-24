// the reporter itself is tirian's, this is inex's texts and endpoints
import { t } from "@lingui/core/macro";
import { GiveFeedback, PickSection, ReportBug } from "tirian/ui";

// functions because t has to run after the catalog loads
function SharedTexts() {
    return {
        low: t`Low`,
        medium: t`Medium`,
        high: t`High`,
        critical: t`Critical`,
        submit: t`Submit`,
        cancel: t`Cancel`,
        close: t`Close`,
        thanks: t`Thank you for your feedback!`,
        selected: t`Currently Selected`,
        none: t`None`,
        continue: t`Continue`,
    };
}

function BugTexts() {
    return {
        ...SharedTexts(),
        pickTitle: t`Report a bug`,
        pickHelp: t`Please select a section of the page to report a bug on! If you can't, just submit with 'None' and try explain.`,
        bugTitle: (readableType) => t`Report a bug with ${readableType}`,
        bugIntro: t`Please describe the bug in as much detail as possible`,
        problem: t`What's the problem?`,
        problemEmpty: t`Please describe the problem first`,
        reproduce: t`What steps can you take to reproduce the bug? (Optional)`,
        expected: t`What do you expect to happen? (Optional)`,
        priority: t`Priority`,
        info: t`Sending this report will include information about your browser, OS, and device.`,
        viewInfo: t`Click here to view what information is sent.`,
        infoTitle: t`Information sent with bug reports`,
        infoIntro: t`This information is sent to help us debug and fix bugs. It does not include any personal information.`,
        infoList: t`The following information is sent:`,
        infoUser: t`We also record which user reported the bug.`,
        ok: t`OK`,
        bugContact: t`We might try get in contact through Discord, e-mail, or other methods if we need more information or have updates for this issue!`,
        bugSending: t`Sending bug report`,
        bugSent: t`Bug report sent!`,
        bugErrorTitle: t`Error sending bug report`,
        bugError: t`There was an error sending your bug report. Please try again later.`,
    };
}

function FeedbackTexts() {
    return {
        ...SharedTexts(),
        pickTitle: t`Give feedback`,
        pickHelp: t`Please select a section of the page to give feedback on! If you can't, just submit with 'None' and try explain!`,
        feedbackTitle: (readableType) => t`Give feedback about ${readableType}`,
        feedbackIntro: t`Got ideas for a feature that could go here, a way to improve the ui, or just want to say hi? We'd love to hear from you!`,
        experience: (readableType) => t`How was your experience using ${readableType}?`,
        suggestion: t`Suggestion / Feedback`,
        placeholder: t`What's your idea?`,
        feedbackEmpty: t`Please leave a rating or write something first`,
        importance: t`How important is this to you?`,
        feedbackContact: t`We might try get in contact through Discord, e-mail, or other methods if we need more information or have updates for this!`,
        feedbackSending: t`Sending feedback`,
        feedbackSent: t`Feedback sent!`,
    };
}

async function Report(open, endpoint, texts) {
    const picked = await PickSection({ texts });
    if (picked === null) {
        return;
    }
    open({ endpoint, section: picked.section, name: picked.name, texts });
}

// the buttons are only there when logged in
export function InitBugReporter() {
    document.getElementById("bug-reporter-bug")?.addEventListener("click", () => {
        Report(ReportBug, "/api/feedback/bug", BugTexts());
    });
    document.getElementById("bug-reporter-feedback")?.addEventListener("click", () => {
        Report(GiveFeedback, "/api/feedback/feedback", FeedbackTexts());
    });
}
