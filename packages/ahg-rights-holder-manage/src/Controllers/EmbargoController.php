<?php

/**
 * EmbargoController - Controller for Heratio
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
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace AhgRightsHolderManage\Controllers;

use AhgCore\Services\UploadFolders;
use AhgCore\Support\I18nFallback;
use AhgExtendedRights\Services\EmbargoService;
use AhgExtendedRights\Services\ExtendedRightsService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmbargoController extends Controller
{
    public function __construct(protected EmbargoService $embargoes, protected ExtendedRightsService $rights) {}

    public function index()
    {
        return view('ahg-rights-holder-manage::embargo.index', [
            'activeEmbargoes' => $this->rights->embargoQuery('active')->paginate(50),
            'pendingEmbargoes' => $this->rights->embargoQuery('pending')->get(),
            'expiringEmbargoes' => $this->rights->getExpiringEmbargoes(30),
            'formOptions' => $this->rights->getFormOptions(),
        ]);
    }

    public function create(int $objectId)
    {
        $resource = $this->record($objectId, 'update');
        if ($open = $this->embargoes->getOpenEmbargo($objectId)) {
            return redirect()->route('embargo.show', $open->id)->with('error', __('This record already has an embargo.'));
        }

        // heratio#1541: closure tables, not the nested set.
        $descendantCount = count(app(\AhgCore\Services\HierarchyQueryService::class)->descendantIds('information_object', $objectId, false));
        $embargoTypes = $this->rights->getFormOptions()['embargo_type_options'];

        return view('ahg-rights-holder-manage::embargo.add', compact('resource', 'objectId', 'descendantCount', 'embargoTypes'));
    }

    public function store(Request $request, int $objectId)
    {
        $this->record($objectId, 'update');
        $data = $request->validate([
            'embargo_type' => ['required', 'string', Rule::in(array_keys($this->rights->getFormOptions()['embargo_type_options']))],
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'reason' => 'nullable|string|max:5000',
            'public_message' => 'nullable|string|max:5000',
            'notes' => 'nullable|string|max:5000',
            'notify_days_before' => 'nullable|integer|min:1|max:365',
        ]);
        $data['is_perpetual'] = $request->boolean('is_perpetual') || empty($data['end_date']) ? 1 : 0;
        if ($data['is_perpetual']) {
            $data['end_date'] = null;
        }
        $data['notify_on_expiry'] = $request->boolean('notify_on_expiry') ? 1 : 0;
        $data['notify_days_before'] = $data['notify_days_before'] ?? 30;
        $data += ['object_id' => $objectId, 'created_by' => auth()->id()];

        $result = $this->embargoes->createEmbargoWithPropagation($objectId, $data, $request->boolean('apply_to_children'));
        $message = __('Embargo saved on :count record(s).', ['count' => $result['created']]);
        if ($result['skipped'] > 0) {
            $message .= ' '.__(':count record(s) left as they were: they have their own embargo or you may not change them.', ['count' => $result['skipped']]);
        }
        if ($result['failed'] > 0) {
            $message .= ' '.__(':count record(s) failed.', ['count' => $result['failed']]);
        }

        return redirect()->route('embargo.index')->with($result['created'] ? 'success' : 'error', $message);
    }

    public function show(int $id)
    {
        $embargo = $this->embargo($id, 'read');

        return view('ahg-rights-holder-manage::embargo.view', [
            'embargo' => (array) $embargo,
            'resource' => $this->record((int) $embargo->object_id, 'read'),
            'exceptions' => $this->embargoes->getExceptions($id),
            'history' => $this->embargoes->history($id),
            'formOptions' => $this->rights->getFormOptions(),
        ]);
    }

    public function liftForm(int $id)
    {
        $embargo = $this->embargo($id, 'update');
        $resource = $this->record((int) $embargo->object_id, 'update');
        $formOptions = $this->rights->getFormOptions();

        return view('ahg-rights-holder-manage::embargo.lift', compact('embargo', 'resource', 'formOptions'));
    }

    public function lift(Request $request, int $id)
    {
        $this->embargo($id, 'update');
        $request->validate(['lift_reason' => 'nullable|string|max:5000']);
        $ok = $this->embargoes->liftEmbargo($id, (int) auth()->id(), (string) $request->input('lift_reason'));

        return redirect()->route('embargo.index')->with($ok ? 'success' : 'error',
            $ok ? __('Embargo lifted successfully.') : __('This embargo was already lifted.'));
    }

    /** SECURITY: an embargo follows its record: 404 when that may not be read, 403 when not $action it. */
    private function embargo(int $id, string $action): object
    {
        $embargo = DB::table('embargo')->where('id', $id)->first();
        abort_unless($embargo, 404);
        UploadFolders::authorise((int) $embargo->object_id, $action);

        return $embargo;
    }

    private function record(int $objectId, string $action): object
    {
        UploadFolders::authorise($objectId, $action);

        return (object) [
            'id' => $objectId,
            'title' => I18nFallback::value('information_object_i18n', $objectId, 'title'),
            'slug' => DB::table('slug')->where('object_id', $objectId)->value('slug'),
        ];
    }
}
