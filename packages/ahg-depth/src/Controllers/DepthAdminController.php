<?php

/**
 * DepthAdminController - depth pop-out review, batches, uploads and settings
 * (heratio#1857). Staff who may edit records (acl:update) review, queue and
 * upload; settings sit behind the administrator gate.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDepth\Controllers;

use AhgCore\Services\AhgSettingsService;
use AhgCore\Services\AiOptOutService;
use AhgCore\Support\DropdownOptions;
use AhgDepth\Engines\GatewayDepthEngine;
use AhgDepth\Jobs\GenerateDepthMapJob;
use AhgDepth\Services\DepthEligibility;
use AhgDepth\Services\DepthMapService;
use AhgDepth\Services\DepthSettings;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DepthAdminController extends Controller
{
    public const STATUSES = ['queued' => 'Queued', 'processing' => 'Processing', 'ready' => 'Ready', 'failed' => 'Failed', 'skipped' => 'Skipped'];

    public const REVIEWS = ['pending' => 'Waiting for review', 'accepted' => 'Accepted - shown', 'disabled' => 'Switched off'];

    public const SOURCES = ['gateway' => 'AI gateway', 'manual' => 'Uploaded by staff'];

    public function __construct(private DepthMapService $depth, private DepthEligibility $eligibility) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'review_status' => ['nullable', Rule::in(array_keys(self::REVIEWS))],
            'source' => ['nullable', Rule::in(array_keys(self::SOURCES))],
            'batch_ref' => ['nullable', 'string', 'max:64'],
        ]);

        return view('ahg-depth::index', [
            'rows' => $this->depth->listing($filters),
            'counts' => $this->depth->counts(),
            'filters' => $filters,
            'lookups' => $this->lookups(),
            'enabled' => DepthSettings::enabled(),
            'aiEnabled' => DepthSettings::aiEnabled(),
            'gpuHours' => DepthSettings::gpuHours(),
            'gatewayUrl' => app(GatewayDepthEngine::class)->url(),
        ]);
    }

    public function queueBatch(Request $request)
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(['collection', 'records'])],
            'target' => ['required', 'string', 'max:20000'],
        ]);
        if (! DepthSettings::aiEnabled()) {
            return back()->with('error', __('Depth maps through AI are switched off. Switch them on in the settings, or upload depth maps by hand.'));
        }
        $ids = $this->resolveIds($data['target']);
        if ($ids === []) {
            return back()->withInput()->with('error', __('No records found for what you entered.'));
        }
        $r = $data['mode'] === 'collection'
            ? $this->depth->queueCollection($ids[0], (int) auth()->id())
            : $this->depth->queueRecords($ids, (int) auth()->id());

        return redirect()->route('depth.admin.index', ['batch_ref' => $r['batch']])->with('success', __(
            'Queued :q images, skipped :s, :n records without an image (batch :b). The queue is worked by day (06:00-18:00 SAST) by the scheduled job "depth-generate", or run: php artisan ahg:depth-generate --batch=:b',
            ['q' => $r['queued'], 's' => $r['skipped'], 'n' => $r['no_image'], 'b' => $r['batch']]
        ));
    }

    public function show(int $id)
    {
        $do = $this->eligibility->master($id);
        abort_unless($do, 404);
        $row = $this->depth->row($id);
        $slug = DB::table('slug')->where('object_id', $do->object_id)->value('slug');

        return view('ahg-depth::show', [
            'do' => $do,
            'row' => $row,
            'slug' => $slug,
            'title' => (string) DB::table('information_object_i18n')->where('id', $do->object_id)->orderByRaw("culture = 'en' DESC")->value('title'),
            'documentReason' => $this->eligibility->documentReason($do),
            'restriction' => $this->eligibility->restriction((int) $do->object_id),
            'optOut' => AiOptOutService::isExcluded((int) $do->object_id) ? AiOptOutService::message((int) $do->object_id) : null,
            'sendRefusal' => $this->eligibility->sendRefusal($do, $row),
            'preview' => $row ? $this->depth->panel((int) $do->object_id, true) : null,
            'lookups' => $this->lookups(),
            'maxKb' => DepthSettings::maxUploadKb(),
            'gpuHours' => DepthSettings::gpuHours(),
        ]);
    }

    public function generate(int $id)
    {
        $do = $this->eligibility->master($id);
        abort_unless($do, 404);
        $r = $this->depth->queue($do, (int) auth()->id());
        if (! $r['queued']) {
            return back()->with('error', $r['reason']);
        }
        if (! DepthSettings::gpuHours()) {
            return back()->with('success', __('Queued. The GPUs are off at night; the depth map is made after 06:00 SAST.'));
        }
        GenerateDepthMapJob::dispatch($r['id']);
        $row = $this->depth->find($r['id']);

        return back()->with($row && $row->status === 'ready' ? 'success' : 'info', match ((string) ($row->status ?? '')) {
            'ready' => __('The depth map is ready. Preview it and accept it to show the Depth view.'),
            'failed' => __('The depth map could not be made: :e', ['e' => (string) $row->error]),
            'skipped' => __('Skipped: :e', ['e' => (string) $row->error]),
            default => __('Queued. :e', ['e' => (string) ($row->error ?? '')]),
        });
    }

    public function upload(Request $request, int $id)
    {
        $do = $this->eligibility->master($id);
        abort_unless($do, 404);
        $request->validate([
            'depth_file' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'mimetypes:image/png,image/jpeg,image/webp',
                'max:'.DepthSettings::maxUploadKb(), 'dimensions:min_width=16,min_height=16,max_width=12000,max_height=12000'],
        ]);
        $rowId = $this->depth->uploadManual($do, $request->file('depth_file'), (int) auth()->id());
        if (! $rowId) {
            return back()->with('error', __('The file could not be read as an image or stored.'));
        }

        return back()->with('success', __('Depth map uploaded and accepted.'));
    }

    public function review(Request $request, int $id)
    {
        $data = $request->validate(['action' => ['required', Rule::in(['accept', 'disable', 'reset', 'include', 'exclude'])]]);
        $do = $this->eligibility->master($id);
        abort_unless($do, 404);
        $row = $this->depth->row($id) ?? ($data['action'] === 'include' ? $this->depth->blank($do, (int) auth()->id()) : null);
        abort_unless($row, 404);
        if ($data['action'] === 'accept' && (string) $row->status !== 'ready') {
            return back()->with('error', __('There is no depth map to accept yet.'));
        }
        $this->depth->review($row, $data['action'], (int) auth()->id());

        return back()->with('success', __('Saved.'));
    }

    public function destroy(int $id)
    {
        $row = $this->depth->row($id);
        abort_unless($row, 404);
        $this->depth->delete($row);

        return redirect()->route('depth.admin.index')->with('success', __('Depth map removed.'));
    }

    public function settings()
    {
        return view('ahg-depth::settings', [
            'enabled' => DepthSettings::enabled(),
            'aiEnabled' => AhgSettingsService::getBool('depth_ai_enabled', false),
            'path' => DepthSettings::gatewayPath(),
            'model' => DepthSettings::model(),
            'licences' => implode(',', DepthSettings::allowedLicences()),
            'requireReview' => DepthSettings::requireReview(),
            'threshold' => DepthSettings::textThreshold(),
            'terms' => (string) AhgSettingsService::get('depth_exclude_terms', DepthSettings::DEFAULT_EXCLUDE_TERMS),
            'strength' => DepthSettings::strength(),
            'batchLimit' => DepthSettings::batchLimit(),
            'maxKb' => DepthSettings::maxUploadKb(),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $d = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'ai_enabled' => ['nullable', 'boolean'],
            'require_review' => ['nullable', 'boolean'],
            'gateway_path' => ['required', 'string', 'max:191', 'regex:#^/[A-Za-z0-9/_.-]*$#'],
            'model' => ['required', 'string', 'max:191', 'regex:#^[A-Za-z0-9._/:-]+$#'],
            'licences' => ['required', 'string', 'max:500', 'regex:#^[A-Za-z0-9.,+ -]+$#'],
            'text_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'exclude_terms' => ['nullable', 'string', 'max:2000'],
            'strength' => ['required', 'integer', 'min:5', 'max:100'],
            'batch_limit' => ['required', 'integer', 'min:1', 'max:5000'],
            'max_upload_kb' => ['required', 'integer', 'min:64', 'max:51200'],
        ]);
        $g = DepthSettings::GROUP;
        foreach (['enabled' => 'depth_enabled', 'ai_enabled' => 'depth_ai_enabled', 'require_review' => 'depth_require_review'] as $field => $key) {
            AhgSettingsService::set($key, ! empty($d[$field]) ? '1' : '0', $g);
        }
        AhgSettingsService::set('depth_gateway_path', $d['gateway_path'], $g);
        AhgSettingsService::set('depth_model', $d['model'], $g);
        AhgSettingsService::set('depth_allowed_licences', strtolower(preg_replace('/\s+/', '', $d['licences'])), $g);
        AhgSettingsService::set('depth_text_threshold', (string) $d['text_threshold'], $g);
        AhgSettingsService::set('depth_exclude_terms', trim((string) ($d['exclude_terms'] ?? '')), $g);
        AhgSettingsService::set('depth_strength', (string) $d['strength'], $g);
        AhgSettingsService::set('depth_batch_limit', (string) $d['batch_limit'], $g);
        AhgSettingsService::set('depth_max_upload_kb', (string) $d['max_upload_kb'], $g);
        AhgSettingsService::clearCache();

        return back()->with('success', __('Settings saved.'));
    }

    private function lookups(): array
    {
        return [
            'status' => DropdownOptions::known('depth_map_status', self::STATUSES),
            'review' => DropdownOptions::known('depth_review_status', self::REVIEWS),
            'source' => DropdownOptions::known('depth_map_source', self::SOURCES),
        ];
    }

    /** @return int[] record ids from ids or slugs separated by commas, spaces or new lines */
    private function resolveIds(string $raw): array
    {
        $ids = [];
        foreach (preg_split('/[\s,;]+/', trim($raw)) ?: [] as $v) {
            if ($v === '') {
                continue;
            }
            $id = ctype_digit($v) ? (int) $v : (int) DB::table('slug')->where('slug', $v)->value('object_id');
            if ($id > 1 && DB::table('information_object')->where('id', $id)->exists()) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }
}
