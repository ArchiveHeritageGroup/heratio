<?php

/**
 * DocumentController - Heratio ahg-media-processing
 *
 * heratio#1834: the document view of a master digital object - versions,
 * check-out and check-in (through the existing check-out routes), compare,
 * restore, an administrator breaking a check-out, document state and the
 * derivatives with the version each came from.
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgMediaProcessing\Controllers;

use AhgCore\Services\AclService;
use AhgCore\Services\DigitalObjectService;
use AhgCore\Services\FileVersionService;
use AhgCore\Services\MediaCheckedOutException;
use AhgCore\Services\MediaCheckoutService;
use AhgMediaProcessing\Services\DocumentService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    public function show(Request $request, int $id)
    {
        $master = $this->master($id, 'read');
        $versions = DocumentService::versions($master);
        $request->validate([
            'a' => ['nullable', 'string', 'max:20', Rule::in($versions->pluck('label')->all())],
            'b' => ['nullable', 'string', 'max:20', Rule::in($versions->pluck('label')->all())],
        ]);
        $diff = null;
        $compared = null;
        if ($request->filled('a') && $request->filled('b') && $request->input('a') !== $request->input('b')) {
            $a = $versions->firstWhere('label', $request->input('a'));
            $b = $versions->firstWhere('label', $request->input('b'));
            $compared = [$a->label, $b->label];
            $diff = DocumentService::compare($a, $b) ?? false; // false = no text to compare
        }
        $ioId = (int) ($master->object_id ?? 0);

        return view('ahg-media-processing::document.show', [
            'master' => $master,
            'title' => $ioId ? (DB::table('information_object_i18n')->where('id', $ioId)->where('culture', app()->getLocale())->value('title')
                ?? DB::table('information_object_i18n')->where('id', $ioId)->whereNotNull('title')->value('title')) : null,
            'slug' => $ioId ? DB::table('slug')->where('object_id', $ioId)->value('slug') : null,
            'versions' => $versions,
            'currentVersion' => MediaCheckoutService::currentVersion((int) $master->id),
            'lock' => MediaCheckoutService::active((int) $master->id),
            'canEdit' => DocumentService::allows($master, 'update'),
            'isAdmin' => AclService::isAdministrator(auth()->user()),
            'states' => DocumentService::states(),
            'state' => DocumentService::state((int) $master->id),
            'stateHistory' => DocumentService::stateHistory((int) $master->id),
            'derivatives' => DocumentService::derivatives($master),
            'diff' => $diff,
            'compared' => $compared,
        ]);
    }

    public function restore(Request $request, int $id)
    {
        $master = $this->master($id, 'update');
        $data = $request->validate(['version_id' => ['required', 'integer', Rule::exists(FileVersionService::TABLE, 'id')->where('digital_object_id', $master->id)]]);
        try {
            $v = FileVersionService::restore((int) $data['version_id']);
        } catch (MediaCheckedOutException $e) {
            return $this->back($id, 'error', __('Checked out by :user: it cannot be restored until it is checked in.', ['user' => $e->checkout->username ?? '#'.$e->checkout->user_id]));
        } catch (\RuntimeException $e) {
            return $this->back($id, 'error', $e->getMessage());
        }

        return $v
            ? $this->back($id, 'success', __('Restored as version :v.', ['v' => $v->version_major.'.'.$v->version_minor]))
            : $this->back($id, 'error', __('That version cannot be restored: it is current or its file is missing.'));
    }

    public function breakLock(Request $request, int $id)
    {
        $master = $this->master($id, 'read');
        abort_unless(AclService::isAdministrator(auth()->user()), 403);
        $data = $request->validate(['reason' => 'required|string|min:3|max:900']);
        try {
            $lock = DocumentService::breakLock($master, $data['reason']);
        } catch (\RuntimeException $e) {
            return $this->back($id, 'error', $e->getMessage());
        }

        return $this->back($id, 'success', __('The check-out by :user was broken.', ['user' => $lock->username ?? '#'.$lock->user_id]));
    }

    public function state(Request $request, int $id)
    {
        $master = $this->master($id, 'update');
        $data = $request->validate([
            'state' => ['required', 'string', 'max:30', Rule::in(array_keys(DocumentService::states()))],
            'note' => 'nullable|string|max:1000',
        ]);
        DocumentService::setState($master, $data['state'], $data['note'] ?? null);

        return $this->back($id, 'success', __('Document state changed.'));
    }

    public function regenerate(int $id)
    {
        $master = $this->master($id, 'update');
        DigitalObjectService::refreshDerivatives((int) $master->id);

        return $this->back($id, 'success', __('Derivatives are being made again from the current version.'));
    }

    private function master(int $id, string $action): object
    {
        $master = DocumentService::master($id);
        abort_unless($master, 404);
        abort_unless(DocumentService::allows($master, $action), $action === 'read' ? 404 : 403);

        return $master;
    }

    private function back(int $id, string $kind, string $message)
    {
        return redirect()->route('media.document', $id)->with($kind, $message);
    }
}
