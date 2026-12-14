<?php

namespace AhgCore\Commands;

use AhgExtendedRights\Services\EmbargoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class EmbargoProcessCommand extends Command
{
    protected $signature = 'ahg:embargo-process
        {--dry-run : Show what would be processed without making changes}
        {--notify-only : Only send notifications, do not lift embargoes}
        {--lift-only : Only lift expired embargoes, do not send notifications}
        {--system-user-id=1 : User id to credit lifts to in audit log}';

    protected $description = 'Process and lift expired embargoes; send pre-expiry notifications';

    public function handle(EmbargoService $svc): int
    {
        $dry = (bool) $this->option('dry-run');
        $notifyOnly = (bool) $this->option('notify-only');
        $liftOnly = (bool) $this->option('lift-only');

        $expired = DB::table('embargo')
            ->where('status', 'active')
            ->where('is_perpetual', 0)
            ->whereNotNull('end_date')
            ->where('end_date', '<', now()->toDateString())
            ->get(['id', 'object_id', 'end_date']);
        $this->info("expired active embargoes: {$expired->count()}");

        $lifted = 0;
        if (! $notifyOnly) {
            foreach ($expired as $e) {
                if ($dry) {
                    $this->line("  would lift embargo id={$e->id} object={$e->object_id} (end_date={$e->end_date})");
                    $lifted++;

                    continue;
                }
                if ($svc->liftEmbargo((int) $e->id, (int) $this->option('system-user-id'), 'auto-lifted at expiry')) {
                    $lifted++;
                }
            }
        }

        $notified = 0;
        if (! $liftOnly) {
            // Each embargo is reminded once, its own number of days before the end.
            $expiring = DB::table('embargo')
                ->tap(fn ($q) => \AhgCore\Support\EmbargoScope::current($q))
                ->where(fn ($q) => $q->where('notify_on_expiry', 1)->orWhereNull('notify_on_expiry'))
                ->where(fn ($q) => $q->where('notification_sent', 0)->orWhereNull('notification_sent'))
                ->whereRaw('end_date <= DATE_ADD(CURDATE(), INTERVAL COALESCE(notify_days_before, 30) DAY)')
                ->get();
            $this->info("embargoes due a reminder: {$expiring->count()}");
            $mailer = app(\AhgExtendedRights\Services\EmbargoNotificationService::class);
            foreach ($expiring as $e) {
                if ($dry) {
                    $this->line("  would notify embargo id={$e->id}");
                    $notified++;

                    continue;
                }
                $days = (int) now()->startOfDay()->diffInDays($e->end_date, false);
                if ($mailer->sendExpiryNotification($e, $days, staffOnly: true)) {
                    $notified++;
                }
            }
        }

        $this->info("done; lifted={$lifted} notified={$notified}".($dry ? ' (dry-run)' : ''));

        return self::SUCCESS;
    }
}
