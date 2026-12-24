<?php

/*
 * heratio#1800 - the public Request to Exhibit form and its receipt.
 *
 * Copyright (C) 2026 Johan Pieterse - The Archive Heritage Group (Pty) Ltd.
 * Part of Heratio. Licensed under the GNU AGPL v3.
 */

namespace AhgArtworkRequest\Controllers;

use AhgArtworkRequest\Services\ArtworkRequestService as Requests;
use AhgArtworkRequest\Services\ExhibitRequestService as Exhibit;
use AhgCore\Services\AhgSettingsService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExhibitRequestController extends Controller
{
    public function form(string $slug)
    {
        $item = $this->item($slug);

        return view('ahg-artwork-request::exhibit-form', [
            'item' => $item,
            'purposes' => Requests::exhibitPurposeOptions(),
            'conditions' => Requests::conditionOptions(),
            'required' => Exhibit::requiredConditions(),
            'privacyNotice' => AhgSettingsService::getLocalized('artwork_exhibit_privacy_notice', '') ?: __('We use these details only to handle this request: to contact you, decide it, and arrange the handover if it is approved. They are kept with the request record and are not shared outside the institution.'),
        ]);
    }

    public function submit(Request $request, string $slug)
    {
        $item = $this->item($slug);

        // Honeypot: a field people never see. A filled one is a bot; it gets
        // the same-looking answer and nothing is stored.
        if (trim((string) $request->input('website')) !== '') {
            return redirect()->route('artwork-exhibit.form', $slug)->with('success', __('Thank you. Your request has been received.'));
        }

        $rules = [
            'requester_name' => 'required|string|max:255',
            'organisation' => 'nullable|string|max:255',
            'requester_email' => 'required|email|max:255',
            'requester_phone' => 'nullable|string|max:50',
            'placement_address' => 'required|string|max:1000',
            'placement_building' => 'nullable|string|max:255',
            'placement_floor' => 'nullable|string|max:100',
            'placement_room' => 'nullable|string|max:255',
            'placement_responsible' => 'required|string|max:255',
            'requested_from' => 'required|date|after_or_equal:today',
            'requested_to' => 'required|date|after_or_equal:requested_from',
            'purpose' => ['required', 'string', Rule::in(array_keys(Requests::exhibitPurposeOptions()))],
            'reason' => 'required|string|max:5000',
            'conditions' => 'nullable|array',
            'conditions.*' => 'nullable|string|max:2000',
            'consent' => 'accepted',
        ];
        foreach (Exhibit::requiredConditions() as $code) {
            $rules['conditions.'.$code] = 'required|string|max:2000';
        }
        $data = $request->validate($rules, [
            'conditions.*.required' => __('Please describe this condition at the place.'),
            'consent.accepted' => __('Please agree to the privacy notice.'),
        ]);

        $token = Exhibit::submit($item, $data);

        return redirect()->route('artwork-exhibit.receipt', $token)
            ->with('success', __('Thank you. Your request has been received. Keep this page\'s address to follow it.'));
    }

    public function receipt(string $token)
    {
        $receipt = Exhibit::receipt($token) ?? abort(404);

        return response()->view('ahg-artwork-request::exhibit-receipt', $receipt)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }

    /** The requestable item, or 404 (also when the site has the form switched off). */
    private function item(string $slug): array
    {
        abort_unless(Exhibit::enabled(), 404);

        return Exhibit::requestable($slug) ?? abort(404);
    }
}
