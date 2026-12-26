<?php

/**
 * ListenController - Controller for Heratio
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 */

namespace AhgAiServices\Controllers;

use AhgAiServices\Services\ListenService;
use AhgAiServices\Services\TtsService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * heratio#1853 - listen to a description or a transcription.
 *
 * script: the text the viewer may hear, as numbered segments (JSON).
 * audio:  one segment synthesised by the AI gateway voice for its language.
 * Both rebuild the text on the server from the record; no text is accepted
 * from the client. voices: the administrator's language-to-voice mapping.
 */
class ListenController extends Controller
{
    public function __construct(private ListenService $listen) {}

    public function script(Request $request, string $slug)
    {
        abort_unless($this->listen->enabled(), 404);
        $io = $this->listen->resolveRecord($slug);
        $script = $this->listen->script($io, ...$this->params($request));
        unset($script['voice']);
        $script['message'] = $this->message($script);

        return response()->json($script)->header('Cache-Control', 'private, no-store');
    }

    public function audio(Request $request, string $slug)
    {
        abort_unless($this->listen->enabled(), 404);
        $seg = (int) $request->validate(['seg' => 'required|integer|min:0|max:2000'])['seg'];
        $io = $this->listen->resolveRecord($slug);
        $script = $this->listen->script($io, ...$this->params($request));
        if (! $script['has_voice']) {
            return response()->json(['message' => $this->message($script)], 409);
        }
        $segment = $script['segments'][$seg] ?? null;
        abort_if($segment === null, 404);

        $audio = app(TtsService::class)->synthesize($segment['text'], $script['voice']);
        if ($audio === null) {
            return response()->json(['message' => __('Speech is not available right now. Please try again later.')], 503);
        }

        return response($audio, 200, ['Content-Type' => 'audio/wav', 'Cache-Control' => 'private, max-age=3600']);
    }

    public function voices()
    {
        return view('ahg-ai-services::listen.voices', [
            'voices' => $this->listen->voices(),
            'cultures' => $this->listen->knownCultures(),
        ]);
    }

    public function saveVoices(Request $request)
    {
        $data = $request->validate([
            'rows' => 'array',
            'rows.*.culture' => ['nullable', 'string', 'max:16', 'regex:/^[a-z]{2,3}([_-][A-Za-z0-9]{2,8})?$/'],
            'rows.*.voice' => 'nullable|string|max:191',
            'rows.*.note' => 'nullable|string|max:255',
            'rows.*.is_active' => 'nullable|boolean',
        ]);
        $this->listen->saveVoices($data['rows'] ?? []);

        return redirect()->route('admin.ai.listen.voices')->with('status', __('Voices saved.'));
    }

    /** [part, culture, page] from the query, validated. */
    private function params(Request $request): array
    {
        $v = $request->validate([
            'part' => 'nullable|in:description,transcription',
            'culture' => ['nullable', 'string', 'max:16', 'regex:/^[a-z]{2,3}([_-][A-Za-z0-9]{2,8})?$/'],
            'page' => 'nullable|integer|min:1|max:10000',
        ]);

        return [$v['part'] ?? 'description', $v['culture'] ?? null, (int) ($v['page'] ?? 1)];
    }

    private function message(array $script): ?string
    {
        if ($script['segments'] === []) {
            return $script['part'] === 'transcription'
                ? __('This record has no approved transcription to read aloud.')
                : __('There is no text you can listen to in this language.');
        }

        return $script['has_voice'] ? null
            : __('No voice is set up for :language yet, so this text cannot be read aloud.', ['language' => $script['language']]);
    }
}
