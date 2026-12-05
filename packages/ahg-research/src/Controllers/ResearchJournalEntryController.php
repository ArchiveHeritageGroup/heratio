<?php

/**
 * ResearchJournalEntryController - Controller for Heratio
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



namespace AhgResearch\Controllers;

use App\Http\Controllers\Controller;
use AhgResearch\Concerns\LogsResearchActivity;
use AhgResearch\Controllers\Concerns\ResearchControllerHelpers;
use AhgResearch\Services\ResearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * ResearchJournalEntryController - the researcher's personal research journal /
 * diary (research_journal_entry).
 *
 * Split out of ResearchJournalController (issue #1270). Distinct feature from
 * the #1105 journal *builder* (journals/issues/articles/TOC) that remains in
 * ResearchJournalController: this is the researcher's personal logbook
 * (journal()/journalEntry()/createJournalEntry()/showJournalEntry()). Uses the
 * shared ResearchControllerHelpers trait (getSidebarData) and the injected
 * ResearchService ($this->service for getResearcherByUserId + sanitizeHtml).
 */
class ResearchJournalEntryController extends Controller
{
    use LogsResearchActivity;
    use ResearchControllerHelpers;

    protected ResearchService $service;

    public function __construct(ResearchService $service)
    {
        $this->service = $service;
    }

