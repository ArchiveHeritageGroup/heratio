<?php

/**
 * DocumentCopyController - Heratio ahg-media-processing
 *
 * heratio#1834: issue redacted and watermarked copies of a master file, and
 * download them. Routes carry acl:update on the digital object; every action
 * here checks the description's update right again, because an attached
 * object (object_id NULL) is not resolved by the middleware.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgMediaProcessing\Controllers;

use AhgCore\Services\AclService;
use AhgMediaProcessing\Services\DocumentCopyService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DocumentCopyController extends Controller
{
    public function issueRedacted(Request $request, int $id)
    {
        $data = $request->validate([
            'reason' => 'required|string|max:2000',
            'recipient' => 'nullable|string|max:255',
            'purpose' => 'nullable|string|max:2000',
        ]);
        $master = $this->master($id);
        try {
            $copy = DocumentCopyService::issueRedacted($master, $data['reason'], $data['recipient'] ?? null, $data['purpose'] ?? null);
        } catch (\RuntimeException $e) {
            return $this->back($id, 'error', $e->getMessage());
        }

        return $this->back($id, 'success', __('Redacted copy issued from version :v.', ['v' => $copy->source_version]));
    }

    public function issueWatermarked(Request $request, int $id)
    {
        $data = $request->validate([
            'watermark_text' => 'required|string|max:255',
            'recipient' => 'nullable|string|max:255',
            'purpose' => 'nullable|string|max:2000',
        ]);
        $master = $this->master($id);
        try {
            $copy = DocumentCopyService::issueWatermarked($master, $data['watermark_text'], $data['recipient'] ?? null, $data['purpose'] ?? null);
        } catch (\RuntimeException $e) {
            return $this->back($id, 'error', $e->getMessage());
        }

        return $this->back($id, 'success', __('Watermarked copy issued from version :v.', ['v' => $copy->source_version]));
    }

    public function download(int $id, int $copy)
    {
        $master = $this->master($id);
        $row = DocumentCopyService::find($id, $copy);
        abort_unless($row && is_file((string) $row->path), 404);
        DocumentCopyService::recordDownload($master, $row);
        $base = pathinfo((string) $master->name, PATHINFO_FILENAME) ?: 'copy';
        $ext = pathinfo((string) $row->path, PATHINFO_EXTENSION);

        return response()->download($row->path, $base.'-'.$row->kind.'-v'.$row->source_version.'.'.$ext);
    }

    /** The master file, after checking the signed-in user may edit its description. */
    private function master(int $id): object
    {
        $master = DB::table('digital_object')->where('id', $id)->first();
        abort_unless($master && empty($master->parent_id), 404);
        $io = DocumentCopyService::recordIdFor($master);
        abort_unless(auth()->check() && AclService::hasPermission((int) auth()->id(), 'update', $io ?? $id), 403);

        return $master;
    }

    private function back(int $id, string $kind, string $message)
    {
        $to = \Illuminate\Support\Facades\Route::has('media.document')
            ? route('media.document', $id).'#document-copies' : route('io.digitalobject.show', $id);

        return redirect($to)->with($kind, $message);
    }
}
