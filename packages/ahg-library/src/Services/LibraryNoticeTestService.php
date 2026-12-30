<?php

/**
 * LibraryNoticeTestService - "Send a test" for overdue notice templates
 * (#1474 item 2: proof that a channel really delivers).
 *
 * Renders a template against sample tokens and pushes it down the template's
 * own channel to a recipient the librarian chooses: email through the mailer,
 * SMS through the same deliverable gateway the overdue run uses, print as a
 * one-page PDF in the print-run layout. Every attempt is kept in
 * library_notice_test, never in library_overdue_notice_log, so a test cannot stop a
 * real notice from going to a patron.
 *
 * @author    Johan Pieterse
 * @copyright Plain Sailing Information Systems
 * @license   AGPL-3.0-or-later
 */

namespace AhgLibrary\Services;

use Dompdf\Dompdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class LibraryNoticeTestService
{
    public const TABLE = 'library_notice_test';

    public function __construct(
        private LibraryOverdueNoticeService $notices,
        private LibraryNoticeChannelService $channels,
    ) {
    }

    /** Sample tokens shared by the editor preview and the test send. */
    public static function sampleTokens(): array
    {
        return [
            'patron_name'  => 'Jane Doe',
            'title'        => 'The Art of Cataloguing',
            'barcode'      => 'CPY-000123',
            'due_date'     => now()->subDays(9)->toDateString(),
            'days_overdue' => '9',
            'currency'     => 'ZAR',
            'fine_per_day' => '0.50',
            'fine_amount'  => '4.50',
            'library_name' => config('app.name', 'Library'),
            'branch_name'  => config('app.name', 'Library'),
            'expiry_date'  => now()->addDays(5)->toDateString(),
        ];
    }

    /**
     * Send one test of the saved template.
     *
     * @return array{status:string, error:?string, pdf:?string}
     */
    public function send(object $template, ?string $recipient, ?int $userId): array
    {
        $rendered = $this->notices->render($template, self::sampleTokens());
        $rendered['subject'] = __('[Test]') . ' ' . $rendered['subject'];
        $pdf = null;

        try {
            switch ($template->channel) {
                case 'email':
                    Mail::raw($rendered['body'], function ($m) use ($recipient, $rendered) {
                        $m->to($recipient)->subject($rendered['subject']);
                    });
                    [$status, $error] = ['sent', null];
                    break;

                case 'sms':
                    $gateway = $this->channels->deliverableSmsGateway();
                    if ($gateway === null) {
                        [$status, $error] = ['failed', __('No SMS gateway is configured, so nothing was sent.')];
                        break;
                    }
                    $body = mb_substr($rendered['subject'] . "\n" . $rendered['body'], 0, LibraryOverdueNoticeService::SMS_MAX_CHARS);
                    [$status, $error] = $gateway->send((string) $recipient, $body)
                        ? ['sent', null]
                        : ['failed', __('The SMS gateway did not confirm the message (refused, or timed out and possibly delivered).')];
                    break;

                case 'print':
                    $pdf = $this->renderPdf($rendered);
                    [$status, $error] = ['sent', null];
                    $recipient = null;
                    break;

                default:
                    [$status, $error] = ['failed', __('This channel is not supported.')];
            }
        } catch (\Throwable $e) {
            Log::warning('[library] test notice failed', ['template_id' => $template->id, 'channel' => $template->channel, 'error' => $e->getMessage()]);
            [$status, $error, $pdf] = ['failed', $e->getMessage(), null];
        }

        $this->record((int) $template->id, (string) $template->channel, $recipient, $status, $error, $userId);

        return ['status' => $status, 'error' => $error, 'pdf' => $pdf];
    }

    /** The latest test sends of one template, newest first. */
    public function recent(int $templateId, int $limit = 10): \Illuminate\Support\Collection
    {
        if (!Schema::hasTable(self::TABLE)) {
            return collect();
        }

        return DB::table(self::TABLE . ' as t')
            ->leftJoin('user as u', 'u.id', '=', 't.sent_by')
            ->where('t.template_id', $templateId)
            ->orderByDesc('t.id')
            ->limit($limit)
            ->get(['t.*', 'u.username']);
    }

    private function record(int $templateId, string $channel, ?string $recipient, string $status, ?string $error, ?int $userId): void
    {
        if (!Schema::hasTable(self::TABLE)) {
            return;
        }
        DB::table(self::TABLE)->insert([
            'template_id' => $templateId,
            'channel'     => mb_substr($channel, 0, 20),
            'recipient'   => $recipient === null ? null : mb_substr($recipient, 0, 255),
            'status'      => $status,
            'error'       => $error,
            'sent_by'     => $userId,
            'created_at'  => now(),
        ]);
    }

    /** One notice in the print-run layout, addressed to the sample patron. */
    private function renderPdf(array $rendered): string
    {
        $item = (object) [
            'recipient_name' => self::sampleTokens()['patron_name'],
            'postal_address' => null,
            'subject'        => $rendered['subject'],
            'body'           => $rendered['body'],
            'created_at'     => now()->toDateTimeString(),
        ];

        $dompdf = new Dompdf(['isRemoteEnabled' => false, 'isHtml5ParserEnabled' => true, 'defaultFont' => 'DejaVu Sans']);
        $dompdf->loadHtml(view('ahg-library::notices.print-run-pdf', ['items' => collect([$item])])->render(), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }
}