    public function journal(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        $researcher = $this->service->getResearcherByUserId(Auth::id());
        if (!$researcher) return redirect()->route('researcher.register');

        $filters = $this->journalFilters($request);
        $query = $this->journalQuery($researcher->id, $filters);

        $entries = $query->orderBy('entry_date', 'desc')->orderBy('created_at', 'desc')->get()->toArray();

        $projects = DB::table('research_project as p')
            ->join('research_project_collaborator as pc', 'p.id', '=', 'pc.project_id')
            ->where('pc.researcher_id', $researcher->id)
            ->where('pc.status', 'accepted')
            ->select('p.id', 'p.title')
            ->orderBy('p.title')->get()->toArray();

        if ($request->isMethod('post') && $request->input('do') === 'create') {
            $content = $this->service->sanitizeHtml($request->input('content', ''));
            if ($content) {
                DB::table('research_journal_entry')->insert([
                    'researcher_id' => $researcher->id,
                    'title' => $request->input('title'),
                    'content' => $content,
                    'content_format' => 'html',
                    'project_id' => $request->input('project_id') ?: null,
                    'entry_type' => $request->input('entry_type') ?: 'manual',
                    'time_spent_minutes' => $request->input('time_spent_minutes') ?: null,
                    'tags' => $request->input('tags'),
                    'entry_date' => $request->input('entry_date') ?: date('Y-m-d'),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                $this->logResearchActivity('create', 'journal_entry', null, $request->input('title'), ['method' => 'ResearchJournalEntryController@journal'], $request->input('project_id') ?: null);
                return redirect()->route('research.journal')->with('success', __('Journal entry created'));
            }
        }

        $journals = DB::table('research_journal')
            ->where('researcher_id', $researcher->id)
            ->orderByDesc('updated_at')->get()->toArray();

        return view('research::research.journal', array_merge(
            $this->getSidebarData('journal'),
            compact('researcher', 'entries', 'projects', 'filters', 'journals'),
            ['entryTypeOptions' => \AhgCore\Support\DropdownOptions::resolve('research_journal_entry_type', [])]
        ));
    }

    public function journalEntry(Request $request, int $id)
    {
        if (!Auth::check()) return redirect()->route('login');
        $researcher = $this->service->getResearcherByUserId(Auth::id());
        if (!$researcher) return redirect()->route('researcher.register');

        $entry = DB::table('research_journal_entry')->where('id', $id)->first();
        if (!$entry || $entry->researcher_id != $researcher->id) abort(404);

        $projects = DB::table('research_project as p')
            ->join('research_project_collaborator as pc', 'p.id', '=', 'pc.project_id')
            ->where('pc.researcher_id', $researcher->id)
            ->where('pc.status', 'accepted')
            ->select('p.id', 'p.title')->orderBy('p.title')->get()->toArray();

        if ($request->isMethod('post')) {
            if ($request->input('form_action') === 'delete') {
                DB::table('research_journal_entry')
                    ->where('id', $id)
                    ->where('researcher_id', $researcher->id)
                    ->delete();
                $this->logResearchActivity('delete', 'journal_entry', $id, $entry->title ?? null, ['method' => 'ResearchJournalEntryController@journalEntry']);
                return redirect()->route('research.journal')->with('success', __('Entry deleted'));
            }
            $content = $this->service->sanitizeHtml($request->input('content', ''));
            DB::table('research_journal_entry')->where('id', $id)->where('researcher_id', $researcher->id)->update([
                'title' => $request->input('title'),
                'content' => $content,
                'content_format' => 'html',
                'project_id' => $request->input('project_id') ?: null,
                'entry_type' => $request->input('entry_type', $entry->entry_type),
                'time_spent_minutes' => $request->input('time_spent_minutes') ?: null,
                'tags' => $request->input('tags'),
                'is_private' => $request->has('is_private') ? 1 : 0,
                'entry_date' => $request->input('entry_date') ?: $entry->entry_date,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $this->logResearchActivity('update', 'journal_entry', $id, $request->input('title', $entry->title ?? null), ['method' => 'ResearchJournalEntryController@journalEntry'], $request->input('project_id') ?: null);
            return redirect()->route('research.journalEntry', $id)->with('success', __('Entry updated'));
        }

        return view('research::research.journal-entry', array_merge(
            $this->getSidebarData('journal'),
            compact('researcher', 'entry', 'projects')
        ));
    }

    public function createJournalEntry()
    {
        if (!Auth::check()) return redirect()->route('login');
        $researcher = $this->service->getResearcherByUserId(Auth::id());
        if (!$researcher) return redirect()->route('researcher.register');

        $projects = DB::table('research_project as p')
            ->join('research_project_collaborator as pc', 'p.id', '=', 'pc.project_id')
            ->where('pc.researcher_id', $researcher->id)
            ->where('pc.status', 'accepted')
            ->select('p.id', 'p.title')
            ->orderBy('p.title')->get()->toArray();

        $filters = ['project_id' => null, 'entry_type' => null, 'date_from' => null, 'date_to' => null, 'search' => null];
        $entries = [];

        $journals = DB::table('research_journal')
            ->where('researcher_id', $researcher->id)
            ->orderByDesc('updated_at')->get()->toArray();

        return view('research::research.journal', array_merge(
            $this->getSidebarData('journal'),
            compact('researcher', 'entries', 'projects', 'filters', 'journals'),
            ['showCreateForm' => true, 'entryTypeOptions' => \AhgCore\Support\DropdownOptions::resolve('research_journal_entry_type', [])]
        ));
    }

    public function showJournalEntry(int $id)
    {
        if (!Auth::check()) return redirect()->route('login');
        return redirect()->route('research.journalEntry', $id);
    }

    /** The journal page's filters, shared with the export so both list the same entries. */
    private function journalFilters(Request $request): array
    {
        return [
            'project_id' => $request->input('project_id'),
            'entry_type' => $request->input('entry_type'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'search' => $request->input('q'),
        ];
    }

    /** This researcher's own journal entries, narrowed by the filters. */
    private function journalQuery(int $researcherId, array $filters)
    {
        $query = DB::table('research_journal_entry')
            ->where('research_journal_entry.researcher_id', $researcherId);

        if ($filters['project_id']) $query->where('research_journal_entry.project_id', $filters['project_id']);
        if ($filters['entry_type']) $query->where('research_journal_entry.entry_type', $filters['entry_type']);
        if ($filters['date_from']) $query->where('research_journal_entry.entry_date', '>=', $filters['date_from']);
        if ($filters['date_to']) $query->where('research_journal_entry.entry_date', '<=', $filters['date_to']);
        if ($filters['search']) {
            $query->where(function ($q) use ($filters) {
                $q->where('research_journal_entry.title', 'LIKE', '%' . $filters['search'] . '%')
                  ->orWhere('research_journal_entry.content', 'LIKE', '%' . $filters['search'] . '%');
            });
        }

        return $query;
    }

    /**
     * Export the signed-in researcher's own journal, with the page's current
     * filters. CSV downloads; PDF is a printable page (Print / Save as PDF),
     * the same way the other research exports produce PDFs.
     */
    public function exportJournal(Request $request)
    {
        $request->validate([
            'format' => 'nullable|string|in:csv,pdf',
            'project_id' => 'nullable|integer|min:1',
            'entry_type' => 'nullable|string|max:108',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'q' => 'nullable|string|max:255',
        ]);
        $researcher = $this->service->getResearcherByUserId(Auth::id());
        if (!$researcher) return redirect()->route('researcher.register');

        $filters = $this->journalFilters($request);
        $entries = $this->journalQuery($researcher->id, $filters)
            ->leftJoin('research_project as p', 'p.id', '=', 'research_journal_entry.project_id')
            ->select('research_journal_entry.*', 'p.title as project_title')
            ->orderBy('entry_date', 'desc')->orderBy('research_journal_entry.created_at', 'desc')
            ->get();

        $this->logResearchActivity('export', 'journal_entry', null, 'Journal export', ['format' => $request->input('format', 'csv'), 'count' => $entries->count()]);

        if ($request->input('format', 'csv') === 'csv') {
            // Cells that start like a formula are prefixed so a spreadsheet shows them as text.
            $cell = fn ($v) => (is_string($v) && $v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) ? "'" . $v : $v;

            return response()->streamDownload(function () use ($entries, $cell) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Date', 'Title', 'Type', 'Project', 'Time spent (minutes)', 'Tags', 'Content', 'Created']);
                foreach ($entries as $e) {
                    $text = trim(html_entity_decode(strip_tags((string) $e->content), ENT_QUOTES | ENT_HTML5));
                    fputcsv($out, array_map($cell, [$e->entry_date, $e->title, $e->entry_type, $e->project_title, $e->time_spent_minutes, $e->tags, $text, $e->created_at]));
                }
                fclose($out);
            }, 'research-journal-' . date('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $entries->transform(function ($e) {
            $e->content = $this->service->sanitizeHtml((string) $e->content);

            return $e;
        });

        return view('research::research.export-journal-pdf', compact('entries', 'researcher'));
    }
}
