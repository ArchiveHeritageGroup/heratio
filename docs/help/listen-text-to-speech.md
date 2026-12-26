> Heratio Help Center article. Category: AI & Automation.

# Listen to descriptions and transcriptions

## Overview

A record's description page can read the record aloud. It is meant for people who cannot read the script a record is written in, or cannot read it well, and for people with a visual impairment. The speech comes from a neural voice on the AHG AI gateway, one voice per language, and the player says plainly that the voice is synthetic: computer-generated speech, not a recording of a person.

Two things can be read:

- **The description** - the title, the dates, the scope and content, and the conditions governing access. It is read in the language you choose from the record's languages, which includes any reviewed translation stored for the record.
- **The transcription** - an approved transcription of the record, page by page. Community transcriptions count once an editor has approved them; stored HTR or OCR text of a digital object counts when you may open that digital object.

## Using the player

Choose **Listen to this record** on the description page. The panel that opens has:

| Control | What it does |
| --- | --- |
| Read | Description or Transcription |
| Language | The language of the description text. A transcription is read in its own language. |
| Page | Which transcription page to read, when there is more than one |
| Speed | 0.75x, 1x, 1.25x or 1.5x, changed while it plays |
| Play / Pause | Starts, pauses and resumes reading |
| Previous / Next passage | Moves back or forward one passage |
| Stop | Stops and goes back to the start |

: Listen player controls

The text being read is shown under the controls, and the passage being read is highlighted, so you can follow along. Every control works from the keyboard with **Tab**, **Enter** and **Space**, and each has a label for screen readers. When the focus is inside the player, **K** plays or pauses, **J** goes back a passage and **L** goes forward. Status changes ("Reading aloud", "Paused", "Finished reading") are announced to screen readers.

If a language has no voice yet, the player shows "No voice is set up for (language) yet, so this text cannot be read aloud." It never reads text in a voice made for another language.

## What is read, and what is not

The player only reads text you are allowed to see on the page. The text is put together on the server from the record itself, under the same rules as the page:

- A draft record is not read to anyone who cannot see drafts.
- A record closed to you by permissions, a rights policy, an Indigenous cultural protocol or a community protocol label is not read either.
- A field switched off under **Element visibility** in the settings is left out of the speech for visitors who are not signed in, just as it is left off the page.
- A transcription of a digital object you may not open is not read. OCR text from an image with visual redactions is read only to administrators, because the text could reveal what the redaction hides.

## Setting up voices (administrators)

Go to **Admin > AI Services > Listen voices** (`/admin/ai/listen/voices`). The page lists every language that has description text in the catalogue. For each one, enter the name of the gateway voice that reads that language, for example a Setswana voice for `tn`. Use the **Another language** row for a language that is not listed yet. Clear a voice to remove it, or untick **Active** to switch it off for a while.

A voice set for a base language, such as `tn`, is also used for its regional forms, such as `tn_ZA`, unless the regional form has its own voice.

Reading is switched off for the whole site with the **enabled** setting of the text-to-speech settings. Speech is cached, so a passage that has been read once is not sent to the gateway again. Each visitor can fetch about two passages a second at most.

## Related

- [Accessibility and WCAG 2.2](/help/article/accessibility-wcag)
- [AI tools](/help/article/ai-tools-user-guide)
