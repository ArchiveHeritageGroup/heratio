# Depth estimation - gateway route contract

Heratio issue: heratio#1857 (depth pop-out for photographs). This page is for the AI gateway owner. It says what Heratio sends to a depth-estimation route and what it expects back, so the route can be added. Heratio already speaks this contract. On 27 December 2026 the gateway's published route list (`/openapi.json`) had no depth route and `POST /ai/v1/vision/depth` answered 404, so until the route exists every image stays queued and nothing is lost.

## Route

`POST https://ai.theahg.co.za/ai/v1/vision/depth`

The host comes from the gateway URL Heratio already uses for other AI calls (the `ai_services_api_url` setting, else `HERATIO_AI_GATEWAY_URL`). The path is the `depth_gateway_path` setting (Admin - Depth pop-out - Settings), default `/ai/v1/vision/depth`, so a route under another name needs no code change.

Heratio never calls a GPU node directly. The gateway picks the node; the RTX 3090 on .76 is the natural home. Heratio only sends work between 06:00 and 18:00 SAST, when the GPUs are on.

## Request

Headers: `Authorization: Bearer <gateway API key>` (the key every Heratio gateway client uses), `Content-Type: application/json`, `Accept: application/json`.

```json
{
  "image": "<base64 of the image file>",
  "filename": "reference_harbour.jpg",
  "model": "depth-anything-v2-small",
  "output": "png"
}
```

- `image` is JPEG, PNG or WebP, normally the reference copy (about 480 pixels wide), never more than 25 MB.
- `model` is the `depth_model` setting. The gateway may map it to whatever it serves, but must report what it actually used.
- Timeout on the Heratio side: 120 seconds.

## Response (200)

```json
{
  "depth_png": "<base64 PNG>",
  "width": 480,
  "height": 360,
  "model": "depth-anything-v2-small",
  "model_version": "2.0.1",
  "licence": "apache-2.0"
}
```

- `depth_png` is a greyscale PNG (8 or 16 bit), the same aspect ratio as the input, **light = near, dark = far**, normalised to the full range. Relative depth is enough; metric depth is not needed.
- `model` and `model_version` are stored with each depth map and in the inference receipt.
- `licence` is an SPDX id. Heratio refuses and does not store a map whose licence is not on its allowed list (default `apache-2.0, mit, bsd-2-clause, bsd-3-clause`). Depth Anything V2 Small is Apache-2.0; the Base and Large checkpoints are CC-BY-NC-4.0 and would be refused. MiDaS (MIT) also qualifies.

## Errors

- 404: route not deployed. Heratio logs this once a day, keeps the image queued and stops the run.
- 401, 403, 408, 429 and any 5xx: treated as "service unavailable"; the image stays queued for the next run.
- Any other 4xx: this image is refused; Heratio marks it failed with the status code.
- A 200 without a decodable PNG in `depth_png` is marked failed.

## What Heratio does around the call

Records that opted out of AI, records under a community protocol, ICIP restriction, ODRL policy, embargo or security classification, images with redactions and files waiting for privacy screening are never sent. Each successful call writes an `ahg_ai_inference` row (service `DEPTH`) and a signed inference receipt (service `depth_estimation`).
