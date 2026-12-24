# AI usage transparency report

The AI usage transparency report (Administration, `/admin/ai-usage`) is a read-only dashboard showing where AI has assisted with the catalogue and how much of that assistance a person has reviewed. It counts only - it makes no AI calls and changes no record.

It exists for honesty and accountability: AI here is an assistant that proposes metadata (entity recognition, summaries, handwritten-text recognition, translation, and so on). A person always remains responsible for what enters the record. Nothing in this report implies that AI decides anything.

## What it shows

- **Inferences logged** - the total number of AI inferences recorded against the catalogue.
- **Records touched** - how many distinct records have had at least one AI inference applied.
- **By inference type** - a breakdown of which AI tasks ran (for example entity recognition, summarisation, handwritten-text recognition, translation), each with a count, a share of the total, and a progress bar. Where an endpoint was recorded, the gateway host is shown as a small hint.
- **By model** - which models produced the inferences, each with a count, share, and bar.
- **Human oversight** - how many inferences carry a recorded human review or correction, shown as a count and a "reviewed share" percentage. This is the accountability headline: it measures how much AI output a person has checked, not how accurate the AI was.
- **Inferences over time** - inferences logged per month over the trailing year, drawn as simple bars.
- **Estimated energy** - the estimated energy of AI calls over the trailing year in kWh, in total and per service and model. It is the watts figure set on the AI cost dashboard (per model, or site-wide) multiplied by the time of each call: the GPU time when the AI gateway reported it, otherwise the logged call duration, which includes network and queue time. Calls with no watts figure are counted as not estimated, not given an assumed number. It is an estimate, not a measurement, and the figure covers the graphics card only. See "Estimated energy" in the AI quotas and cost help page.

- **Kept out of AI processing** - how many records or collections, and how many repositories, carry the "No AI processing" flag, with a link to the list. It shows even before any AI has run. A flag on a collection or repository also covers every record below it, so more records are kept out than are counted.

## How to use it

Use it to answer "how much has AI touched our catalogue, and have we reviewed it?" A low human-oversight share is a prompt to review more of the AI-assisted metadata. The over-time bars show when AI assistance happened. The type and model breakdowns show which tools and models did the work.

## Notes

- The report is read-only and never edits a record or calls any AI service. The energy figures come from the AI cost ledger, not from the inference log.
- It is built from cheap aggregate counts, so it is safe to open on a large log.
- It is jurisdiction-neutral and makes no country-specific assumptions.
- With no AI activity recorded yet, it shows a calm "No AI activity recorded" state rather than an error.
