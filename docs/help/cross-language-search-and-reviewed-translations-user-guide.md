> Heratio Help Center article. Category: User Guide / Search.

# Cross-language Search and Reviewed Translations

## Overview

Most descriptions in a catalogue are written in one language, but the people looking for them read many. Heratio 2.0 closes part of that gap in three ways. A search typed in isiZulu, Sesotho or any other supported language can also find descriptions written in English (or whatever language the catalogue holds). A description can be read in your own language, machine-translated on request and clearly labelled. And a machine translation that a person has checked and approved becomes a real translation of the record, shown without the machine label.

All machine translation goes through the AHG AI gateway. Personal names, place names and quoted titles are never translated.

## Searching in your own language

On the browse page, under the search box:

1. Type your search in your own language.
2. Tick **Also find descriptions in other languages**.
3. Under **My search is in**, pick the language you typed in. It starts on the interface language.
4. Press **Search**.

Your search is translated into the languages the descriptions are written in (up to three, the most used first), and Heratio searches your own words and every translation together. A blue notice above the results shows the translations that were searched. Any result that matched only through a translation carries a **Found through translation** badge, and the notice says how many on the page did.

If the translation service cannot handle your language pair, the notice says so in red - for example "Translation from Venda to English is not available". In that case only your own words are searched. Heratio never swaps in an English search without telling you.

Names in the search are kept as you typed them. Anything in "quotes", and any words that exactly match a person, place or former place name in the catalogue, are left as written and only the rest is translated. The notice lists what was kept.

The setting stays with the search as you page through, sort or filter. Untick it to search your own words only.

## Reading a description in your language

On a description page, the **Read in** box lists the languages the site offers. Choose one and press **Read**. The page that opens shows the original next to the translation:

- When a reviewed translation exists in that language, it is shown as the record's own translation.
- Otherwise the text is machine-translated on the spot and labelled "Machine translation via the AHG gateway - not an official translation". The language the description was written in is always shown.

If the language pair cannot be translated, the page says why and shows the original.

## Sending a machine translation for review

Staff who may translate records see **Send a machine translation for review into** on the description page.

1. Pick the target language and press **Send for review**.
2. Heratio machine-translates the main fields (title, scope and content, archival history, extent and medium, arrangement, conditions governing access, physical characteristics), keeping names and quoted titles as written, and opens the review screen.

If any field cannot be translated, nothing is queued and the reason is shown. Sending again for the same language replaces a draft that is still waiting. Records marked "No AI processing" are not machine-translated.

## Reviewing and approving

Open **Translations of descriptions** at `/admin/translation/reviews` (the **Review queue** link on any description page goes there), or follow the link after sending. The **Waiting for review** table lists every record with a draft. **Review** opens one.

For each field you see the original on the left and the machine translation in an editable box on the right. Correct the text, then:

- **Approve as the record's translation** writes the text into the record as its translation in that language. From then on it is shown without the machine label, it is found by searches (the search index picks it up on its next update), and the description page lists it under **Reviewed translations** with your user name and the date.
- **Reject** sets the draft aside, with an optional reason.

Two checks protect the record:

- If the translator dropped a name, the field says how many are missing, and Heratio refuses to approve text that still holds a placeholder such as `[[1]]`. Put the name back first.
- If the record already has text in that language for a field, approval stops and shows it. Tick **Replace existing text** only when you mean to replace it.

The original description is never changed.

## Coverage report

The same page opens with **Coverage by language**: for each language, how many descriptions can be read in it, how many of those translations a person has reviewed, and how many machine translations wait for review. The public **Language coverage** page (`/language-coverage`) gives visitors a simpler view of the same picture.

## For administrators

- Machine translation must be switched on under **AI services settings** (translation enabled, and the gateway translator configured). With it off, both search translation and review drafts report "Machine translation is switched off".
- Which languages the gateway serves comes from the gateway's own language list. A language missing there is reported as unsupported, never routed elsewhere.
- South African official languages are only ever translated by the gateway's translation service, never by the general AI model, which invents text for them. When that service is unavailable (for example while its GPU worker is off at night), translation into those languages simply does not happen: search uses your words as typed, and "Read in" shows the original. Nothing is invented and nothing is cached in its place. Other languages fall back to the general model, and a reply far longer than the text sent is discarded as invented.
- Review states come from the Dropdown Manager (`translation_review_status`).
- Approval touches the record's change date; the scheduled `ahg:search-update` re-indexes it.
