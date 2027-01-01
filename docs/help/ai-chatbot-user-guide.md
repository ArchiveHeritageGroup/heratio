> Heratio Help Center article. Category: User Guide.

# Heratio - AI Library Assistant: User Manual

**Version:** 1.0.0
**Date:** May 2026
**Author:** The Archive and Heritage Digital Commons Group (Pty) Ltd
**Issue:** heratio#762

---

## Table of Contents

1. [Introduction](#1-introduction)
2. [Asking a Question](#2-asking-a-question)
3. [How Grounded Answers Work](#3-how-grounded-answers-work)
4. [Conversation History](#4-conversation-history)
5. [Admin Dashboard & Review](#5-admin-dashboard--review)
6. [Privacy & Compliance](#6-privacy--compliance)
7. [Configuration](#7-configuration)
8. [Limitations](#8-limitations)
9. [Troubleshooting](#9-troubleshooting)

---

## 1. Introduction

The AI Library Assistant is a conversational interface over the Heratio archival catalogue. Users can ask natural-language questions ("show me all photographs by John Goldblatt taken in Johannesburg between 1980 and 1986") and the assistant returns grounded answers with citations to the catalogue records that supported each statement.

NLSA LMS Tender §2.5 + §2.10 + §3.1 require chatbot functionality with NLP, multi-language support, secure-API integration, and audit logging.

The current release ships the **session and retrieval backbone**: persistent chat sessions, RAG (Retrieval-Augmented Generation) over the catalogue via Qdrant, and compliance audit receipts via `ahg-ai-compliance`. The floating widget on every OPAC/admin page (toggleable per role), explicit multi-language testing, and the "escalate to a librarian" flow are remaining work tracked in heratio#762.

---

## 2. Asking a Question

Navigate to **/chatbot** (requires authentication). Type your question in plain English (or Afrikaans, isiZulu, isiXhosa, Sesotho sa Leboa where supported). Press Enter or click **Send**.

The assistant responds with:

- A natural-language answer
- A "Sources" panel listing up to five catalogue records that grounded the answer
- A grounding score (0.00 - 1.00) indicating how strongly the retrieved sources support the response

Click a source to open the underlying archival description in a new tab.

---

## 3. How Grounded Answers Work

The assistant follows a Retrieval-Augmented Generation pattern:

1. Your question is embedded as a vector via the AI Gateway (`ai.theahg.co.za`).
2. The vector is queried against the `heratio_library` collection in Qdrant.
3. The top-K matching catalogue records (default K=5) are returned with similarity scores.
4. The records are formatted as a context block.
5. The context block and your question are sent to the LLM (currently `qwen3.6:27b` via the gateway, configurable).
6. The LLM is instructed via system prompt to answer **only** from the supplied context, citing record IDs.

Only records you may open are used: published and unrestricted, and allowed by your account's record and repository permissions, the same rule as the record page. A record you cannot open is never quoted, named or listed as a source. The same holds for the record you start the chat from and for the library availability check.

If the grounding score is low (<0.30) the assistant prefaces its answer with a "low confidence" disclaimer and recommends a manual catalogue search.

### Answers from the documents themselves, with page citations (heratio#1792)

For a question about the collection as a whole, the assistant now reads the text inside the files - OCR text, audio and video transcripts, reviewed transcripts and the text taken from office documents - rather than only the short description of each record.

That text is cut into passages of about 300 words, and each passage remembers its record, its file and its page. When you ask a question, Heratio looks for passages two ways at once: by meaning (a vector search) and by the names and places you typed (a keyword match). The two lists are merged and the best passages, 8 by default, go to the model. When the same text sits on several records (one transcript attached to several video formats, say), only the best-ranked copy is sent. Nothing else goes to the model.

Each sentence in the answer ends with a number such as [2]. Under the answer, the matching source shows the record title, its reference code and the page, for example "[2] Minutes of the Board, 1952 (ZA-001-4) - page 3". The link opens the record.

When the passages do not answer the question, the assistant says so plainly and lists the closest records instead of guessing. The same happens when an answer cites nothing or fails the grounding check. A citation number that names no supplied passage is removed from the answer rather than shown, and a marker the model copies in the wrong form, such as "[N1]", is read as [1]. The grounding check counts the question's own words as supported, so an answer that repeats them ("presented at the Summit") is not refused for it. If an answer cites passages and then adds a closing line saying there is no supported answer, that line is dropped and the cited answer is shown, still subject to the grounding check; a reply that only declines is still treated as a refusal. Both input and output tokens are recorded for each answer.

Access works exactly as for records. A passage from a record you may not open - unpublished, embargoed, classified, restricted, outside your repository permissions, withheld by file screening, carrying redactions, or switched off for AI - is never retrieved, quoted or cited.

On a record page, and in a conversation limited to particular languages, the assistant keeps answering from record descriptions as before. If no passages have been built yet, or none match, it also falls back to the record-level answer.

---

## 4. Conversation History

Every session is persisted to `ahg_ai_chatbot_message`:

| Column | Purpose |
|---|---|
| `session_id` | UUID per browser/user pairing |
| `role` | `user`, `assistant`, or `system` |
| `content` | Message text |
| `sources` | JSON array of supporting record IDs |
| `grounding_score` | Float 0-1 |
| `model` | Which LLM produced the response |
| `tokens_in` / `tokens_out` | Cost tracking |

Click **History** to see the running thread for the current session. Click **Reset** to start a new session (the old one stays in the database for audit).

Your conversation belongs to your account. Heratio always opens your own conversation and nobody else's, whatever the page sends.

---

## 5. Admin Dashboard & Review

Admins can visit **/admin/chatbot** to see:

- Active sessions today
- Total messages this week
- Average grounding score
- Cost (tokens, USD)

The review queue (**/admin/chatbot/review**) shows recent low-grounding responses for spot-check. Cataloguers can flag bad answers; flagged messages feed back into the prompt-tuning workflow.

---

## 6. Privacy & Compliance

- All inferences are logged as `ahg-ai-compliance` receipts (EU AI Act Article 12 audit trail).
- The receipt includes the question, retrieved sources, the response, the model, the grounding score, and the user identity.
- No question or response is sent to any third-party service. The LLM call goes only to the AHG AI Gateway, which routes to internal GPU hosts.
- POPIA / GDPR data subject access requests can be satisfied by querying `ahg_ai_chatbot_message` and `ai_inference_log` by user ID.

---

## 7. Configuration

`config/ahg-ai-chatbot.php`:

| Key | Default | Purpose |
|---|---|---|
| `gateway.endpoint` | from `AI_GATEWAY_URL` | AHG AI gateway base URL |
| `gateway.model` | `qwen3.6:27b` | LLM model name |
| `gateway.think` | false | Reasoning mode (off for qwen3) |
| `retriever.collection` | `heratio_library` | Qdrant collection |
| `retriever.top_k` | 5 | Records per query |
| `retriever.min_score` | 0.30 | Below this, mark response low-confidence |
| `session.message_cap` | 50 | Max messages before forced reset |

### Passage settings (Admin > Settings > Ai chatbot)

| Setting | Default | Purpose |
|---|---|---|
| `chatbot_passages_enabled` | 1 | 1 = answer collection questions from passages; 0 = record-level answers only |
| `chatbot_passage_count` | 8 | Passages given to the model per question |
| `chatbot_passage_words` | 300 | Passage length in words |
| `chatbot_passage_overlap` | 50 | Words shared by neighbouring passages |
| `chatbot_passage_collection` | `heratio_passages` | Qdrant collection for passage vectors |
| `chatbot_passage_temperature` | 0.1 | How freely the model words a passage answer; kept low so it reads answers off the passages |

Build or refresh the passages after OCR or transcription work (an operator task, run as the web server user):

```
php artisan ahg:chatbot-passages                  # every record with file text
php artisan ahg:chatbot-passages --record=123     # one record (repeat the option for more)
php artisan ahg:chatbot-passages --no-embed       # split and store only
php artisan ahg:chatbot-passages --embed-only     # embed passages still waiting
```

Embeddings go through the AHG AI gateway with the same model the chatbot uses for questions. Records that are no longer public lose their passages on the next run.

---

## 8. Limitations

- **Floating widget live (v1.112+).** Auto-injects on every authenticated HTML page via the `InjectChatbotWidget` middleware; the existing `/chatbot` route is still the full-page surface. Disable with `AHG_CHATBOT_WIDGET_ENABLED=false` if you want layout-explicit `@include('ahg-ai-chatbot::widget')` placement instead.
- **Escalation flow live (v1.112+).** "Talk to a librarian" button on the widget writes an `ahg_notification` row addressed to the librarian role with a tracking reference.
- **Policy page live (v1.112+).** Public at `/chatbot/policy` - POPIA / GDPR plain-language notice.
- **Multi-language:** backend handles the languages the gateway model speaks (qwen handles en/af/zu well). Targeted af + en automated regression coverage still pending.
- **Inference receipts already wired** through `ahg-ai-compliance`. The receipt-search UI is part of `ahg-ai-compliance`, not the chatbot module.

---

## 9. Troubleshooting

| Symptom | Likely cause | Fix |
|---|---|---|
| Spinner forever | Gateway model name not loaded | Check `/api/stats` on the gateway; load the model |
| Empty Sources panel | Qdrant collection empty | Run `php artisan ahg:library-qdrant-index` |
| "" empty response | qwen3 + `think:true` ate tokens | Confirm `think:false` in config |
| Low grounding score on factual question | Embedding model drift | Re-embed: `php artisan ahg:embeddings-rebuild` |
| 401 from gateway | API key not provisioned | Check `ahg_settings.ai_gateway_key` |

---

For technical operators, see `docs/reference/ai-chatbot-implementation.md`.
