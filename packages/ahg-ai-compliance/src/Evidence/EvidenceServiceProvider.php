<?php
/**
 * Heratio - provable archive wiring (heratio#1850): routes, the record AI
 * history panel composer, and policy versioning on every policy save.
 *
 * @copyright Copyright (c) 2026, Plain Sailing Information Systems
 * @author    Johan Pieterse <johan@plainsailingisystems.co.za>
 * @license   AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace AhgAiCompliance\Evidence;

use AhgAiCompliance\Models\AiOversightPolicy;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

final class EvidenceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PolicyVersionService::class);
        $this->app->singleton(EvidenceAccess::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../../routes/evidence.php');

        // Keep every version of a review policy, so a bundle can name the one in force on a date.
        AiOversightPolicy::saved(function (AiOversightPolicy $policy) {
            try {
                $this->app->make(PolicyVersionService::class)->record($policy->getAttributes());
            } catch (Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('[ai-evidence] policy version not recorded: '.$e->getMessage());
            }
        });

        // The panel gets its data here, so the Blade partial runs no queries.
        View::composer('ahg-ai-compliance::evidence._panel', function ($view) {
            $id = (int) ($view->getData()['objectId'] ?? 0);
            $access = $this->app->make(EvidenceAccess::class);
            $visible = $id > 0 && $access->canSeePanel($id);
            $history = $visible ? $this->app->make(RecordAiHistoryService::class) : null;
            $items = $history ? $history->contributions($id) : [];
            $showNames = $visible && $access->showNames($id);
            $names = $showNames ? $history->names(array_column(array_column($items, 'review'), 'reviewer_id')) : [];
            $view->with([
                'aiEvidenceVisible' => $visible,
                'aiEvidenceItems' => $items,
                'aiEvidenceNames' => $names,
                'aiEvidenceShowNames' => $showNames,
                'aiEvidenceCanDownload' => $visible && $access->canDownload($id),
            ]);
        });
    }
}
