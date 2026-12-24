# Heratio and the AI4LAM responsible AI principles

In December 2026 the AI4LAM community published the *Statement of Principles and Best Practices for Responsible AI Use in Libraries, Archives, and Museums* (version 1.0, CC BY 4.0, https://doi.org/10.5281/zenodo.25305635). It sets out twelve principles under three headings: Trust, Agency and Sustainability.

This page says, principle by principle, what Heratio does today, what it leaves to your institution, and where it still falls short. It describes the software only. How your institution governs AI is your decision, and the statement itself is clear that the first question is whether AI is the right tool at all.

## Trust

**1. Community.** Heratio cannot decide who sits on your AI governance group, but it gives that group something to look at. The AI Inventory and Governance page (`/admin/governance`) lists every configured model, and the AI usage transparency report (`/admin/ai-usage`) shows how much AI has touched the catalogue. See *AI Inventory & Governance* and *AI usage transparency report*.

**2. Accountability.** Every AI inference that changes a record is logged with the service, the model and its version, hashes of the input and output, the confidence where the model gives one, the record and field it targets, and the user who ran it. The log entries are signed (Ed25519) so they cannot be altered quietly. Results below a confidence threshold go to a review queue, and a reviewer can override any of them. See *AI inference provenance - user guide*.

**3. Transparency.** The usage report shows a "reviewed share": the proportion of AI results a person has reviewed or corrected. Machine translations of records are labelled as machine-generated for the public and are never written back into the record. Answers from the chatbot are labelled as AI-generated guidance. A catalogue field filled from an AI suggestion that a person accepted carries an *AI-assisted* marker on the record page, which says which model suggested it and when it was accepted; it reads *AI-assisted, edited by a person* once someone has edited the text lightly, and disappears when they rewrite it. The same fields are named in a processing-information note in EAD exports. Administrators set the wording, the similarity threshold and whether visitors see the marker on the AI Inventory and Governance page (`/admin/governance`).

**4. Equity of access.** Heratio translates records into many languages for reading, and its HTR and speech-to-text make handwritten and recorded material searchable. A record, a collection or a whole repository can be marked *No AI processing* (Admin - No AI processing, `/admin/ai-optout`), so that a community or depositor can refuse AI use of their material. A flagged record and everything below it is then never sent to a model: the AI tools refuse it, queued ingest steps skip it, it is not machine-translated, faces are not detected, images are not indexed, the chatbot does not quote it, and proposals from the AHG Archives MCP are refused. Staff can set or clear it from the record or repository page itself. See *Switching AI off for a record or collection* in the AI Tools guide.

## Agency

**5. Autonomy.** You choose which models Heratio uses and where they run. Heratio works with models you host yourself, and the RAG guardrails let you restrict what may be sent to a cloud provider: each request carries a data scope, and a cloud provider only receives scopes on your allow-list. See *AI Inventory & Governance*, "RAG guardrails".

**6. Assessment.** The governance page keeps a manifest per model, where you record its licence terms, training-data provenance, model card and your internal approval reference. Grounding checks score generated text against the sources it was given and flag text that is not supported by them. The AI Act system inventory and compliance pages give a structure for documenting risk. Deciding what "good enough" means for your collections remains your call.

**7. Infrastructure.** Heratio is open source. Its AI calls go through one gateway address that you configure, so models can be moved, shared between institutions or replaced without changing the catalogue.

**8. Interoperability.** AI provenance is written as RDF alongside Records in Contexts (RiC-O) output, so AI-derived assertions can be shared and checked in a standard form rather than locked in Heratio's own tables.

## Sustainability

**9. Environmental impact.** You can run small, local models for tasks such as entity recognition and HTR instead of large hosted ones. The AI cost dashboard and the AI usage transparency report show an estimated energy figure per service and per model: a watts figure the administrator sets, per model or site-wide, times the time of each call. Where the AI gateway reports the GPU time of a call that time is used, otherwise the logged call duration. With no watts figure set, calls are shown as not estimated rather than with an assumed number. It is an estimate, not a measurement, and the help pages state its limits (heratio#1804).

**10. Knowledge and labour.** AI in Heratio proposes; a person accepts, edits or rejects. Nothing AI-generated becomes part of a record without a staff action, and the review queue keeps that work visible.

**11. Standards.** Heratio supports open-weight models and standards-based output (RiC-O, IIIF and the archival description standards). With self-hosted models, sensitive or restricted collections need never leave your own infrastructure.

**12. Fiscal responsibility.** Quotas cap the daily and monthly number of AI calls per service, and the cost dashboard shows spend, calls and tokens per service and model. A translation memory reuses earlier translations instead of paying for the same text twice. See *AI Quotas, Cost Tracking, Translation Memory, and Custom NER*.

## Open gaps

| Principle | Gap | Issue |
| --- | --- | --- |
| 4 Equity of access | Closed in Heratio 2.0: the opt-out can be set from the record and repository pages as well as its admin page, every AI entry point and bulk run checks it, refusals say where it was set, and changes are audited. Not covered: AI work outside Heratio (model training corpora built in the gateway) | heratio#1803 |
| 9 Environmental impact | Energy is estimated, not measured. Heratio is ready to use the GPU node and GPU time per call, but the AI gateway does not report them yet, so estimates use call duration (which overstates GPU time) until it does | heratio#1804 |
