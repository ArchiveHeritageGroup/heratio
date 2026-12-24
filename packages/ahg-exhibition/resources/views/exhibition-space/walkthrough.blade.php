{{-- heratio#1138 - Digital Twin: first-person 3D walkthrough (Phase 3, Three.js). --}}
@extends('theme::layouts.1col')

@section('title', __('3D Walkthrough') . ' - ' . $space->name)
@section('body-class', 'exhibition-space walkthrough-3d')

@section('content')
  <div class="d-flex flex-wrap align-items-baseline mb-2 gap-2">
    <h1 class="mb-0 flex-grow-1">
      <i class="fas fa-vr-cardboard me-2"></i>{{ __('3D Walkthrough') }}
      <small class="text-muted" id="wtSpaceName">{{ $space->name }}</small>
    </h1>
    @include('ahg-exhibition::exhibition-space._nav-actions', ['space' => $space, 'current' => 'walkthrough'])
    @auth
      <a id="editBuilderBtn" href="{{ route('exhibition-space.builder', ['slug' => $space->slug]) }}"
         data-tmpl="{{ route('exhibition-space.builder', ['slug' => '__SLUG__']) }}" class="btn btn-sm btn-outline-primary">
        <i class="fas fa-cubes me-1"></i>{{ __('Edit in Builder') }}
      </a>
    @endauth
  </div>

  @if(!($hasContent ?? (count($stops) > 0)))
    <div class="alert alert-info">
      {{ __('Nothing has been placed in this space yet.') }}
      @auth <a href="{{ route('exhibition-space.builder', ['slug' => $space->slug]) }}">{{ __('Open the Digital Twin Builder') }}</a>.@endauth
    </div>
  @else
    <div class="card">
      <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <strong>{{ __('Virtual gallery') }}</strong>
        <span class="small text-muted">{{ __('Click to enter. Move: W A S D. Look: mouse. Select: click an object. Exit: Esc.') }}</span>
      </div>
      <div class="card-body p-0">
        <div id="room" style="position:relative;width:100%;height:70vh;min-height:420px;background:#1a1d21;border-radius:0;overflow:hidden;">
          @isset($eventCtx)
          @if($eventCtx)
          {{-- #1192 live-opening banner: shown when a ticket holder enters via the join link. --}}
          <div id="wtEventBanner" style="position:absolute;top:0;left:0;right:0;z-index:11;background:linear-gradient(90deg,#6f42c1,#d63384);color:#fff;font:13px/1.4 system-ui,sans-serif;padding:6px 12px;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,.4);">
            <i class="fas fa-broadcast-tower me-1"></i>{{ __('You are in the live opening') }} <strong>{{ $eventCtx['title'] }}</strong>@if($eventCtx['host']) - {{ __('hosted by') }} {{ $eventCtx['host'] }}@endif
          </div>
          @endif
          @endisset
          <div id="roomBlocker" style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.55);z-index:5;cursor:pointer;">
            <div class="text-center text-white">
              <div style="font-size:2rem;"><i class="fas fa-vr-cardboard"></i></div>
              <div class="fw-bold mt-2">{{ __('Click to enter the gallery') }}</div>
              <div class="small text-white-50 mt-1">{{ __('W A S D to walk, mouse to look, click an object for details, Esc to exit') }}</div>
              <div class="small text-white-50">{{ __('Press H any time for the full controls') }}</div>
            </div>
          </div>
          <div id="roomCrosshair" style="position:absolute;top:50%;left:50%;width:16px;height:16px;margin:-8px 0 0 -8px;border-radius:50%;background:#000;border:2px solid rgba(255,255,255,.85);box-sizing:border-box;z-index:4;display:none;pointer-events:none;"></div>
          {{-- Figure tool: the pointer becomes a person silhouette; mouse wheel cycles man/woman; click drops a figure. --}}
          <img id="figurePointer" alt="" style="position:absolute;top:50%;left:50%;height:120px;margin-top:-110px;transform:translateX(-50%);z-index:4;display:none;pointer-events:none;opacity:.92;filter:drop-shadow(0 2px 3px rgba(0,0,0,.5));">
          <div id="figureHint" class="bg-dark text-white px-2 py-1 rounded small" style="position:absolute;bottom:90px;left:50%;transform:translateX(-50%);z-index:7;display:none;"><i class="fas fa-person-walking me-1"></i>{{ __('Pick a figure below, then click the floor to place it (this view only)') }}</div>
          {{-- #1186 figure picker: click an icon to choose the pointer (mouse, dog, ...); buttons are filled from FIG_KINDS in JS. --}}
          <div id="figurePicker" style="position:absolute;bottom:44px;left:50%;transform:translateX(-50%);z-index:8;display:none;gap:4px;background:rgba(0,0,0,.55);padding:5px 7px;border-radius:8px;"></div>
          {{-- When the centre ray is over a clickable object, the pointer becomes a plain hand (person/figure suppressed) so you can interact with it. --}}
          <div id="objectPointer" style="position:absolute;top:50%;left:50%;margin:-12px 0 0 -11px;z-index:5;display:none;pointer-events:none;color:#fff;font-size:22px;text-shadow:0 1px 3px rgba(0,0,0,.8);"><i class="fas fa-hand-pointer"></i></div>
          <div id="roomLoading" style="position:absolute;bottom:8px;left:8px;z-index:4;color:#ccc;font-size:.8rem;">{{ __('Loading gallery...') }}</div>
          {{-- Shown over the room until the first models and images have loaded (or 25 s pass). --}}
          <div id="roomLoadingBig" role="status" aria-live="polite" style="position:absolute;inset:0;z-index:6;display:flex;align-items:center;justify-content:center;background:#1a1d21;color:#fff;">
            <div class="text-center">
              <div class="spinner-border text-light" style="width:2.5rem;height:2.5rem;" aria-hidden="true"></div>
              <div class="fw-bold mt-3">{{ __('Loading virtual room...') }}</div>
              <div class="small text-white-50 mt-1">{{ __('This can take a few seconds on a slow connection.') }}</div>
            </div>
          </div>
          {{-- Touch walking pad (bottom left): hold an arrow to walk, like the arrow keys on a PC. Shown on touch screens only. --}}
          <style>
            #wtPad{position:absolute;left:12px;bottom:14px;width:132px;height:132px;border-radius:50%;background:rgba(0,0,0,.45);border:2px solid rgba(255,255,255,.55);z-index:4;display:none;touch-action:none;user-select:none;-webkit-user-select:none;-webkit-touch-callout:none;}
            #wtPad button{position:absolute;width:44px;height:44px;border:0;border-radius:50%;background:rgba(255,255,255,.18);color:#fff;font-size:20px;line-height:44px;padding:0;touch-action:none;}
            #wtPad button.on{background:rgba(255,255,255,.55);color:#000;}
            #wtPad .u{left:44px;top:2px}#wtPad .d{left:44px;bottom:2px}#wtPad .l{left:2px;top:44px}#wtPad .r{right:2px;top:44px}
            /* keep the centred bottom controls clear of the pad */
            .wt-pad #wtTourQuick{bottom:160px!important}.wt-pad #wtInlay{bottom:156px!important;max-height:30vh!important}
            .wt-pad #wtTourBanner{bottom:160px!important}.wt-pad #wtNarr,.wt-pad #figurePicker{bottom:178px!important}
            /* VR button bottom right, clear of the centred guided-tour button. !important because
               VRButton.js re-centres itself (style.left) once the headset check answers. */
            #VRButton{left:auto!important;right:12px!important;bottom:12px!important;transform:none!important}
            .wt-pad #wtHeight,.wt-pad #VRButton{bottom:156px!important}.wt-pad #figureHint{bottom:220px!important}.wt-pad #roomLoading{left:154px!important}
          </style>
          <div id="wtPad" role="group" aria-label="{{ __('Walk') }}">
            <button type="button" class="u" data-z="1" aria-label="{{ __('Walk forward') }}"><i class="fas fa-arrow-up"></i></button>
            <button type="button" class="l" data-x="-1" aria-label="{{ __('Step left') }}"><i class="fas fa-arrow-left"></i></button>
            <button type="button" class="r" data-x="1" aria-label="{{ __('Step right') }}"><i class="fas fa-arrow-right"></i></button>
            <button type="button" class="d" data-z="-1" aria-label="{{ __('Walk back') }}"><i class="fas fa-arrow-down"></i></button>
          </div>
          {{-- steal-alarm: flickering red overlay + silence control --}}
          <div id="wtAlarm" style="position:absolute;inset:0;background:#ff0000;opacity:0;z-index:9;pointer-events:none;display:none;"></div>
          <div id="wtAlarmBar" style="position:absolute;top:46%;left:50%;transform:translate(-50%,-50%);z-index:10;display:none;text-align:center;">
            <div class="bg-danger text-white px-4 py-2 rounded-pill shadow fw-bold"><i class="fas fa-triangle-exclamation me-2"></i><span id="wtAlarmText"></span></div>
            <button type="button" id="wtAlarmOff" class="btn btn-light btn-sm rounded-pill mt-2 shadow"><i class="fas fa-bell-slash me-1"></i>{{ __('Silence alarm') }}</button>
          </div>
          <div id="wtHeight" class="bg-dark text-white px-2 py-1 rounded small" style="position:absolute;bottom:8px;left:50%;transform:translateX(-50%);z-index:7;display:none;"></div>
          <div id="wtNarr" class="bg-primary text-white px-2 py-1 rounded small" style="position:absolute;bottom:34px;left:50%;transform:translateX(-50%);z-index:7;display:none;"><i class="fas fa-volume-high me-1"></i>{{ __('Reading description... (Esc to stop)') }}</div>
          <button id="roomHelpBtn" type="button" class="btn btn-sm btn-dark" style="position:absolute;top:8px;right:8px;z-index:6;opacity:.85;" title="{{ __('Controls') }}"><i class="fas fa-question"></i></button>
          <button id="roomMapBtn" type="button" class="btn btn-sm btn-dark" style="position:absolute;top:8px;right:44px;z-index:6;opacity:.85;" title="{{ __('Building map') }}"><i class="fas fa-map"></i></button>
          <button id="roomLiveBtn" type="button" class="btn btn-sm btn-dark" style="position:absolute;top:8px;right:80px;z-index:6;opacity:.85;" title="{{ __('Live data') }}"><i class="fas fa-temperature-half"></i></button>
          <button id="wtPeopleBtn" type="button" class="btn btn-sm btn-dark" style="position:absolute;top:8px;right:116px;z-index:6;opacity:.85;" title="{{ __('People here') }}"><i class="fas fa-users"></i> <span id="wtPeopleCount">1</span></button>
          <button id="wtTorchBtn" type="button" class="btn btn-sm btn-dark" style="position:absolute;top:8px;right:156px;z-index:6;opacity:.85;" title="{{ __('Torch (F)') }}"><i class="fas fa-lightbulb"></i></button>
          <button id="wtGraffitiBtn" type="button" class="btn btn-sm btn-dark" style="position:absolute;top:8px;right:192px;z-index:6;opacity:.85;" title="{{ __('Graffiti: click a wall to tag it') }}"><i class="fas fa-spray-can"></i></button>
          <button id="wtTourPlayBtn" type="button" class="btn btn-sm btn-success" style="position:absolute;top:8px;right:228px;z-index:6;opacity:.9;display:none;" title="{{ __('Play guided tour') }}"><i class="fas fa-play"></i></button>
          <button id="wtStealBtn" type="button" class="btn btn-sm btn-dark" style="position:absolute;top:8px;right:264px;z-index:6;opacity:.85;" title="{{ __('Steal mode: click an object to trigger the alarm') }}"><i class="fas fa-mask"></i></button>
          <button id="wtFigureBtn" type="button" class="btn btn-sm btn-dark" style="position:absolute;top:8px;right:300px;z-index:6;opacity:.85;" title="{{ __('Figures: wheel to pick a person, click to place') }}"><i class="fas fa-person-walking"></i></button>
          <button id="wtSunBtn" type="button" class="btn btn-sm btn-dark" style="position:absolute;top:8px;right:336px;z-index:6;opacity:.85;" title="{{ __('Sun & shadows (off / morning / noon / afternoon)') }}"><i class="fas fa-sun"></i></button>
          <button id="wtNightBtn" type="button" class="btn btn-sm btn-dark" style="position:absolute;top:8px;right:372px;z-index:6;opacity:.85;" title="{{ __('Night mode (walk with the flashlight) - N') }}"><i class="fas fa-moon"></i></button>
          <button id="wtFsBtn" type="button" class="btn btn-sm btn-dark" style="position:absolute;top:8px;right:408px;z-index:6;opacity:.85;" title="{{ __('Fullscreen') }}"><i class="fas fa-expand"></i></button>
          {{-- #1156: 360/Matterport embed for the current room - shown only when that room carries an embed URL. --}}
          <button id="wt360Btn" type="button" class="btn btn-sm btn-info" style="position:absolute;top:8px;right:444px;z-index:6;opacity:.9;display:none;" title="{{ __('360 / Matterport view of this room') }}"><i class="fas fa-vr-cardboard me-1"></i>360</button>
          <div id="wt360Overlay" style="position:absolute;inset:0;z-index:20;background:#000;display:none;">
            <iframe id="wt360Frame" src="" allow="fullscreen; xr-spatial-tracking; gyroscope; accelerometer" allowfullscreen style="border:0;width:100%;height:100%;"></iframe>
            <button id="wt360Close" type="button" class="btn btn-light btn-sm rounded-pill shadow" style="position:absolute;top:10px;right:10px;z-index:21;"><i class="fas fa-times me-1"></i>{{ __('Close 360 view') }}</button>
          </div>
          {{-- Feedback button, inside the room so it stays available in fullscreen (the
               theme's left-edge feedback tab is outside #room and vanishes in fullscreen). --}}
          <a id="wtFeedbackBtn" href="{{ route('feedback.general') }}" target="_blank" rel="noopener" class="btn btn-sm btn-danger" style="position:absolute;top:8px;left:8px;z-index:8;opacity:.9;box-shadow:0 2px 8px rgba(0,0,0,.4);" title="{{ __('Give feedback (opens in a new tab)') }}"><i class="fas fa-comment-alt me-1"></i>{{ __('Feedback') }}</a>
          {{-- #1185 room docent: ask about the whole exhibition, grounded in the placed objects.
               Reachable any time (no object panel needed). --}}
          <button id="wtRoomDocentBtn" type="button" class="btn btn-sm btn-info" style="position:absolute;top:8px;left:108px;z-index:8;opacity:.92;box-shadow:0 2px 8px rgba(0,0,0,.4);" title="{{ __('Ask the docent about this exhibition') }}"><i class="fas fa-user-tie me-1"></i>{{ __('Ask the docent') }}</button>
          <div id="wtRoomDocent" style="position:absolute;top:46px;left:8px;z-index:9;width:300px;max-width:92%;display:none;background:rgba(20,22,26,.92);color:#fff;border-radius:.5rem;padding:12px 14px;box-shadow:0 4px 16px rgba(0,0,0,.5);">
            <div class="d-flex justify-content-between align-items-center mb-1"><span class="fw-bold"><i class="fas fa-user-tie me-1"></i>{{ __('Exhibition docent') }}</span><button type="button" id="wtRoomDocentClose" class="btn-close btn-close-white btn-sm" aria-label="{{ __('Close') }}"></button></div>
            <div class="mb-2" style="font-size:.72rem;color:rgba(255,255,255,.78);">{{ __('Ask about the whole exhibition - the docent answers from the pieces on display.') }}</div>
            <div class="input-group input-group-sm">
              <input id="wtRoomAskInput" type="text" class="form-control" placeholder="{{ __('Ask about this exhibition…') }}" maxlength="200">
              <button id="wtRoomAskBtn" type="button" class="btn btn-info" title="{{ __('Ask') }}"><i class="fas fa-comment-dots"></i></button>
            </div>
            <div id="wtRoomAskChips" class="d-flex flex-wrap gap-1 mt-2"></div>
            <div id="wtRoomAskAnswer" class="small mt-2" style="display:none;background:rgba(255,255,255,.08);border-radius:.4rem;padding:6px 8px;max-height:30vh;overflow:auto;"></div>
          </div>
          {{-- Tour banner sits in the bottom third; long narration scrolls inside
               wtTourText (max 30vh) so it never fills the screen on mobile, while
               the controls stay pinned below. --}}
          <div id="wtTourBanner" class="bg-dark text-white px-3 py-2 rounded small" style="position:absolute;bottom:64px;left:50%;transform:translateX(-50%);z-index:7;display:none;max-width:86%;text-align:center;box-shadow:0 4px 16px rgba(0,0,0,.5);">
            <div id="wtTourText" style="max-height:30vh;overflow-y:auto;"></div>
            <div class="mt-2 text-nowrap">
              <button type="button" id="wtTourTextBtn" class="btn btn-sm btn-outline-light py-0" title="{{ __('Show/hide narration text') }}"><i class="fas fa-closed-captioning"></i></button>
              <button type="button" id="wtTourPrevBtn" class="btn btn-sm btn-outline-light py-0" title="{{ __('Previous stop') }}"><i class="fas fa-step-backward"></i></button>
              <button type="button" id="wtTourWalkBtn" class="btn btn-sm btn-outline-light py-0" title="{{ __('Walk around this object, then Space or Next to continue') }}"><i class="fas fa-person-walking me-1"></i>{{ __('Walk') }}</button>
              <button type="button" id="wtTourNextBtn" class="btn btn-sm btn-light py-0" title="{{ __('Next stop (Space)') }}">{{ __('Next') }} <i class="fas fa-step-forward"></i></button>
              <button type="button" id="wtTourStopBtn" class="btn btn-sm btn-outline-light py-0"><i class="fas fa-stop"></i></button>
            </div>
          </div>
          {{-- mobile quick-launch: walking is hard on touch, so offer a big "play the tour" button --}}
          <div id="wtTourQuick" style="position:absolute;bottom:18px;left:50%;transform:translateX(-50%);z-index:8;display:none;text-align:center;width:90%;max-width:360px;">
            <select id="wtTourQuickSel" aria-label="{{ __('Guided tour') }}" class="form-select form-select-sm mb-2 d-none"></select>
            <button type="button" id="wtTourQuickBtn" class="btn btn-success btn-lg rounded-pill shadow w-100"><i class="fas fa-play me-2"></i>{{ __('Start guided tour') }}</button>
          </div>
          <div id="wtPeople" class="bg-dark text-white p-2 rounded small" style="position:absolute;top:46px;right:8px;z-index:8;width:240px;display:none;box-shadow:0 4px 16px rgba(0,0,0,.5);">
            <div class="d-flex justify-content-between align-items-center mb-1"><span class="fw-bold"><i class="fas fa-users me-1"></i>{{ __('In this exhibition') }}</span><button type="button" id="wtPeopleClose" class="btn-close btn-close-white btn-sm" aria-label="{{ __('Close') }}"></button></div>
            <input id="wtNameInput" class="form-control form-control-sm mb-2" placeholder="{{ __('Your name') }}" maxlength="40">
            <div id="wtPeopleList"></div>
            <button id="wtFollowBtn" type="button" class="btn btn-sm btn-warning w-100 mt-2" style="display:none;"><i class="fas fa-shoe-prints me-1"></i>{{ __('Follow the docent') }}</button>
            @if($canDocent ?? false)
            <hr class="my-2">
            <button id="wtTourBtn" type="button" class="btn btn-sm btn-success w-100"><i class="fas fa-chalkboard-user me-1"></i>{{ __('Start guided tour') }}</button>
            <input id="wtDocentMsg" class="form-control form-control-sm mt-2" placeholder="{{ __('Say something to the tour') }}" maxlength="200" style="display:none;">
            <div class="text-muted mt-1" style="font-size:.72rem;">{{ __('While leading, click an object to spotlight it for everyone following.') }}</div>
            @endif
          </div>
          {{-- #1150: always-visible live-online count (the People button + panel still
               list names; this keeps the headline count on screen). --}}
          <div id="wtHereNow" class="bg-dark text-white px-2 py-1 rounded-pill small" style="position:absolute;top:10px;left:50%;transform:translateX(-50%);z-index:7;opacity:.9;box-shadow:0 2px 8px rgba(0,0,0,.45);cursor:pointer;" title="{{ __('People in this exhibition right now') }}"><i class="fas fa-users me-1"></i><span id="wtHereNowN">1</span> <span id="wtHereNowLbl">{{ __('here now') }}</span></div>
          <div id="wtDocentBanner" class="bg-primary text-white px-3 py-2 rounded small" style="position:absolute;top:46px;left:50%;transform:translateX(-50%);z-index:7;display:none;max-width:80%;text-align:center;box-shadow:0 4px 16px rgba(0,0,0,.5);"></div>
          <div id="wtLive" class="bg-dark text-white p-2 rounded small" style="position:absolute;top:46px;left:8px;z-index:7;width:230px;display:none;box-shadow:0 4px 16px rgba(0,0,0,.5);">
            <div class="fw-bold mb-1"><i class="fas fa-temperature-half me-1"></i>{{ __('Live conditions') }}</div>
            <div id="wtLiveBody"></div>
          </div>
          <div id="wtMinimap" class="bg-dark text-white p-2 rounded" style="position:absolute;top:46px;right:8px;z-index:7;width:260px;display:none;box-shadow:0 4px 16px rgba(0,0,0,.5);">
            <div class="d-flex justify-content-between align-items-center mb-1"><span class="small fw-bold"><i class="fas fa-map me-1"></i>{{ __('Building - tap a room to enter') }}</span><button type="button" id="wtMiniClose" class="btn-close btn-close-white btn-sm" aria-label="{{ __('Close') }}"></button></div>
            <div id="wtMiniSvg"></div>
          </div>
          <div id="roomHelp" class="bg-dark text-white p-3 rounded small" style="position:absolute;top:46px;right:8px;z-index:6;max-width:260px;display:none;">
            <div class="fw-bold mb-2"><i class="fas fa-gamepad me-1"></i>{{ __('Controls') }}</div>
            <ul class="mb-0 ps-3">
              <li>{{ __('Click gallery to enter') }}</li>
              <li>{{ __('Forward / back: mouse wheel') }}</li>
              <li>{{ __('Stand taller / crouch: hold U + mouse wheel') }}</li>
              <li>{{ __('Virtual reality: tap the VR button (headset required); left stick moves, right stick turns') }}</li>
              <li>{{ __('Look around: move the mouse') }}</li>
              <li>{{ __('Open info: click an object (or a numbered button)') }}</li>
              <li>{{ __('Hear description read aloud: hold T (Talk) + click an object') }}</li>
              <li>{{ __('Force a fresh AI description: hold G + click an object') }}</li>
              <li>{{ __('Zoom in / out: Z') }}</li>
              <li>{{ __('Torch (light dark corners): F or the bulb button') }}</li>
              <li>{{ __('Night mode (walk with the flashlight): N or the moon button') }}</li>
              <li>{{ __('Graffiti: tap the spray-can, then click a wall to tag it') }}</li>
              <li>{{ __('Steal (sets off the alarm!): tap the mask, then click an object (or hold S + click)') }}</li>
              <li>{{ __('Open full record (new tab): V') }}</li>
              <li>{{ __('Close info: click or Esc') }}</li>
              <li>{{ __('Exit gallery: Esc') }}</li>
              <li class="mt-1 text-info">{{ __('Touch: drag to look, pinch to zoom, tap an object, tap a numbered button to travel') }}</li>
              <li class="text-info">{{ __('Touch: hold an arrow on the round pad (bottom left) to walk') }}</li>
              <li class="mt-1">{{ __('Books: open an album or scrapbook, then choose Open the book to turn its pages') }}</li>
            </ul>
            <div class="mt-2" id="wtTourPick" style="display:none;">
              <label class="form-label mb-1"><i class="fas fa-route me-1"></i>{{ __('Guided tour') }}</label>
              <select id="wtTourSel" class="form-select form-select-sm"></select>
            </div>
            <div class="mt-2">
              <label class="form-label mb-1"><i class="fas fa-microphone-lines me-1"></i>{{ __('Narration voice') }}</label>
              <select id="wtVoiceSel" class="form-select form-select-sm"><option value="">{{ __('Default') }}</option></select>
            </div>
          </div>
          {{-- In-canvas detail inlay (replaces the side panel). --}}
          <div id="wtInlay" style="position:absolute;left:50%;bottom:14px;transform:translateX(-50%);z-index:6;max-width:520px;width:92%;max-height:38vh;overflow-y:auto;display:none;background:rgba(20,22,26,.85);color:#fff;border-radius:.5rem;padding:14px 16px;box-shadow:0 4px 16px rgba(0,0,0,.45);">
            <button type="button" id="inlayClose" class="btn-close btn-close-white" style="position:absolute;top:8px;right:10px;" aria-label="{{ __('Close') }}"></button>
            <h6 id="inlayTitle" class="fw-bold mb-1 pe-4"></h6>
            <p id="inlayDesc" class="small mb-2" style="max-height:22vh;overflow:auto;"></p>
            <button type="button" id="inlayBook" class="btn btn-sm btn-warning me-1" style="display:none"><i class="fas fa-book-open me-1"></i>{{ __('Open the book') }}</button>
            <a id="inlayRec" href="#" target="_blank" rel="noopener" class="btn btn-sm btn-light"><i class="fas fa-external-link-alt me-1"></i>{{ __('View full record') }} <span class="badge bg-secondary ms-1">V</span></a>
            {{-- #1193 scene-scale Gaussian splats: open the standalone framed viewer (with controls) --}}
            <a id="inlaySplat" href="#" target="_blank" rel="noopener" class="btn btn-sm btn-info ms-1" style="display:none"><i class="fas fa-cube me-1"></i>{{ __('View in 3D') }}</a>
            {{-- #1185 AI docent: ask a grounded question about this object; answer is shown + spoken. --}}
            <div id="wtAsk" class="mt-2">
              <div class="input-group input-group-sm">
                <input id="wtAskInput" type="text" class="form-control" placeholder="{{ __('Ask about this, or “take me to…”') }}" maxlength="200">
                <button id="wtAskBtn" type="button" class="btn btn-info" title="{{ __('Ask') }}"><i class="fas fa-comment-dots"></i></button>
              </div>
              <div id="wtAskChips" class="d-flex flex-wrap gap-1 mt-1"></div>
              <div id="wtAskAnswer" class="small mt-2" style="display:none;background:rgba(255,255,255,.08);border-radius:.4rem;padding:6px 8px;"></div>
            </div>
            <div id="wtRelated" class="mt-2" style="display:none;">
              <div class="small text-white-50 mb-1"><i class="fas fa-wand-magic-sparkles me-1"></i>{{ __('You might also like') }}</div>
              <div id="wtRelatedItems" class="d-flex flex-wrap gap-1"></div>
            </div>
          </div>
          {{-- #1142 full-record overlay: view the record inside the walkthrough; Back returns to the gallery. --}}
          {{-- Book reader: turn the pages of a placed scrapbook or album. Two pages side by side on wide screens, one on phones. --}}
          <style>
            #wtBook{position:absolute;inset:0;z-index:19;display:none;background:rgba(10,12,15,.94);color:#fff;flex-direction:column;align-items:center;justify-content:center;padding:44px 8px 8px;}
            #wtBook .bk-stage{position:relative;perspective:2200px;touch-action:pan-y;user-select:none;-webkit-user-select:none;}
            #wtBook .bk-page,#wtBook .bk-face{position:absolute;top:0;height:100%;background:#f3ecdc;overflow:hidden;}
            #wtBook .bk-page img,#wtBook .bk-face img{width:100%;height:100%;object-fit:contain;display:block;}
            #wtBook .bk-l{left:0;width:50%;box-shadow:inset -18px 0 24px -14px rgba(0,0,0,.45);}
            #wtBook .bk-r{left:50%;width:50%;box-shadow:inset 18px 0 24px -14px rgba(0,0,0,.45);}
            #wtBook.single .bk-l{display:none}#wtBook.single .bk-r,#wtBook.single .bk-leaf{left:0;width:100%;}
            #wtBook .bk-leaf{position:absolute;top:0;left:50%;width:50%;height:100%;transform-origin:left center;transform-style:preserve-3d;display:none;}
            #wtBook .bk-leaf.go{transition:transform .7s ease-in-out;}
            #wtBook .bk-face{left:0;width:100%;backface-visibility:hidden;-webkit-backface-visibility:hidden;}
            #wtBook .bk-back{transform:rotateY(180deg);}
            #wtBook .bk-blank{background:#2b2620;}
            #wtBook .bk-bar{display:flex;gap:8px;align-items:center;justify-content:center;margin-top:10px;flex-wrap:wrap;font-size:.85rem;}
            #wtBook .bk-nav{position:absolute;top:50%;transform:translateY(-50%);z-index:2;border-radius:50%;width:44px;height:44px;padding:0;opacity:.85;}
          </style>
          <div id="wtBook" role="dialog" aria-modal="true" aria-label="{{ __('Book reader') }}">
            <button type="button" id="bkClose" class="btn btn-sm btn-light" style="position:absolute;top:8px;right:8px;"><i class="fas fa-times me-1"></i>{{ __('Close the book') }}</button>
            <div id="bkTitle" class="fw-bold small text-truncate" style="position:absolute;top:12px;left:12px;right:150px;"></div>
            <div class="bk-stage" id="bkStage">
              <div class="bk-page bk-l" id="bkL"></div><div class="bk-page bk-r" id="bkR"></div>
              <div class="bk-leaf" id="bkLeaf"><div class="bk-face" id="bkFront"></div><div class="bk-face bk-back" id="bkBack"></div></div>
              <button type="button" id="bkPrev" class="btn btn-dark bk-nav" style="left:-6px;" aria-label="{{ __('Previous page') }}"><i class="fas fa-chevron-left"></i></button>
              <button type="button" id="bkNext" class="btn btn-dark bk-nav" style="right:-6px;" aria-label="{{ __('Next page') }}"><i class="fas fa-chevron-right"></i></button>
            </div>
            <div class="bk-bar"><span id="bkCount" aria-live="polite"></span><a id="bkPageRec" href="#" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light py-0">{{ __('This page\'s record') }}</a><a id="bkBookRec" href="#" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light py-0">{{ __('The whole book') }}</a></div>
            <div class="small text-white-50 mt-1">{{ __('Swipe, tap the arrows or use the arrow keys to turn the pages. Esc closes the book.') }}</div>
          </div>
          <div id="recOverlay" style="position:absolute;inset:0;z-index:20;display:none;background:rgba(10,12,15,.96);">
            <div style="position:absolute;top:8px;right:10px;z-index:21;display:flex;gap:6px;">
              <a id="recOpenTab" href="#" target="_blank" rel="noopener" class="btn btn-sm btn-light" title="{{ __('Open in new tab') }}"><i class="fas fa-external-link-alt"></i></a>
              <button type="button" id="recClose" class="btn btn-sm btn-warning fw-semibold" title="{{ __('Back to the gallery') }}"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to gallery') }}</button>
            </div>
            <iframe id="recFrame" title="{{ __('Full record') }}" style="position:absolute;inset:0;width:100%;height:100%;border:0;background:#fff;"></iframe>
          </div>
        </div>
        {{-- Walk-to navigator: click an object to travel to it. --}}
        <div id="roomNav" class="d-flex gap-1 p-2 overflow-auto border-top bg-light" style="white-space:nowrap;"></div>
      </div>
    </div>
  @endif


  @if($hasContent ?? (count($stops) > 0))
  {{-- #1153/#1193 BETA: ESM build on three r169 + GaussianSplats3D, all self-hosted under
       /vendor (no CDN). r169 keeps WebGLRenderer (glass/foliage/sprites/VR intact - WebGPU
       deferred per the #1153 evaluation) AND lets us composite Gaussian splats in-room via
       GaussianSplats3D DropInViewer. pdf.js stays a classic global script. --}}
  <script src="/vendor/pdfjs/3.11.174/pdf.min.js"></script>
  <script type="importmap" nonce="{{ $cspNonce ?? '' }}">
  { "imports": {
      "three": "/vendor/three/0.169.0/three.module.min.js",
      "three/addons/": "/vendor/three/0.169.0/addons/",
      "@mkkellogg/gaussian-splats-3d": "/vendor/gaussian-splats-3d/0.4.7/gaussian-splats-3d.module.js"
  } }
  </script>
  <script type="module" nonce="{{ $cspNonce ?? '' }}">
  import * as THREE_NS from 'three';
  import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
  import { DRACOLoader } from 'three/addons/loaders/DRACOLoader.js';
  import { KTX2Loader } from 'three/addons/loaders/KTX2Loader.js';
  import { OBJLoader } from 'three/addons/loaders/OBJLoader.js';
  import { STLLoader } from 'three/addons/loaders/STLLoader.js';
  import { PLYLoader } from 'three/addons/loaders/PLYLoader.js';
  import { PCDLoader } from 'three/addons/loaders/PCDLoader.js';
  import { PointerLockControls } from 'three/addons/controls/PointerLockControls.js';
  import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
  import { VRButton } from 'three/addons/webxr/VRButton.js';
  import * as GaussianSplats3D from '@mkkellogg/gaussian-splats-3d';
  // Mutable namespace copy so the ~2900 lines of THREE.* below keep working unchanged, with
  // the ESM loaders/controls hung off it exactly as the old non-module globals were.
  const THREE = Object.assign({}, THREE_NS, { GLTFLoader, DRACOLoader, KTX2Loader, OBJLoader, STLLoader, PLYLoader, PCDLoader, PointerLockControls, OrbitControls, VRButton });
  window.THREE = THREE;
  window.GaussianSplats3D = GaussianSplats3D;
  (function () {
    var BUILDING = @json($building ?? null);
    var ROOMS = (BUILDING && BUILDING.rooms && BUILDING.rooms.length) ? BUILDING.rooms : null;
    var room = document.getElementById('room');
    var loading = document.getElementById('roomLoading');
    // Hide the full-room "Loading virtual room..." cover once the room is ready; never longer than 25 s.
    var loadingBig = document.getElementById('roomLoadingBig');
    function roomReady() { if (loadingBig) loadingBig.style.display = 'none'; }
    setTimeout(roomReady, 25000);
    if (typeof THREE === 'undefined' || !THREE.PointerLockControls) {
      room.innerHTML = '<div class="p-4 text-light">{{ __('3D engine failed to load.') }}</div>';
      return;
    }
    if (!ROOMS) {
      ROOMS = [{ id: 0, name: '', w: 18, d: 14, h: 4, x_offset: 0, z_offset: -7, is_current: true,
        floorplan: @json($space->floorplan_image_path), stops: @json($stops), walls: @json($walls ?? []) }];
    }
    var PLAN_MODE = !!(BUILDING && BUILDING.plan_mode);
    if (window.pdfjsLib) {
      pdfjsLib.GlobalWorkerOptions.workerSrc = '/vendor/pdfjs/3.11.174/pdf.worker.min.js';
    }

    // Flatten object stops (tag each with its room); compute building extents.
    var STOPS = [];
    ROOMS.forEach(function (rm) { (rm.stops || []).forEach(function (s) { s._room = rm; STOPS.push(s); }); });
    // Corridor objects: free-standing, positioned as a fraction of the building bbox.
    var CORRIDOR = (BUILDING && BUILDING.corridor) ? BUILDING.corridor : [];
    // #1217/#1276 building-scale: a big "lazy" building streams rooms (shells + objects built
    // on approach, disposed on leave); a small building builds everything up-front, unchanged.
    var LAZY = !!(typeof BUILDING !== 'undefined' && BUILDING && BUILDING.lazy);
    var _disposedRooms = {};   // #1276 room ids disposed on leave - addToRoom + late async loads skip them until the room is rebuilt
    // Stack index: objects sharing a wall + (near) the same point cascade as layers (#1140).
    // Wall-hung objects are keyed by their along-wall u + height v (the actual spot); free/auto
    // objects by their floor position. Same bucket => they layer instead of z-fighting.
    (function () {
      var seen = {};
      STOPS.forEach(function (s) {
        var room = s._room ? s._room.id : 0, key;
        if (s.wall_u != null && s.wall_or_zone) {
          key = room + '|' + s.wall_or_zone + '|u' + Math.round(s.wall_u * 12) + '|v' + Math.round((s.wall_v != null ? s.wall_v : 0.5) * 12);
        } else {
          key = room + '|' + (s.wall_or_zone || 'auto') + '|' + Math.round((s.pos_x || 0) * 12) + '|' + Math.round((s.pos_y || 0) * 12);
        }
        s._stack = seen[key] || 0;
        seen[key] = s._stack + 1;
      });
    })();
    var WALL_H = (BUILDING && BUILDING.max_h) ? BUILDING.max_h : 4;
    var RH = WALL_H;   // per-room wall height, set as each room renders
    var FLOOR_H = (BUILDING && BUILDING.floor_height) ? BUILDING.floor_height : 4.5;   // #1169 vertical gap between floors
    // Map an unrotated room point to its actual world position (rooms can be
    // rotated about their centre). Matches the per-room group rotation.y = -rot.
    function roomWorld(rm, x, z) {
      var rot = (rm.rot || 0) * Math.PI / 180;
      if (!rot) return { x: x, z: z };
      var cx = rm.x_offset, cz = rm.z_offset;   // top-left pivot (matches plan-editor rotation origin)
      var px = x - cx, pz = z - cz, c = Math.cos(rot), s = Math.sin(rot);
      return { x: cx + px * c - pz * s, z: cz + px * s + pz * c };
    }
    // World point -> room-local offset from the room's top-left (inverse of roomWorld).
    function roomWorldInverse(rm, wx, wz) {
      var rot = (rm.rot || 0) * Math.PI / 180, dx = wx - rm.x_offset, dz = wz - rm.z_offset, c = Math.cos(rot), s = Math.sin(rot);
      return { px: dx * c + dz * s, pz: -dx * s + dz * c };
    }
    // Which room's footprint contains a world point (rotation-aware); null if none.
    // Point-in-polygon (ray casting) in room-local coords (shape points are 0-1 of the room box).
    function ptInRoomPoly(px, pz, shape, w, d) {
      var inside = false, n = shape.length;
      for (var i = 0, j = n - 1; i < n; j = i++) {
        var xi = shape[i].x * w, zi = shape[i].z * d, xj = shape[j].x * w, zj = shape[j].z * d;
        if (((zi > pz) !== (zj > pz)) && (px < (xj - xi) * (pz - zi) / ((zj - zi) || 1e-6) + xi)) inside = !inside;
      }
      return inside;
    }
    function findRoomAtWorld(wx, wz, exclude, preferFloor) {
      // Prefer a room on a specific floor (preferFloor, e.g. a door's own floor) else the
      // floor we're on. When preferFloor is given it's STRICT - no cross-floor fallback.
      // Rooms' bounding rectangles overlap in a plan (a big room's bbox spans its neighbours), so
      // use the actual polygon footprint and, when several still contain the point, the SMALLEST room
      // (most specific) wins - otherwise a huge first room would always claim the position.
      var strict = (preferFloor !== undefined && preferFloor !== null);
      var want = strict ? preferFloor : ((typeof curFloorY === 'number') ? Math.round(curFloorY / FLOOR_H) : null);
      var best = null, bestA = Infinity, fb = null, fbA = Infinity;
      for (var i = 0; i < ROOMS.length; i++) {
        var r = ROOMS[i]; if (r === exclude) continue;
        var p = roomWorldInverse(r, wx, wz);
        var inside = (r.shape && r.shape.length >= 3)
          ? ptInRoomPoly(p.px, p.pz, r.shape, r.w, r.d)
          : (p.px >= -0.05 && p.px <= r.w + 0.05 && p.pz >= -0.05 && p.pz <= r.d + 0.05);
        if (!inside) continue;
        var area = r.w * r.d;
        if (want === null || (r.floor || 0) === want) { if (area < bestA) { best = r; bestA = area; } }
        else if (area < fbA) { fb = r; fbA = area; }
      }
      return best || (strict ? null : fb);
    }
    // Billboard text label on a small dark plaque (room signage / doorway labels).
    function makeTextSprite(text, scaleH) {
      var cv = document.createElement('canvas'), ctx = cv.getContext('2d');
      ctx.font = 'bold 30px sans-serif';
      var tw = Math.ceil(ctx.measureText(text).width) + 28;
      cv.width = tw; cv.height = 48;
      ctx = cv.getContext('2d'); ctx.font = 'bold 30px sans-serif';
      ctx.fillStyle = 'rgba(20,22,26,0.86)'; ctx.fillRect(0, 0, tw, 48);
      ctx.fillStyle = '#fff'; ctx.textBaseline = 'middle'; ctx.fillText(text, 14, 25);
      var spr = new THREE.Sprite(new THREE.SpriteMaterial({ map: new THREE.CanvasTexture(cv), depthTest: true, transparent: true }));
      var h = scaleH || 0.5; spr.scale.set(h * tw / 48, h, 1);
      return spr;
    }
    // The same dark plaque as makeTextSprite, but flat on a wall and seen from the front only.
    // Shrinks to fit maxW. userData.h is the final height.
    function makeWallSign(text, h, maxW) {
      var spr = makeTextSprite(text, h), tex = spr.material.map, w = spr.scale.x;
      if (maxW && w > maxW) { h = h * maxW / w; w = maxW; }
      var m = new THREE.Mesh(new THREE.PlaneGeometry(w, h), new THREE.MeshBasicMaterial({ map: tex }));   // opaque: the wall must not show through
      spr.material.dispose();
      m.userData.h = h; return m;
    }
    // A clickable "floor plan / map" plaque to mount on a wall (opens the minimap).
    function makeWallIcon() {
      var cv = document.createElement('canvas'); cv.width = 128; cv.height = 128;
      var x = cv.getContext('2d');
      x.fillStyle = '#0d6efd'; x.fillRect(0, 0, 128, 128);
      x.strokeStyle = '#fff'; x.lineWidth = 6;
      x.strokeRect(20, 18, 88, 64); x.beginPath(); x.moveTo(64, 18); x.lineTo(64, 82); x.moveTo(20, 50); x.lineTo(108, 50); x.stroke();
      x.fillStyle = '#fff'; x.font = 'bold 20px sans-serif'; x.textAlign = 'center'; x.fillText('MAP', 64, 112);
      return new THREE.Mesh(new THREE.PlaneGeometry(0.5, 0.5), new THREE.MeshBasicMaterial({ map: new THREE.CanvasTexture(cv) }));
    }
    var BLD_minX = Infinity, BLD_maxX = -Infinity, BLD_minZ = Infinity, BLD_maxZ = -Infinity;
    ROOMS.forEach(function (rm) {
      if (rm.z_offset === null || rm.z_offset === undefined) rm.z_offset = -rm.d / 2;
      [[rm.x_offset, rm.z_offset], [rm.x_offset + rm.w, rm.z_offset], [rm.x_offset, rm.z_offset + rm.d], [rm.x_offset + rm.w, rm.z_offset + rm.d]]
        .forEach(function (c) { var w = roomWorld(rm, c[0], c[1]); BLD_minX = Math.min(BLD_minX, w.x); BLD_maxX = Math.max(BLD_maxX, w.x); BLD_minZ = Math.min(BLD_minZ, w.z); BLD_maxZ = Math.max(BLD_maxZ, w.z); });
    });
    var curRoom = ROOMS.filter(function (r) { return r.is_current; })[0] || ROOMS[0];
    function roomAt(x, z) {
      for (var i = 0; i < ROOMS.length; i++) {
        var r = ROOMS[i];
        if (x >= r.x_offset - 0.01 && x <= r.x_offset + r.w + 0.01 && z >= r.z_offset - 0.01 && z <= r.z_offset + r.d + 0.01) return r;
      }
      var best = curRoom, bd = Infinity;
      ROOMS.forEach(function (r) { var dx = x - (r.x_offset + r.w / 2), dz = z - (r.z_offset + r.d / 2), dd = dx * dx + dz * dz; if (dd < bd) { bd = dd; best = r; } });
      return best;
    }
    var W = room.clientWidth || 800, H = room.clientHeight || 480;

    var scene = new THREE.Scene();
    scene.background = new THREE.Color(0x20242a);

    var camera = new THREE.PerspectiveCamera(70, W / H, 0.05, 400);
    (function () {
      // Start in the MIDDLE of the entry room (not against a wall).
      var sp = roomWorld(curRoom, curRoom.x_offset + curRoom.w / 2, curRoom.z_offset + curRoom.d / 2);
      camera.position.set(sp.x, 1.6, sp.z);
    })();

    var renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.75));   // cap retina overdraw
    renderer.setSize(W, H);
    // Modern colour management on r137 (this is the "crisp" look the r169 trial had - it was
    // colour management, not WebGPU): sRGB gamma output, physically-correct light falloff, and
    // filmic tone mapping. Colour canvas textures below are flagged sRGBEncoding so they read true.
    // EXPOSURE knob: raise/lower WT_EXPOSURE to taste (the scene lighting was tuned for the old
    // linear output, so a small nudge here rebalances overall brightness).
    var WT_EXPOSURE = 1.0;
    renderer.outputColorSpace = THREE.SRGBColorSpace;   // the main "crisp" win (proper gamma)
    renderer.toneMapping = THREE.ACESFilmicToneMapping;   // filmic contrast + tames blown highlights
    renderer.toneMappingExposure = WT_EXPOSURE;     // brightness knob (sRGB brightens the linear-tuned scene; nudge this)
    renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFSoftShadowMap;   // #shadows: real-time sun shadows (toggled)
    renderer.xr.enabled = true;   // heratio#1152 - WebXR / VR headset support
    room.appendChild(renderer.domElement);

    // Mipmaps + anisotropic filtering for every repeating/tiling texture below. Without them the
    // wall, marble, grout and grass canvases are sampled with LinearFilter and no mip chain, so
    // they shimmer and moire as the visitor walks - the loudest artefact in the walkthrough, and
    // worst on a tiled floor receding into the distance. Measured on the marble floor of a
    // furnished room, this recovers ~15% of the mid-distance edge detail the aliasing was eating.
    // 8x is the usual quality/bandwidth knee; the GPU's real maximum caps it.
    var GFX_ANISO = Math.min(8, renderer.capabilities.getMaxAnisotropy());
    function texQ(t) {
      if (!t) return t;
      t.generateMipmaps = true;
      t.minFilter = THREE.LinearMipmapLinearFilter;
      t.magFilter = THREE.LinearFilter;
      t.anisotropy = GFX_ANISO;
      t.needsUpdate = true;
      return t;
    }

    // VR button: only shown when the device/browser actually supports immersive-vr.
    var xrFloorY = 0;   // holder y while in XR (headset supplies eye height on top)
    if (THREE.VRButton && navigator.xr) {
      var vrBtn = THREE.VRButton.createButton(renderer);
      vrBtn.style.cssText += ';position:absolute;z-index:8;';   // placed by the #VRButton rule above
      // No headset, or the site does not allow XR: say VR is not enabled here and can be
      // connected later, instead of the library's "VR NOT SUPPORTED" / "VR NOT ALLOWED".
      var vrOff = '{{ __('VR not enabled') }}', vrTip = '{{ __('No VR headset found on this device. You can connect one later.') }}';
      new MutationObserver(function () {
        if (/^VR NOT (SUPPORTED|ALLOWED)$/.test(vrBtn.textContent)) { vrBtn.textContent = vrOff; vrBtn.title = vrTip; vrBtn.setAttribute('aria-label', vrOff + '. ' + vrTip); }
      }).observe(vrBtn, { childList: true, characterData: true, subtree: true });
      room.appendChild(vrBtn);
      renderer.xr.addEventListener('sessionstart', function () { var o = controls.object; xrFloorY = o.position.y; o.position.y = 0; });   // drop to floor; headset adds height
      renderer.xr.addEventListener('sessionend', function () { controls.object.position.y = xrFloorY || 1.6; });
    }

    // Warm, restrained gallery lighting - pure-white at high intensity was washing floors/furniture out to white.
    var hemiLight = new THREE.HemisphereLight(0xfff3e2, 0x6a6258, 0.6);   // ref kept for the steal-alarm flicker
    scene.add(hemiLight);
    // #1170 outdoor: sky-blue backdrop + a sun when the building has an open-air space.
    if (BUILDING && BUILDING.has_outdoor) {
      scene.background = new THREE.Color(0x9fc8e8);
      hemiLight.intensity = 0.78; hemiLight.groundColor.setHex(0x6b8f4e);
      var sun = new THREE.DirectionalLight(0xfff6e0, 0.7); sun.position.set(20, 40, 15); scene.add(sun);
    }
    var dir = new THREE.DirectionalLight(0xfff0d8, 0.45);
    dir.position.set(5, 10, 7);
    scene.add(dir);

    // ---- Dynamic sun + shadows (#shadows / #arch-sun): a steerable sun that casts real-time shadows
    // through windows, arches and doorways. Off by default; the Sun HUD button cycles the time of day.
    // The shadow camera follows the visitor (updated in animate) so shadows stay sharp wherever you walk.
    var sunDyn = new THREE.DirectionalLight(0xfff4dc, 0.0);
    sunDyn.castShadow = true;
    sunDyn.shadow.mapSize.width = sunDyn.shadow.mapSize.height = 2048;
    sunDyn.shadow.camera.near = 0.5; sunDyn.shadow.camera.far = 120;
    sunDyn.shadow.camera.left = -22; sunDyn.shadow.camera.right = 22;
    sunDyn.shadow.camera.top = 22; sunDyn.shadow.camera.bottom = -22;
    sunDyn.shadow.bias = -0.0004;
    var sunTarget = new THREE.Object3D(); scene.add(sunTarget); sunDyn.target = sunTarget;
    scene.add(sunDyn);
    // Time-of-day sun offsets (relative to the visitor); low east -> high noon -> low west.
    var SUN_TIMES = [
      null,
      { off: [-30, 22, -10], col: 0xffe2b0, int: 1.15 },   // morning
      { off: [6, 46, 8], col: 0xfff6e0, int: 1.35 },        // noon
      { off: [30, 22, 12], col: 0xffd9a0, int: 1.1 },       // afternoon
    ];
    var sunMode = 0, _sunShadowsApplied = false;
    function applyShadowFlags() {
      if (_sunShadowsApplied) return; _sunShadowsApplied = true;
      scene.traverse(function (n) {
        if (!n.isMesh || !n.material) return;
        var m = n.material, transparent = m.transparent && m.opacity < 0.9;   // glass/panes don't block sun
        n.castShadow = !transparent; n.receiveShadow = true;
      });
    }
    function setSun(mode) {
      sunMode = ((mode % SUN_TIMES.length) + SUN_TIMES.length) % SUN_TIMES.length;
      var t = SUN_TIMES[sunMode];
      var b = document.getElementById('wtSunBtn');
      if (!t) { sunDyn.intensity = 0; if (b) { b.classList.remove('btn-warning'); b.classList.add('btn-dark'); } return; }
      applyShadowFlags();
      sunDyn.color.setHex(t.col); sunDyn.intensity = t.int;
      if (b) { b.classList.add('btn-warning'); b.classList.remove('btn-dark'); }
    }

    // Per-room containers: each room's geometry + objects live in a group placed
    // at the room centre and rotated by its plan rotation. Children are added at
    // (unrotatedWorld - centre); for rot=0 this is identical to adding to scene.
    var roomGroups = {}, _curRoom = null;
    function roomGroup(rm) {
      var k = rm.id;
      if (roomGroups[k]) return roomGroups[k];
      var cx = rm.x_offset, cz = rm.z_offset;   // top-left pivot (matches plan-editor rotation origin)
      var g = new THREE.Group();
      g.position.set(cx, (rm.floor || 0) * FLOOR_H, cz);   // #1169 lift upper floors
      g.rotation.y = -((rm.rot || 0) * Math.PI / 180);
      scene.add(g);
      var cen = roomWorld(rm, rm.x_offset + rm.w / 2, rm.z_offset + rm.d / 2);   // world centre, for distance culling
      return (roomGroups[k] = { g: g, cx: cx, cz: cz, cwx: cen.x, cwz: cen.z, rm: rm, colliders: [], shellBuilt: false });   // #1276 rm + per-room colliders + shell-built flag
    }
    function addToRoom(rm, mesh) {
      if (!rm) { scene.add(mesh); return; }
      if (LAZY && _disposedRooms[rm.id]) { return; }   // #1276 drop late async meshes for a room disposed on leave (it rebuilds on return)
      var rg = roomGroup(rm);
      mesh.position.x -= rg.cx; mesh.position.z -= rg.cz;
      rg.g.add(mesh);
    }
    // Texture loader that downscales oversized images (big TIFF-derived JPEGs) to
    // cap GPU memory + draw cost. Same 4-arg signature as THREE.TextureLoader.load.
    var MAXTEX = 1024, _texLoader = new THREE.TextureLoader();
    function loadTex(url, onLoad, onProgress, onError) {
      _texLoader.load(url, function (tex) {
        var img = tex.image;
        tex.colorSpace = THREE.SRGBColorSpace;   // colour map: read true under the sRGB output pipeline (pictures, floor/ceiling/wall images)
        if (img && img.width && (img.width > MAXTEX || img.height > MAXTEX)) {
          // Downscale big images. Build a fresh CanvasTexture from the scaled canvas -
          // swapping tex.image on the loader's texture does not reliably re-upload to the
          // GPU (large ceiling/object images rendered blank). CanvasTexture is the correct
          // source type for a canvas and uploads cleanly.
          var s = MAXTEX / Math.max(img.width, img.height);
          var c = document.createElement('canvas');
          c.width = Math.max(1, Math.round(img.width * s)); c.height = Math.max(1, Math.round(img.height * s));
          c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
          var ct = new THREE.CanvasTexture(c);
          ct.minFilter = THREE.LinearFilter; ct.magFilter = THREE.LinearFilter; ct.generateMipmaps = false;
          if (tex.colorSpace !== undefined) ct.colorSpace = tex.colorSpace;
          if (tex.colorSpace !== undefined) ct.colorSpace = tex.colorSpace;
          ct.needsUpdate = true;
          tex.dispose();
          if (onLoad) onLoad(texQ(ct));
          return;
        }
        if (onLoad) onLoad(texQ(tex));
      }, onProgress, onError);
    }
    // Composite a floor image into a tile canvas with a grout seam round the edge, then tile it
    // (repeat ru/rv) so the floor reads as laid tiles. Half the seam from each neighbour meets at the join.
    function groutFloorTex(srcTex, ru, rv, lineW) {
      var N = 512, c = document.createElement('canvas'); c.width = c.height = N; var g = c.getContext('2d');
      if (srcTex.image) g.drawImage(srcTex.image, 0, 0, N, N);
      g.strokeStyle = 'rgba(58,52,44,0.7)'; g.lineWidth = Math.max(1, lineW || 4); g.strokeRect(0, 0, N, N);
      var ct = new THREE.CanvasTexture(c); ct.wrapS = ct.wrapT = THREE.RepeatWrapping; ct.repeat.set(ru, rv); ct.minFilter = THREE.LinearFilter; ct.magFilter = THREE.LinearFilter; ct.colorSpace = THREE.SRGBColorSpace; ct.needsUpdate = true;
      return texQ(ct);
    }
    // Grout line width in canvas px: a tile canvas (512px) spans tileM metres, so a groutMm seam = mm/1000/tileM*512.
    function groutLineW(groutMm, tileM) { return Math.max(1, (groutMm || 8) / 1000 / (tileM || 2) * 512); }

    // Per-room floors, perimeter walls (with doorways between rooms) and dividers.
    var wallMat = new THREE.MeshStandardMaterial({ map: wallTexture(), color: 0xffffff, roughness: 0.95, side: THREE.DoubleSide });
    var doorMat = new THREE.MeshStandardMaterial({ color: 0x7c6a58, roughness: 0.9, side: THREE.DoubleSide });   // solid door panel (not see-through)
    var glassMat = new THREE.MeshStandardMaterial({ color: 0xbcd6e6, transparent: true, opacity: 0.32, roughness: 0.1, metalness: 0.1, side: THREE.DoubleSide });   // #1172 window pane
    var colliders = [];   // wall meshes the visitor cannot walk through (doorways/glass excluded)
    var SHARED_MATS = [];   // #1276 module-level singleton materials - NEVER disposed on room-leave (shared across rooms)
    // #1276: register a collider both globally and on its room, so dispose-on-leave can splice it back out.
    function _collide(m, rm) {
      colliders.push(m);
      if (LAZY) { var r = rm || _curRoom; if (r && roomGroups[r.id]) { roomGroups[r.id].colliders.push(m); } }
    }
    var stairRamps = [];  // walkable sloped corridors: {ax,az,bx,bz,ya,yb,ux,uz,len,half}
    // #1171 door leaves on a polygon-edge opening (single/double/glass/sliding/ornate). Built in a
    // group whose local X runs along the edge and local Z is the wall normal; leaves swing about Y
    // (hinged) or slide along X (sliding), animated by proximity. Leaves are NOT colliders, so the
    // doorway is always walk-through - the swing/slide is visual.
    var frontDoorMat = new THREE.MeshStandardMaterial({ color: 0x5a3a22, roughness: 0.65, side: THREE.DoubleSide });
    var ornateDoorMat = new THREE.MeshStandardMaterial({ color: 0x6b4a2b, roughness: 0.45, metalness: 0.25, side: THREE.DoubleSide });
    var frontDoors = [];
    // A doorway listed in both rooms' doors_json is the same opening: build its leaves once,
    // or it shows two handles and swings both ways. Matched by world position on the floor.
    // ponytail: the first room built owns the leaves; if only that room is disposed (#1276) the
    // leaves go with it until it rebuilds. Upgrade path: a building-level door list.
    var builtDoorways = [];
    function claimDoorway(rm, wx, wz) {
      var fl = rm.floor || 0;
      for (var i = 0; i < builtDoorways.length; i++) {
        var b = builtDoorways[i];
        if (b.floor === fl && Math.hypot(b.x - wx, b.z - wz) < 0.6) {
          if (b.owner !== rm.id && !(LAZY && _disposedRooms[b.owner])) return null;
          b.owner = rm.id; return b;
        }
      }
      var nb = { x: wx, z: wz, floor: fl, owner: rm.id }; builtDoorways.push(nb); return nb;
    }
    function doorwayAt(rm, wx, wz) {
      var fl = rm.floor || 0;
      return builtDoorways.filter(function (b) { return b.floor === fl && Math.hypot(b.x - wx, b.z - wz) < 0.6; })[0] || null;
    }
    function makeEdgeDoor(rm, s, e, ax, az, ux, uz, ang, doorH, dest, type, inx, inz, hingeE) {
      var W = e - s, mid = (s + e) / 2, mx = ax + ux * mid, mz = az + uz * mid;
      var wc = roomWorld(rm, mx, mz);
      var bd = claimDoorway(rm, wc.x, wc.z);
      if (!bd) return;   // the neighbouring room already built this door
      var leafH = doorH - 0.05, t = 0.08;
      var mat = (type === 'glass') ? glassMat : (type === 'ornate') ? ornateDoorMat : frontDoorMat;
      var slide = (type === 'sliding'), single = (type === 'single');
      var grp = new THREE.Group(); grp.position.set(mx, 0, mz); grp.rotation.y = -ang;
      var handleMat = new THREE.MeshStandardMaterial({ color: 0xd4af37, metalness: 0.75, roughness: 0.3 });
      var goldMat = new THREE.MeshStandardMaterial({ color: 0xc8a84b, metalness: 0.6, roughness: 0.35, side: THREE.DoubleSide });
      var leaves = [];
      // A real, joinery-style leaf: slab + recessed panels (both faces) + a brass handle.
      function leaf(hingeX, sign, lw) {
        var pivot = new THREE.Group(); pivot.position.set(hingeX, doorH / 2, 0);
        var g = new THREE.Group(); g.position.x = sign * lw / 2;
        g.add(new THREE.Mesh(new THREE.BoxGeometry(lw, leafH, t), mat));
        if (type !== 'glass') {
          var pw = lw * 0.62, ph = leafH * 0.36, pmat = (type === 'ornate') ? ornateDoorMat : mat;
          [0.25, -0.25].forEach(function (fy) {
            [t * 0.5, -t * 0.5].forEach(function (fz) {
              var pp = new THREE.Mesh(new THREE.BoxGeometry(pw, ph, t * 0.5), pmat); pp.position.set(0, fy * leafH, fz); g.add(pp);
              if (type === 'ornate') { var rim = new THREE.Mesh(new THREE.BoxGeometry(pw * 1.14, ph * 1.14, t * 0.46), goldMat); rim.position.set(0, fy * leafH, fz * 0.92); g.add(rim); }
            });
          });
        }
        [t * 0.72, -t * 0.72].forEach(function (fz) { var hn = new THREE.Mesh(new THREE.SphereGeometry(0.055, 12, 8), handleMat); hn.position.set(sign * lw * 0.38, -leafH * 0.02, fz); g.add(hn); });
        pivot.add(g); grp.add(pivot); leaves.push({ pivot: pivot, sign: sign, hingeX: hingeX, lw: lw });
      }
      // Leaves open into the larger of the two rooms, as a passage door does, so an open leaf does
      // not block a narrow passage or the sign above its doorway. Unflipped they swing toward (uz, -ux).
      var big = !dest || !dest.w || rm.w * rm.d >= dest.w * dest.d, tx = big ? inx : -inx, tz = big ? inz : -inz;
      var flip = (uz * tx - ux * tz) < 0 ? -1 : 1;
      // Where the open leaves stand, so a next-room sign on that side can keep clear of them.
      // A single leaf hinges at the end nearer a corner (hingeE: the e end), so it folds out of the
      // way and leaves the longer stretch of wall clear; a pair hinges at both ends.
      var hp = single && hingeE ? e : s;
      bd.swing = slide ? null : { dx: uz * flip, dz: -ux * flip, hx: ax + ux * hp, hz: az + uz * hp, pair: !single };
      if (single) { if (hingeE) leaf(W / 2, -1, Math.max(0.2, W - 0.06)); else leaf(-W / 2, 1, Math.max(0.2, W - 0.06)); }
      else { var lw = Math.max(0.2, W / 2 - 0.03); leaf(-W / 2, 1, lw); leaf(W / 2, -1, lw); }
      var hit = new THREE.Mesh(new THREE.BoxGeometry(W, doorH, 0.14), new THREE.MeshBasicMaterial({ visible: false }));
      hit.position.set(0, doorH / 2, 0); grp.add(hit);
      if (dest) { hit.userData.action = 'door'; hit.userData.doorDest = dest; hit.userData.doorHome = rm; pickables.push(hit); }
      addToRoom(rm, grp);
      frontDoors.push({ leaves: leaves, x: wc.x, z: wc.z, open: 0, slide: slide, flip: flip });
    }
    var DOOR = 1.6;   // doorway width between connected rooms
    // Default plaster ceiling + decorative crown-moulding (cornice) for rooms with no ceiling image.
    var ceilMat = new THREE.MeshStandardMaterial({ color: 0xf4f1ea, emissive: 0x55514b, emissiveIntensity: 1, roughness: 1, side: THREE.DoubleSide });   // self-lit so the down-facing plaster ceiling is always clearly visible
    var corniceMat = new THREE.MeshStandardMaterial({ color: 0xefe7d6, roughness: 0.8, side: THREE.DoubleSide });
    var corniceGoldMat = new THREE.MeshStandardMaterial({ color: 0xb89a5e, roughness: 0.5, metalness: 0.4, side: THREE.DoubleSide });
    SHARED_MATS = [wallMat, doorMat, glassMat, frontDoorMat, ornateDoorMat, ceilMat, corniceMat, corniceGoldMat];   // #1276 never dispose these (shared)
    function addCornice(rm, ax, az, bx, bz, topY, cenx, cenz) {
      var dx = bx - ax, dz = bz - az, len = Math.hypot(dx, dz); if (len < 0.2) return;
      var ang = Math.atan2(dz, dx), mx = (ax + bx) / 2, mz = (az + bz) / 2;
      var nx = -dz / len, nz = dx / len;                       // inward normal (toward room centre)
      if ((cenx - mx) * nx + (cenz - mz) * nz < 0) { nx = -nx; nz = -nz; }
      var depth = 0.16, hgt = 0.34, g = new THREE.Group();
      var band = new THREE.Mesh(new THREE.BoxGeometry(len, hgt, depth), corniceMat); g.add(band);
      var gold = new THREE.Mesh(new THREE.BoxGeometry(len, 0.05, depth + 0.02), corniceGoldMat);
      gold.position.set(0, -hgt / 2 + 0.05, 0.01); g.add(gold);
      g.position.set(mx + nx * depth / 2, topY - hgt / 2, mz + nz * depth / 2);
      g.rotation.y = -ang; addToRoom(rm, g);
    }
    function wallSeg(len, x, z, ry, mat) {
      if (len <= 0.05) return;
      var m = new THREE.Mesh(new THREE.PlaneGeometry(len, RH), mat || wallMat);
      m.position.set(x, RH / 2, z); m.rotation.y = ry; addToRoom(_curRoom, m);
      if (mat !== doorMat && mat !== glassMat) _collide(m);
    }
    // Partial-height wall piece between heights y0..y1 (used for door lintels).
    function wallSegH(len, x, z, ry, mat, y0, y1) {
      if (len <= 0.05 || (y1 - y0) <= 0.05) return null;
      var m = new THREE.Mesh(new THREE.PlaneGeometry(len, y1 - y0), mat || wallMat);
      m.position.set(x, (y0 + y1) / 2, z); m.rotation.y = ry; addToRoom(_curRoom, m);
      if (mat !== doorMat && mat !== glassMat && y0 < 1.7) _collide(m);   // body-height wall pieces only
      return m;
    }
    // #1176 step 1: auto-doorways for a polygon EDGE, mirroring doorsOnWall's auto rule so a room
    // behaves identically whether rendered via planWall (rect) or edgeWall (polygon). Axis-aligned
    // edges only (every current room shape is an axis-aligned rectangle); skew edges get no auto.
    // Returns edge-local [s,e] spans (distance along A->B).
    function autoEdgeOpenings(rm, ax, az, bx, bz, L) {
      var out = [], vert = Math.abs(ax - bx) < 0.15, horiz = Math.abs(az - bz) < 0.15;
      if (vert === horiz) return out;   // need exactly one of axis-aligned (skip skew + degenerate)
      var fixed = vert ? ax : az, lo = vert ? Math.min(az, bz) : Math.min(ax, bx), hi = vert ? Math.max(az, bz) : Math.max(ax, bx);
      ROOMS.forEach(function (rj) {
        if (rj === rm || (rj.floor || 0) !== (rm.floor || 0)) return;
        var jPMin = vert ? rj.x_offset : rj.z_offset, jPMax = vert ? rj.x_offset + rj.w : rj.z_offset + rj.d;
        if (Math.abs(jPMax - fixed) > 0.3 && Math.abs(jPMin - fixed) > 0.3) return;   // rj not on this plane
        var jLo = vert ? rj.z_offset : rj.x_offset, jHi = vert ? rj.z_offset + rj.d : rj.x_offset + rj.w;
        var oa = Math.max(lo, jLo), ob = Math.min(hi, jHi);
        if (ob - oa <= 0.8) return;   // not enough shared run for a doorway
        var mid = (oa + ob) / 2, dw = Math.min(DOOR, (ob - oa) * 0.7), w0 = mid - dw / 2, w1 = mid + dw / 2;
        var f0 = vert ? (w0 - az) / (bz - az) : (w0 - ax) / (bx - ax);   // -> fraction along the edge (handles reversed edge)
        var f1 = vert ? (w1 - az) / (bz - az) : (w1 - ax) / (bx - ax);
        out.push([Math.min(f0, f1) * L, Math.max(f0, f1) * L]);
      });
      return out;
    }
    // A polygon-edge wall (A->B unrotated world) with doorways cut for any door
    // whose edge index == eIdx, PLUS auto-doorways where a neighbour abuts. cx/cz = centroid.
    function edgeWall(rm, eIdx, ax, az, bx, bz, mat, ccx, ccz) {
      var dx = bx - ax, dz = bz - az, L = Math.hypot(dx, dz); if (L < 0.05) return;
      var ang = Math.atan2(dz, dx), ux = dx / L, uz = dz / L;
      var doorH = Math.min(RH - 0.3, 2.6);
      var manual = (rm.doors || []).filter(function (d) { return d.edge === eIdx; }).map(function (d) {
        var c = (d.pos == null ? 0.5 : d.pos) * L, hw = (d.width || 1.6) / 2, s = Math.max(0, c - hw), e = Math.min(L, c + hw);
        if (s < 0.2) s = 0; if (L - e < 0.2) e = L; return { s: s, e: e, type: d.type || 'open' };   // #1171 leaf style
      });
      var auto = [];   // manual-only doors: a door appears ONLY where the curator placed one (no auto-doorways)
      var raw = manual.concat(auto).filter(function (d) { return d.e - d.s > 0.15; }).sort(function (p, q) { return p.s - q.s; });
      var doors = []; raw.forEach(function (d) { var last = doors[doors.length - 1]; if (last && d.s <= last.e + 0.01) { last.e = Math.max(last.e, d.e); if (d.type !== 'open') last.type = d.type; } else doors.push({ s: d.s, e: d.e, type: d.type }); });
      function seg(s, e, y0, y1, m2) { var len = e - s; if (len <= 0.1 || y1 - y0 <= 0.05) return null; var um = m2 || mat || wallMat, mid = (s + e) / 2, mx = ax + ux * mid, mz = az + uz * mid; var m = new THREE.Mesh(new THREE.PlaneGeometry(len, y1 - y0), um); m.position.set(mx, (y0 + y1) / 2, mz); m.rotation.y = -ang; addToRoom(rm, m); if (um !== doorMat && um !== glassMat && y0 < 1.7) _collide(m, rm); return m; }
      // #1172 windows on this polygon edge: punch glass openings into full segments.
      var winsE = (rm.windows || []).filter(function (w) { return typeof w.edge === 'number' && w.edge === eIdx; });
      function fullEdge(s, e) {
        if (e - s <= 0.1) return;
        var wins = winsE.map(function (w) { var c = (w.pos == null ? 0.5 : w.pos) * L; return { ws: Math.max(s, c - w.width / 2), we: Math.min(e, c + w.width / 2), sill: w.sill || 0.9, header: Math.min(RH - 0.1, (w.sill || 0.9) + (w.height || 1.3)) }; })
          .filter(function (w) { return w.we - w.ws > 0.2; }).sort(function (p, q) { return p.ws - q.ws; });
        if (!wins.length) { seg(s, e, 0, RH); return; }
        var c2 = s;
        wins.forEach(function (w) {
          if (w.ws > c2) seg(c2, w.ws, 0, RH);
          seg(w.ws, w.we, 0, w.sill);                    // wall below the sill
          seg(w.ws, w.we, w.header, RH);                 // wall above the header
          seg(w.ws, w.we, w.sill, w.header, glassMat);   // glass pane (see-through)
          c2 = w.we;
        });
        if (c2 < e) seg(c2, e, 0, RH);
      }
      // #1176: where a staircase crosses this edge, render see-through glass (non-collider) so the
      // stairs are visible + walk-through instead of dead-ending in a wall (ported from planWall).
      var stairGapsE = [];
      (function () {
        var vert = Math.abs(ax - bx) < 0.15, horiz = Math.abs(az - bz) < 0.15;
        if (vert === horiz) return;   // skew / degenerate edge: no stair gap
        var fixed = vert ? ax : az, lo = vert ? Math.min(az, bz) : Math.min(ax, bx), hi = vert ? Math.max(az, bz) : Math.max(ax, bx);
        stairOpenings.forEach(function (op) {
          if ((rm.floor || 0) !== (op.fromF || 0) && (rm.floor || 0) !== (op.toF || 0)) return;
          if (vert ? (fixed < op.x0 - 0.4 || fixed > op.x1 + 0.4) : (fixed < op.z0 - 0.4 || fixed > op.z1 + 0.4)) return;
          var s = Math.max(lo, vert ? op.z0 : op.x0), e = Math.min(hi, vert ? op.z1 : op.x1);
          if (e - s <= 0.3) return;
          s -= 0.3; e += 0.3;
          var f0 = vert ? (s - az) / (bz - az) : (s - ax) / (bx - ax), f1 = vert ? (e - az) / (bz - az) : (e - ax) / (bx - ax);
          stairGapsE.push([Math.max(0, Math.min(f0, f1)) * L, Math.min(1, Math.max(f0, f1)) * L]);
        });
      })();
      var openings = doors.map(function (d) { return { s: d.s, e: d.e, type: d.type, stair: false }; })
        .concat(stairGapsE.map(function (g) { return { s: g[0], e: g[1], stair: true }; }))
        .sort(function (p, q) { return p.s - q.s; });
      var cur = 0;
      openings.forEach(function (dd) {
        if (dd.e <= cur) return;
        if (dd.s > cur) fullEdge(cur, dd.s);
        if (dd.stair) { seg(dd.s, dd.e, 0, RH, glassMat); cur = Math.max(cur, dd.e); return; }   // see-through, walk-through stair slice
        seg(dd.s, dd.e, doorH, RH);          // lintel above the opening
        var mid = (dd.s + dd.e) / 2, mx = ax + ux * mid, mz = az + uz * mid;
        var nx = -uz, nz = ux; if ((ccx - mx) * nx + (ccz - mz) * nz > 0) { nx = -nx; nz = -nz; }   // outward normal
        var ow = roomWorld(rm, mx + nx * 0.5, mz + nz * 0.5), dest = findRoomAtWorld(ow.x, ow.z, rm, rm.floor || 0);   // door leads to a room on the SAME floor
        if (dd.type && dd.type !== 'open') {
          var runS = dd.s, runE = L - dd.e;   // wall left on each side, up to the next opening or corner
          openings.forEach(function (o) { if (o !== dd && o.e <= dd.s + 0.01) runS = Math.min(runS, dd.s - o.e); if (o !== dd && o.s >= dd.e - 0.01) runE = Math.min(runE, o.s - dd.e); });
          // ponytail: the run is measured in the room that builds the door, which may be the smaller one.
          makeEdgeDoor(rm, dd.s, dd.e, ax, az, ux, uz, ang, doorH, dest, dd.type, -nx, -nz, runE < runS);   // #1171 swinging / sliding leaf
        } else {
          var sm = seg(dd.s, dd.e, 0, doorH, glassMat);  // default interior doorway: see-through glass (like the stair wall), walk-through
          var ginx = ccx - mx, ginz = ccz - mz, ginl = Math.hypot(ginx, ginz) || 1;   // inward (toward room centre)
          var dnm = makeTextSprite('{{ __('Door') }}', 0.2); dnm.position.set(mx + ginx / ginl * 0.14, doorH * 0.5, mz + ginz / ginl * 0.14); addToRoom(rm, dnm);   // "Door" floated off the panel so it does not clip
          if (sm && dest) { sm.userData.action = 'door'; sm.userData.doorDest = dest; sm.userData.doorHome = rm; pickables.push(sm); }   // click the door to jump into that room
        }
        if (dest && dest.name) {
          // A flat sign on this room's side of the lintel, not a billboard: a sprite turns to face
          // the visitor, so a wide one poked through the wall and ceiling into the next room.
          var lh = Math.max(0.16, Math.min(0.3, RH - doorH - 0.08));
          // On the side the door opens into, the open leaf stands out from the wall at its hinge and
          // hid the end of a sign that ran past it. There the sign starts at the hinge and runs
          // away from it, up to the next opening or corner; a pair of leaves keeps it in the doorway.
          var smid = mid, smax = (dd.e - dd.s) + 0.8;
          var dw = dd.type && dd.type !== 'open' ? doorwayAt(rm, roomWorld(rm, mx, mz).x, roomWorld(rm, mx, mz).z) : null, sw = dw && dw.swing;
          if (sw && sw.dx * -nx + sw.dz * -nz > 0.5) {   // the leaves swing into this room
            if (sw.pair) { smax = (dd.e - dd.s) - 0.12; }
            else {
              var th = (sw.hx - ax) * ux + (sw.hz - az) * uz, dir = mid > th ? 1 : -1, st = th + dir * 0.06;
              var lim = dir > 0 ? L : 0;
              openings.forEach(function (o) { if (dir > 0 && o.s >= dd.e - 0.01 && o.s < lim) lim = o.s; if (dir < 0 && o.e <= dd.s + 0.01 && o.e > lim) lim = o.e; });
              // At most 30 cm past the latch jamb: exhibits often hang on the wall beside a door.
              smax = Math.min(dd.e - dd.s + 0.24, Math.abs(lim - st) - 0.05);
              smid = null;
            }
          }
          var lab = makeWallSign('→ ' + dest.name, lh, smax);
          if (smid === null) { smid = st + dir * lab.geometry.parameters.width / 2; }
          var sx = ax + ux * smid, sz = az + uz * smid;
          // 7 cm off the wall: wall panels from a model can stand 3 cm proud, and the plaque fought
          // them for depth. Kept below the 0.34 m cornice band.
          lab.position.set(sx - nx * 0.07, Math.min(doorH + 0.04 + lab.userData.h / 2, RH - 0.36 - lab.userData.h / 2), sz - nz * 0.07);
          lab.rotation.y = Math.atan2(-nx, -nz);   // face into this room
          addToRoom(rm, lab);
        }
        cur = Math.max(cur, dd.e);
      });
      if (cur < L) fullEdge(cur, L);
    }
    var pickables = [];   // declared before the room loop: the map plaques push into it
    var railPoleReg = {};   // per-room rope-railing pole positions, so linked railings share a pole at the join
    // Live conservation overlay (heratio#1146): per-room status tint, toggled.
    var STATUS_COLOR = { ok: 0x2e7d32, warn: 0xf9a825, alert: 0xc62828, none: 0x9e9e9e };
    var roomTints = [];
    // #1170 outdoor space: grass ground + scattered trees + a park bench, no walls/ceiling.
    var pathMat = new THREE.MeshStandardMaterial({ color: 0xc9bd9a, roughness: 1 });
    var benchMat = new THREE.MeshStandardMaterial({ color: 0x7a5230, roughness: 0.9 });
    pathMat.userData.shared = benchMat.userData.shared = true;   // #1279 module-level singletons reused across rooms - never dispose on room-leave
    // --- Life-like grass + trees: canvas-painted textures, no external assets (#1170) ---
    var _grassTex = null, _treeTex = null, _tuftTex = null;
    function grassTexture() {
      if (_grassTex) return _grassTex;
      var c = document.createElement('canvas'); c.width = c.height = 256; var g = c.getContext('2d');
      g.fillStyle = '#5c8540'; g.fillRect(0, 0, 256, 256);
      for (var i = 0; i < 1100; i++) { var sh = Math.random(); g.fillStyle = 'rgba(' + ((55 + sh * 45) | 0) + ',' + ((105 + sh * 60) | 0) + ',' + ((45 + sh * 35) | 0) + ',' + (0.2 + Math.random() * 0.35) + ')'; g.fillRect(Math.random() * 256, Math.random() * 256, 2 + Math.random() * 2, 2 + Math.random() * 2); }
      for (var b = 0; b < 600; b++) { var bx = Math.random() * 256, by = Math.random() * 256, h = 3 + Math.random() * 6; g.strokeStyle = 'rgba(' + ((40 + Math.random() * 40) | 0) + ',' + ((120 + Math.random() * 70) | 0) + ',' + ((40 + Math.random() * 30) | 0) + ',0.6)'; g.lineWidth = 1; g.beginPath(); g.moveTo(bx, by); g.lineTo(bx + (Math.random() * 2 - 1), by - h); g.stroke(); }
      var t = new THREE.CanvasTexture(c); t.wrapS = t.wrapT = THREE.RepeatWrapping; t.colorSpace = THREE.SRGBColorSpace; _grassTex = texQ(t); return _grassTex;
    }
    // Simple stylised human silhouette (man / woman) on a transparent canvas - used for billboard
    // figures (furniture kinds person-man/person-woman) and the figure-pointer overlay.
    var _personTex = {};
    function personCanvas(kind) {
      // #1186 extra figure pointers: emoji glyphs for walkers + animals (square canvas so the
      // glyph fills it), and a hand-drawn stick figure. Man/woman keep their drawn silhouettes.
      var FIG_EMOJI = { 'man-walking': '🚶‍♂️', 'woman-walking': '🚶‍♀️', dog: '🐕', mouse: '🐭', chicken: '🐔' };
      if (FIG_EMOJI[kind]) {
        var ce = document.createElement('canvas'); ce.width = 256; ce.height = 256; var ge = ce.getContext('2d');
        ge.textAlign = 'center'; ge.textBaseline = 'middle';
        ge.font = '210px "Apple Color Emoji","Segoe UI Emoji","Noto Color Emoji","Twemoji Mozilla",sans-serif';
        ge.fillText(FIG_EMOJI[kind], 128, 142);
        return ce;
      }
      if (kind === 'stick') {
        var cs = document.createElement('canvas'); cs.width = 128; cs.height = 256; var gs = cs.getContext('2d');
        gs.strokeStyle = '#1a1a1a'; gs.lineWidth = 9; gs.lineCap = 'round';
        gs.beginPath(); gs.arc(64, 46, 26, 0, Math.PI * 2); gs.stroke();          // head
        gs.beginPath(); gs.moveTo(64, 72); gs.lineTo(64, 162); gs.stroke();        // torso
        gs.beginPath(); gs.moveTo(64, 98); gs.lineTo(26, 136); gs.moveTo(64, 98); gs.lineTo(102, 136); gs.stroke();   // arms
        gs.beginPath(); gs.moveTo(64, 162); gs.lineTo(34, 238); gs.moveTo(64, 162); gs.lineTo(94, 238); gs.stroke();  // legs
        return cs;
      }
      var c = document.createElement('canvas'); c.width = 128; c.height = 256; var g = c.getContext('2d');
      var skin = '#caa07a', hair = '#3a2a1a', cloth = (kind === 'woman') ? '#7a3b6b' : '#36506e';
      g.fillStyle = cloth; g.fillRect(33, 78, 12, 70); g.fillRect(83, 78, 12, 70);   // arms
      if (kind === 'woman') { g.beginPath(); g.moveTo(46, 74); g.lineTo(82, 74); g.lineTo(99, 206); g.lineTo(29, 206); g.closePath(); g.fill(); }
      else { g.fillRect(45, 74, 38, 92); g.fillStyle = '#2c3e50'; g.fillRect(47, 162, 16, 84); g.fillRect(65, 162, 16, 84); }
      g.fillStyle = skin; g.beginPath(); g.arc(64, 46, 22, 0, Math.PI * 2); g.fill();   // head
      g.fillStyle = hair; g.beginPath(); g.arc(64, 42, 23, Math.PI, 2 * Math.PI); g.fill();   // hair cap
      if (kind === 'woman') { g.beginPath(); g.moveTo(41, 42); g.quadraticCurveTo(40, 78, 50, 80); g.lineTo(54, 60); g.closePath(); g.fill(); g.beginPath(); g.moveTo(87, 42); g.quadraticCurveTo(88, 78, 78, 80); g.lineTo(74, 60); g.closePath(); g.fill(); }
      return c;
    }
    function personTexture(kind) {
      if (_personTex[kind]) return _personTex[kind];
      var t = new THREE.CanvasTexture(personCanvas(kind)); t.minFilter = THREE.LinearFilter;
      t.userData.shared = true;   // #1279 memoized, used directly as a sprite map across rooms - never dispose on room-leave
      return (_personTex[kind] = t);
    }
    function treeTexture() {
      if (_treeTex) return _treeTex;
      var c = document.createElement('canvas'); c.width = 256; c.height = 384; var g = c.getContext('2d');
      g.fillStyle = '#6b4a2b'; g.beginPath(); g.moveTo(119, 384); g.lineTo(137, 384); g.lineTo(132, 215); g.lineTo(124, 215); g.closePath(); g.fill();
      g.strokeStyle = '#6b4a2b'; g.lineWidth = 6; g.lineCap = 'round'; g.beginPath(); g.moveTo(128, 250); g.lineTo(98, 208); g.moveTo(128, 238); g.lineTo(162, 202); g.stroke();
      var greens = [['#8bc34a', '#3f7d2f'], ['#aed581', '#4a8c3a'], ['#689f38', '#33611f']];
      function blob(cx, cy, r, col) { var rg = g.createRadialGradient(cx - r * 0.3, cy - r * 0.35, r * 0.2, cx, cy, r); rg.addColorStop(0, col[0]); rg.addColorStop(1, col[1]); g.fillStyle = rg; g.beginPath(); g.arc(cx, cy, r, 0, Math.PI * 2); g.fill(); }
      [[128, 150, 72], [88, 172, 52], [168, 168, 52], [108, 108, 50], [150, 106, 50], [128, 86, 46], [128, 202, 58]].forEach(function (bl, i) { blob(bl[0], bl[1], bl[2], greens[i % greens.length]); });
      for (var i = 0; i < 500; i++) { var a = Math.random() * Math.PI * 2, rr = Math.random() * 78; var x = 128 + Math.cos(a) * rr, y = 150 + Math.sin(a) * rr * 1.15; if (y > 245 || y < 30) continue; g.fillStyle = 'rgba(' + ((70 + Math.random() * 90) | 0) + ',' + ((140 + Math.random() * 80) | 0) + ',' + ((45 + Math.random() * 45) | 0) + ',' + (0.35 + Math.random() * 0.4) + ')'; g.fillRect(x, y, 2, 2); }
      var t = new THREE.CanvasTexture(c); t.userData.shared = true; _treeTex = t; return t;   // #1279 shared across rooms (used directly) - never dispose on room-leave
    }
    function tuftTexture() {
      if (_tuftTex) return _tuftTex;
      var c = document.createElement('canvas'); c.width = c.height = 64; var g = c.getContext('2d');
      for (var i = 0; i < 22; i++) { var bx = 10 + Math.random() * 44, h = 18 + Math.random() * 30; g.strokeStyle = 'rgba(' + ((50 + Math.random() * 40) | 0) + ',' + ((120 + Math.random() * 80) | 0) + ',' + ((40 + Math.random() * 35) | 0) + ',0.9)'; g.lineWidth = 1.5; g.beginPath(); g.moveTo(bx, 64); g.quadraticCurveTo(bx + (Math.random() * 10 - 5), 64 - h * 0.6, bx + (Math.random() * 14 - 7), 64 - h); g.stroke(); }
      var t = new THREE.CanvasTexture(c); t.userData.shared = true; _tuftTex = t; return t;   // #1279 shared across rooms (used directly) - never dispose on room-leave
    }
    // Polished marble floor (cream field + soft clouds + grey veins). Tiled ~4 m. Glossy material.
    var _marbleTex = null, _wallTex = null;
    function marbleTexture() {
      if (_marbleTex) return _marbleTex;
      var N = 768, c = document.createElement('canvas'); c.width = c.height = N; var g = c.getContext('2d');
      // Warm off-white base with broad tonal drift (large soft patches, some darker, some lighter).
      g.fillStyle = '#d6c9a6'; g.fillRect(0, 0, N, N);   // warm cream/eggshell - a natural marble white, not stark (the floor read too bright)
      for (var b = 0; b < 9; b++) { var bx = Math.random() * N, by = Math.random() * N, br = N * 0.3 + Math.random() * N * 0.4; var bg = g.createRadialGradient(bx, by, 0, bx, by, br); var dk = Math.random() < 0.5; bg.addColorStop(0, dk ? 'rgba(140,130,106,0.14)' : 'rgba(238,231,210,0.08)'); bg.addColorStop(1, 'rgba(0,0,0,0)'); g.fillStyle = bg; g.fillRect(0, 0, N, N); }
      // Bright crystalline glints.
      for (var i = 0; i < 60; i++) { var x = Math.random() * N, y = Math.random() * N, r = 30 + Math.random() * 120; var rg = g.createRadialGradient(x, y, 0, x, y, r); rg.addColorStop(0, 'rgba(243,236,216,' + (0.02 + Math.random() * 0.05) + ')'); rg.addColorStop(1, 'rgba(243,236,216,0)'); g.fillStyle = rg; g.beginPath(); g.arc(x, y, r, 0, Math.PI * 2); g.fill(); }
      // A meandering vein that occasionally branches and tapers - the hallmark of real marble.
      function vein(px, py, len, w, alpha, col) {
        g.strokeStyle = col + alpha + ')'; g.lineWidth = w; g.lineJoin = 'round'; g.beginPath(); g.moveTo(px, py);
        var ang = Math.random() * Math.PI * 2;
        for (var s = 0; s < len; s++) { ang += (Math.random() - 0.5) * 0.9; px += Math.cos(ang) * 16; py += Math.sin(ang) * 16; g.lineTo(px, py); if (Math.random() < 0.08 && w > 0.6) vein(px, py, (len - s) * 0.6 | 0, w * 0.5, (alpha * 0.8).toFixed(2), col); }
        g.stroke();
      }
      for (var v = 0; v < 5; v++) vein(Math.random() * N, Math.random() * N, 26, 1.6 + Math.random() * 1.8, (0.18 + Math.random() * 0.16).toFixed(2), 'rgba(86,78,66,');   // bold dark primaries (contrast)
      for (var h = 0; h < 26; h++) vein(Math.random() * N, Math.random() * N, 14, 0.4 + Math.random() * 1.2, (0.08 + Math.random() * 0.12).toFixed(2), 'rgba(120,112,100,');   // fine grey hairlines
      // Grout seam around the tile edge: the texture maps to 2m (repeat 0.5 over the metre-based floor UV),
      // so this border lands on a clean 2m x 2m grid (half from each neighbouring tile meets at the seam).
      g.strokeStyle = 'rgba(120,110,92,0.55)'; g.lineWidth = 12; g.strokeRect(0, 0, N, N);
      var t = new THREE.CanvasTexture(c); t.wrapS = t.wrapT = THREE.RepeatWrapping; t.repeat.set(0.5, 0.5); t.colorSpace = THREE.SRGBColorSpace; _marbleTex = texQ(t); return _marbleTex;   // 1 tile = 2 metres
    }
    // Warm textured plaster wall (taupe with fine mottling) - the default look when no wall image.
    function wallTexture() {
      if (_wallTex) return _wallTex;
      var c = document.createElement('canvas'); c.width = c.height = 256; var g = c.getContext('2d');
      g.fillStyle = '#b3a187'; g.fillRect(0, 0, 256, 256);
      for (var i = 0; i < 4200; i++) { var sh = (Math.random() - 0.5) * 26; g.fillStyle = 'rgba(' + ((179 + sh) | 0) + ',' + ((161 + sh) | 0) + ',' + ((135 + sh) | 0) + ',0.5)'; g.fillRect(Math.random() * 256, Math.random() * 256, 2, 2); }
      var t = new THREE.CanvasTexture(c); t.wrapS = t.wrapT = THREE.RepeatWrapping; t.colorSpace = THREE.SRGBColorSpace; _wallTex = texQ(t); return _wallTex;
    }
    // Crossed-plane billboard tree (volumetric from any angle), slight size/spin variance.
    function addTree(rm, x, z) {
      var s = 2.6 + Math.random() * 1.8, w = s, h = s * 1.55;
      var mat = new THREE.MeshStandardMaterial({ map: treeTexture(), transparent: false, alphaTest: 0.5, side: THREE.DoubleSide, roughness: 1 });
      var g = new THREE.Group();
      var p1 = new THREE.Mesh(new THREE.PlaneGeometry(w, h), mat); p1.position.y = h / 2; g.add(p1);
      var p2 = new THREE.Mesh(new THREE.PlaneGeometry(w, h), mat); p2.position.y = h / 2; p2.rotation.y = Math.PI / 2; g.add(p2);
      g.position.set(x, 0, z); g.rotation.y = Math.random() * Math.PI; addToRoom(rm, g);
    }
    function addTuft(rm, x, z) {
      var sp = new THREE.Sprite(new THREE.SpriteMaterial({ map: tuftTexture(), transparent: true, alphaTest: 0.3, depthWrite: false }));
      var s = 0.4 + Math.random() * 0.5; sp.scale.set(s, s, s); sp.position.set(x, s / 2, z); addToRoom(rm, sp);
    }
    function addBench(rm, x, z, ry) {
      var g = new THREE.Group();
      g.add(new THREE.Mesh(new THREE.BoxGeometry(1.6, 0.1, 0.5), benchMat));   // seat
      var back = new THREE.Mesh(new THREE.BoxGeometry(1.6, 0.5, 0.08), benchMat); back.position.set(0, 0.3, -0.21); g.add(back);
      [-0.7, 0.7].forEach(function (lx) { var lg = new THREE.Mesh(new THREE.BoxGeometry(0.1, 0.45, 0.45), benchMat); lg.position.set(lx, -0.27, 0); g.add(lg); });
      g.position.set(x, 0.5, z); g.rotation.y = ry || 0;
      addToRoom(rm, g);   // addToRoom re-bases x/z into the room group; child positions stay local to g
    }
    // Furniture & fittings: a placed prop (bench/pedestal/case/planter/table/chair/railing) at floor-fraction.
    function addFurniturePiece(rm, it) {
      var x = rm.x_offset + (it.pos_x == null ? 0.5 : it.pos_x) * rm.w;
      var z = rm.z_offset + (it.pos_y == null ? 0.5 : it.pos_y) * rm.d;
      var g = new THREE.Group(); g.position.set(x, 0, z); g.rotation.y = -(it.rotation_deg || 0) * Math.PI / 180;
      var sc = it.scale || 1;
      // Pillars take their HEIGHT from scale (3m base x scale, ~0.9-12m), keeping a fixed cross-section,
      // so the slider raises/lowers the column instead of fattening it. Uploaded assets handle their own
      // scaling (fit-to-box x scale). Other furniture scales uniformly via the group.
      var isPillar = (it.kind === 'pillar-round' || it.kind === 'pillar-square');
      var noGroupScale = isPillar || !!it.asset_path;
      g.scale.set(noGroupScale ? 1 : sc, noGroupScale ? 1 : sc, noGroupScale ? 1 : sc);
      (rm._surfaces = rm._surfaces || []).push(g);   // #1793 objects set "On top" sit on furniture
      // ---- Uploaded custom furniture (3D model or image from the library) ----
      if (it.asset_path) {
        var aext = (it.asset_ext || '').toLowerCase();
        rm._surfPending = (rm._surfPending || 0) + 1;   // #1793 "On top" objects wait for it to load
        if (aext === 'jpg' || aext === 'jpeg' || aext === 'png' || aext === 'webp') {
          loadTex(it.asset_path, function (tex) {
            var aspect = (tex.image && tex.image.width ? tex.image.width : 1) / (tex.image && tex.image.height ? tex.image.height : 1);
            var hgt = 1.6 * sc, wid = hgt * aspect;
            var pm = new THREE.MeshStandardMaterial({ map: tex, transparent: true, alphaTest: 0.4, side: THREE.DoubleSide, roughness: 1 });
            var pl = new THREE.Mesh(new THREE.PlaneGeometry(wid, hgt), pm); pl.position.y = hgt / 2; g.add(pl);
            surfaceLoaded(rm);
          }, undefined, function () { surfaceLoaded(rm); });
        } else {
          loadModel(it.asset_path, aext, function (obj) {
            var pivot = new THREE.Group(); pivot.add(obj);
            var box = new THREE.Box3().setFromObject(pivot), size = box.getSize(new THREE.Vector3());
            var maxd = Math.max(size.x, size.y, size.z) || 1;
            pivot.scale.setScalar((1.5 / maxd) * sc); pivot.updateMatrixWorld(true);
            box = new THREE.Box3().setFromObject(pivot); var c = box.getCenter(new THREE.Vector3());
            pivot.position.x += -c.x; pivot.position.z += -c.z; pivot.position.y += -box.min.y;   // centre on floor
            g.add(pivot);
            surfaceLoaded(rm);
          }, function () { surfaceLoaded(rm); });
        }
        addToRoom(rm, g);
        return;
      }
      var wood = new THREE.MeshStandardMaterial({ color: 0x6b4a2b, roughness: 0.8 });
      var stone = new THREE.MeshStandardMaterial({ color: 0xe8e2d4, roughness: 0.9 });
      var metal = new THREE.MeshStandardMaterial({ color: 0x9a9b9d, metalness: 0.7, roughness: 0.35 });
      var green = new THREE.MeshStandardMaterial({ color: 0x3f7d2f, roughness: 0.9 });
      function box(w, h, d, m, px, py, pz) { var b = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), m); b.position.set(px, py, pz); g.add(b); return b; }
      function cyl(rt, rb, h, m, px, py, pz) { var c = new THREE.Mesh(new THREE.CylinderGeometry(rt, rb, h, 16), m); c.position.set(px, py, pz); g.add(c); return c; }
      switch (it.kind) {
        case 'bench': box(1.6, 0.1, 0.5, wood, 0, 0.45, 0); box(1.6, 0.5, 0.08, wood, 0, 0.7, -0.21); [-0.7, 0.7].forEach(function (lx) { box(0.1, 0.45, 0.45, wood, lx, 0.22, 0); }); break;
        case 'pedestal': box(0.5, 1.1, 0.5, stone, 0, 0.55, 0); box(0.62, 0.06, 0.62, stone, 0, 1.11, 0); break;
        case 'case': box(0.8, 0.9, 0.8, wood, 0, 0.45, 0); var vc = new THREE.Mesh(new THREE.BoxGeometry(0.74, 0.9, 0.74), glassMat); vc.position.set(0, 1.35, 0); g.add(vc); box(0.84, 0.05, 0.84, metal, 0, 1.82, 0); break;
        case 'planter': cyl(0.28, 0.34, 0.5, stone, 0, 0.25, 0); var fol = new THREE.Mesh(new THREE.SphereGeometry(0.42, 12, 10), green); fol.position.set(0, 0.92, 0); fol.scale.set(1, 1.2, 1); g.add(fol); break;
        case 'table': box(1.2, 0.06, 0.7, wood, 0, 0.74, 0); [[-0.5, -0.28], [0.5, -0.28], [-0.5, 0.28], [0.5, 0.28]].forEach(function (p) { box(0.07, 0.74, 0.07, wood, p[0], 0.37, p[1]); }); break;
        case 'chair': box(0.45, 0.06, 0.45, wood, 0, 0.45, 0); box(0.45, 0.5, 0.06, wood, 0, 0.7, -0.2); [[-0.18, -0.18], [0.18, -0.18], [-0.18, 0.18], [0.18, 0.18]].forEach(function (p) { box(0.05, 0.45, 0.05, wood, p[0], 0.22, p[1]); }); break;
        case 'railing': {
          // Stanchion-and-rope barrier. Poles either follow explicit per-pole offsets (it.poles, set by
          // dragging them in the Builder) or are evenly spaced by count (it.segments). The rope between
          // consecutive poles drapes in a sagging curve, not a straight bar.
          var ropeMat = new THREE.MeshStandardMaterial({ color: 0x8a1f2b, roughness: 0.8 });
          var pts = [];
          if (it.poles && it.poles.length >= 2) { it.poles.forEach(function (p) { pts.push({ x: p.x, z: p.z }); }); }
          else { var n = Math.max(2, Math.min(20, it.segments || 2)), span = 1.4, x0 = -(n - 1) * span / 2; for (var pi = 0; pi < n; pi++) pts.push({ x: x0 + pi * span, z: 0 }); }
          // Linked railings: if another railing in this room already has a pole at the same spot,
          // share it (draw one pole, not two) so a chain of railings reads as continuous.
          var reg = (railPoleReg[rm.id] = railPoleReg[rm.id] || []);
          var ry2 = -(it.rotation_deg || 0) * Math.PI / 180, cosr = Math.cos(ry2), sinr = Math.sin(ry2);
          pts.forEach(function (p) {
            var lx = p.x * sc, lz = p.z * sc;
            var wx = x + lx * cosr + lz * sinr, wz = z - lx * sinr + lz * cosr;   // room-space pole position
            if (reg.some(function (q) { return Math.hypot(q.x - wx, q.z - wz) < 0.4; })) { return; }   // shared with a linked railing
            reg.push({ x: wx, z: wz });
            cyl(0.04, 0.04, 0.95, metal, p.x, 0.475, p.z);
            var ball = new THREE.Mesh(new THREE.SphereGeometry(0.06, 10, 8), metal); ball.position.set(p.x, 0.98, p.z); g.add(ball);
          });
          for (var ri = 0; ri < pts.length - 1; ri++) {
            var a = pts[ri], b = pts[ri + 1];
            var curve = new THREE.QuadraticBezierCurve3(new THREE.Vector3(a.x, 0.86, a.z), new THREE.Vector3((a.x + b.x) / 2, 0.42, (a.z + b.z) / 2), new THREE.Vector3(b.x, 0.86, b.z));
            g.add(new THREE.Mesh(new THREE.TubeGeometry(curve, 16, 0.03, 6, false), ropeMat));
          }
          break;
        }
        // Architectural columns with a base + capital (classical look). Height = 3m x scale (adjustable).
        case 'pillar-round': { var ph = 3.0 * sc; cyl(0.3, 0.34, ph, stone, 0, ph / 2, 0); box(0.82, 0.12, 0.82, stone, 0, 0.06, 0); box(0.78, 0.16, 0.78, stone, 0, ph - 0.08, 0); break; }
        case 'pillar-square': { var ph2 = 3.0 * sc; box(0.5, ph2, 0.5, stone, 0, ph2 / 2, 0); box(0.78, 0.12, 0.78, stone, 0, 0.06, 0); box(0.74, 0.16, 0.74, stone, 0, ph2 - 0.08, 0); break; }
        // Billboard people (crossed planes so they read from any angle).
        case 'person-man': case 'person-woman': {
          // Bright, always-camera-facing sprite (unlit) so the figure is clearly visible from any angle
          // and at any room brightness (the old lit crossed-planes read as a dark thin cutout).
          var pkind = (it.kind === 'person-woman') ? 'woman' : 'man', pth = 1.75, ptw = pth * 0.5;
          var psp = new THREE.Sprite(new THREE.SpriteMaterial({ map: personTexture(pkind), transparent: true, depthWrite: true }));
          psp.scale.set(ptw, pth, 1); psp.position.y = pth / 2; g.add(psp);
          break;
        }
        // Free-standing archway: two piers + a semicircular arch (sunlight + shadows pass through the opening).
        case 'arch': {
          var aw = 1.9, pierW = 0.3, depth = 0.42, rA = aw / 2 - pierW / 2, legH = 1.9;
          [-(rA), rA].forEach(function (axp) { box(pierW, legH, depth, stone, axp, legH / 2, 0); });
          var ring = new THREE.Mesh(new THREE.TorusGeometry(rA, pierW / 2, 8, 24, Math.PI), stone);
          ring.position.set(0, legH, 0); g.add(ring);
          break;
        }
        default: box(0.5, 1.0, 0.5, stone, 0, 0.5, 0);
      }
      addToRoom(rm, g);
    }
    function renderOutdoor(rm) {
      var SH = (rm.shape && rm.shape.length >= 3) ? rm.shape : null;
      var gtex = grassTexture().clone(); gtex.needsUpdate = true; gtex.wrapS = gtex.wrapT = THREE.RepeatWrapping;
      var grassMat = new THREE.MeshStandardMaterial({ map: gtex, roughness: 1 });
      var ground;
      var gHoles = holesFor(rm);   // #1169 stairwell openings in the grass
      if (SH) {   // grass follows the room's polygon shape (so shaping the park works)
        var gs = new THREE.Shape();
        SH.forEach(function (p, j) { var px = p.x * rm.w, pz = p.z * rm.d; if (j === 0) gs.moveTo(px, pz); else gs.lineTo(px, pz); });
        gs.closePath(); addHoles(gs, gHoles);
        gtex.repeat.set(0.3, 0.3);   // ShapeGeometry UVs are in metres
        ground = new THREE.Mesh(new THREE.ShapeGeometry(gs), grassMat);
        ground.rotation.x = Math.PI / 2; ground.position.set(rm.x_offset, 0.01, rm.z_offset);
      } else if (gHoles.length) {
        gtex.repeat.set(0.3, 0.3);
        ground = new THREE.Mesh(shapeWithHoles([[0, 0], [rm.w, 0], [rm.w, rm.d], [0, rm.d]], gHoles), grassMat);
        ground.rotation.x = Math.PI / 2; ground.position.set(rm.x_offset, 0.01, rm.z_offset);
      } else {
        gtex.repeat.set(rm.w * 0.3, rm.d * 0.3);   // PlaneGeometry UVs are 0..1
        ground = new THREE.Mesh(new THREE.PlaneGeometry(rm.w, rm.d), grassMat);
        ground.rotation.x = -Math.PI / 2; ground.position.set(rm.x_offset + rm.w / 2, 0.01, rm.z_offset + rm.d / 2);
      }
      addToRoom(rm, ground);
      var path = new THREE.Mesh(new THREE.PlaneGeometry(Math.min(2.2, rm.w * 0.3), rm.d), pathMat);
      path.rotation.x = -Math.PI / 2; path.position.set(rm.x_offset + rm.w / 2, 0.02, rm.z_offset + rm.d / 2); addToRoom(rm, path);
      var ox = rm.x_offset, oz = rm.z_offset, W = rm.w, D = rm.d;
      // trees clustered around the edges (clear of the central path)
      [[0.12, 0.16], [0.30, 0.12], [0.70, 0.13], [0.86, 0.18], [0.10, 0.62], [0.14, 0.86], [0.50, 0.92], [0.88, 0.6], [0.86, 0.85], [0.50, 0.07]]
        .forEach(function (s) { addTree(rm, ox + W * s[0], oz + D * s[1]); });
      addBench(rm, ox + W * 0.35, oz + D * 0.5, 0); addBench(rm, ox + W * 0.65, oz + D * 0.5, Math.PI);
      // scattered grass tufts for ground-level detail
      var n = Math.min(70, Math.max(24, Math.round(W * D * 0.12)));
      for (var i = 0; i < n; i++) { addTuft(rm, ox + W * (0.05 + Math.random() * 0.9), oz + D * (0.05 + Math.random() * 0.9)); }
    }
    // #1169 stairwell openings: a hole in the floor (or grass) above each inter-floor
    // staircase, so descending stairs are visible + walkable instead of hidden under a solid floor.
    var stairOpenings = [];
    (BUILDING && BUILDING.stairs ? BUILDING.stairs : []).forEach(function (st) {
      var from = st.from_floor || 0, to = (st.to_floor == null ? 1 : st.to_floor);
      if (from === to) return;
      var w = st.width || 1.4, legLen = st.length || 3, h = (st.hand === 'left') ? -1 : 1, legLen2 = st.length2 || legLen;
      var pts = (st.kind === 'elbow')
        ? [[-w / 2, 0], [w / 2, 0], [-w / 2, legLen], [w / 2, legLen], [h * (w / 2 + legLen2), legLen - w / 2], [h * (w / 2 + legLen2), legLen + w / 2]]
        : [[-w / 2, -legLen / 2], [w / 2, -legLen / 2], [-w / 2, legLen / 2], [w / 2, legLen / 2]];
      var a = (st.rot || 0) * Math.PI / 180, ca = Math.cos(a), sa = Math.sin(a), mnx = 1e9, mxx = -1e9, mnz = 1e9, mxz = -1e9;
      pts.forEach(function (p) { var wx = st.x + p[0] * ca + p[1] * sa, wz = st.z - p[0] * sa + p[1] * ca; if (wx < mnx) mnx = wx; if (wx > mxx) mxx = wx; if (wz < mnz) mnz = wz; if (wz > mxz) mxz = wz; });
      stairOpenings.push({ floor: Math.max(from, to), fromF: from, toF: to, x0: mnx, x1: mxx, z0: mnz, z1: mxz });
    });
    function holesFor(rm) {
      var out = [], rf = rm.floor || 0;
      stairOpenings.forEach(function (op) {
        if (op.floor !== rf) return;
        var x0 = Math.max(0.05, op.x0 - rm.x_offset), x1 = Math.min(rm.w - 0.05, op.x1 - rm.x_offset);
        var z0 = Math.max(0.05, op.z0 - rm.z_offset), z1 = Math.min(rm.d - 0.05, op.z1 - rm.z_offset);
        if (x1 - x0 > 0.3 && z1 - z0 > 0.3) out.push({ x0: x0, x1: x1, z0: z0, z1: z1 });
      });
      return out;
    }
    function ceilingHolesFor(rm) {   // a stair coming up FROM this room pierces its ceiling (the floor above)
      var out = [], af = (rm.floor || 0) + 1;
      stairOpenings.forEach(function (op) {
        if (op.floor !== af) return;
        var x0 = Math.max(0.05, op.x0 - rm.x_offset), x1 = Math.min(rm.w - 0.05, op.x1 - rm.x_offset);
        var z0 = Math.max(0.05, op.z0 - rm.z_offset), z1 = Math.min(rm.d - 0.05, op.z1 - rm.z_offset);
        if (x1 - x0 > 0.3 && z1 - z0 > 0.3) out.push({ x0: x0, x1: x1, z0: z0, z1: z1 });
      });
      return out;
    }
    function addHoles(shape, holes) { holes.forEach(function (hp) { var path = new THREE.Path(); path.moveTo(hp.x0, hp.z0); path.lineTo(hp.x1, hp.z0); path.lineTo(hp.x1, hp.z1); path.lineTo(hp.x0, hp.z1); path.closePath(); shape.holes.push(path); }); return shape; }
    function shapeWithHoles(outline, holes) { var s = new THREE.Shape(); outline.forEach(function (p, i) { if (i === 0) s.moveTo(p[0], p[1]); else s.lineTo(p[0], p[1]); }); s.closePath(); return new THREE.ShapeGeometry(addHoles(s, holes)); }
    // #1276: build one room's shell (walls/floor/ceiling/furniture/doors). Wrapped from a
    // forEach so a lazy building can build it on approach and dispose it on leave; a non-lazy
    // building builds every room once up-front (see the invocation after this function).
    function buildRoomShell(rm, i) {
      var _rg = roomGroup(rm);
      if (_rg.shellBuilt) { return; }
      _rg.shellBuilt = true;
      delete _disposedRooms[rm.id];   // (re)building this room - re-enable addToRoom for it
      var cx = rm.x_offset + rm.w / 2, cz = rm.z_offset + rm.d / 2;
      RH = rm.h || WALL_H;   // this room's wall height (per-room, not building-wide)
      _curRoom = rm;         // wallSeg/wallSegH add into this room's (possibly rotated) group
      // #1793 rebuilt with the furniture below; placed objects still in the room stay surfaces,
      // and loads already counted keep their count (each one calls surfaceLoaded once).
      rm._surfaces = (rm._surfaces || []).filter(function (o) { return o.userData && o.userData.stop && o.parent; });
      (rm.furniture || []).forEach(function (it) { addFurniturePiece(rm, it); });   // furniture & fittings (indoor + outdoor)
      surfaceLoaded(rm, true);
      // #1156 Photoreal capture: a room can be backed by an uploaded scan shell (glTF/OBJ/STL/PLY).
      // It is loaded additively into the room group at the room's corner origin, scaled to fit; the
      // built floor/walls stay in place (collision + fallback) and object placements + the live
      // overlay are added on top, so they keep working over the scan.
      if (rm.scan_shell) {
        (function (room) {
          var ext = (String(room.scan_shell).split('?')[0].split('.').pop() || 'glb').toLowerCase();
          loadModel(room.scan_shell, ext, function (obj) {
            var sc = room.scan_shell_scale || 1; obj.scale.setScalar(sc);
            var grp = new THREE.Group(); grp.add(obj);
            grp.position.set(room.x_offset, 0, room.z_offset);   // addToRoom converts to the room group's local origin
            addToRoom(room, grp);
          }, function () { console.warn('[exhibition] scan shell failed to load:', room.scan_shell); });
        })(rm);
      }
      if (rm.is_outdoor) { renderOutdoor(rm); return; }   // #1170 open-air: no walls/ceiling/dividers
      // Decorated/painted wall material (#wall-pictures): each edge can carry its OWN image
      // (rm.wall_images[edge]); otherwise the room's all-walls default (rm.wall_image); else plain
      // plaster. Materials are cached per image path so a shared image is uploaded once.
      var _wmCache = {};
      function wallMaterial(edge) {
        var imgs = rm.wall_images || {};
        var path = (imgs[edge] != null) ? imgs[edge] : (rm.wall_image || null);
        if (path) {
          if (_wmCache[path]) return _wmCache[path];
          var m = new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 1, side: THREE.DoubleSide });
          loadTex(path, function (tex) { m.map = tex; m.needsUpdate = true; });
          _wmCache[path] = m; return m;
        }
        // No image: fall back to a painted solid colour (per-edge, then all-walls), else plaster.
        var cols = rm.wall_colors || {};
        var col = (cols[edge] != null) ? cols[edge] : (rm.wall_color || null);
        if (col) { var ck = 'c:' + col; if (_wmCache[ck]) return _wmCache[ck]; var cm = new THREE.MeshStandardMaterial({ color: col, roughness: 0.9, side: THREE.DoubleSide }); _wmCache[ck] = cm; return cm; }
        return wallMat;
      }
      var rwMat = wallMaterial(-1);   // -1 = no edge override => all-walls default (used by auto-row branch)
      // #1176: every plan-mode room renders through the polygon/edge path. A room with no explicit
      // shape falls back to a unit rectangle so planWall is never needed (auto-row buildings stay null).
      var SHAPE = (rm.shape && rm.shape.length >= 3) ? rm.shape : (PLAN_MODE ? [{ x: 0, z: 0 }, { x: 1, z: 0 }, { x: 1, z: 1 }, { x: 0, z: 1 }] : null);
      if (SHAPE) {
        // ---- Custom polygon footprint: floor + ceiling + a wall per edge ----
        var shp = new THREE.Shape();
        SHAPE.forEach(function (p, j) { var px = p.x * rm.w, pz = p.z * rm.d; if (j === 0) shp.moveTo(px, pz); else shp.lineTo(px, pz); });
        shp.closePath();
        addHoles(shp, holesFor(rm));   // #1169 stairwell openings
        // Floor picture priority: an uploaded floor_image (stretched photo) > floor-plan tracing > polished marble.
        var floorPicP = rm.floor_image || rm.floorplan;
        var tileM = rm.floor_tile_m || 2;   // configurable floor tile size (m): marble tiles + floor-image grout
        var fmatP;
        if (floorPicP) {
          fmatP = new THREE.MeshStandardMaterial({ color: 0x8a8f96, roughness: rm.floor_image ? 0.82 : 0.95, side: THREE.DoubleSide });
        } else {
          var mtex = marbleTexture().clone(); mtex.wrapS = mtex.wrapT = THREE.RepeatWrapping; mtex.repeat.set(1 / tileM, 1 / tileM); mtex.needsUpdate = true;   // per-room tile size
          fmatP = new THREE.MeshStandardMaterial({ map: mtex, color: 0xdccdab, roughness: 0.5, side: THREE.DoubleSide });
        }
        var flP = new THREE.Mesh(new THREE.ShapeGeometry(shp), fmatP);
        flP.rotation.x = Math.PI / 2; flP.position.set(rm.x_offset, 0, rm.z_offset); addToRoom(rm, flP);
        // ShapeGeometry UV is in metres: an uploaded floor image TILES at tileM (optionally with a grout grid); a floorplan tracing stretches once.
        if (floorPicP) { loadTex(floorPicP, function (tex) {
          var ft;
          if (rm.floor_image && rm.floor_grout) { ft = groutFloorTex(tex, 1 / tileM, 1 / tileM, groutLineW(rm.floor_grout_mm, tileM)); }
          else { ft = tex; ft.wrapS = ft.wrapT = THREE.RepeatWrapping; ft.repeat.set(rm.floor_image ? 1 / tileM : 1 / rm.w, rm.floor_image ? 1 / tileM : 1 / rm.d); }
          fmatP.map = ft; fmatP.color.set(0xffffff); fmatP.needsUpdate = true;
        }); }
        if (rm.ceiling) {
          var cmatP = new THREE.MeshBasicMaterial({ side: THREE.DoubleSide });
          var clP = new THREE.Mesh(new THREE.ShapeGeometry(shp), cmatP);
          clP.rotation.x = Math.PI / 2; clP.position.set(rm.x_offset, rm.h || WALL_H, rm.z_offset); addToRoom(rm, clP);
          // ShapeGeometry UV is in metres, so scale the texture to one copy over the whole ceiling
          // (without this it clamps to the edge pixel and the ceiling reads as one flat colour).
          loadTex(rm.ceiling, function (tex) { tex.wrapS = tex.wrapT = THREE.ClampToEdgeWrapping; tex.repeat.set(1 / rm.w, 1 / rm.d); cmatP.map = tex; cmatP.needsUpdate = true; });
        }
        var ccx = 0, ccz = 0;   // polygon centroid (unrotated world) for outward door labels
        SHAPE.forEach(function (p) { ccx += rm.x_offset + p.x * rm.w; ccz += rm.z_offset + p.z * rm.d; });
        ccx /= SHAPE.length; ccz /= SHAPE.length;
        // Dark marble border band along each room edge (the gallery-floor inlay in the reference).
        if (!floorPicP) {
          var bandMat = new THREE.MeshStandardMaterial({ color: 0x3a342c, roughness: 0.28, side: THREE.DoubleSide });
          var BW = 0.55;
          for (var be = 0; be < SHAPE.length; be++) {
            var qa = SHAPE[be], qb = SHAPE[(be + 1) % SHAPE.length];
            var qax = rm.x_offset + qa.x * rm.w, qaz = rm.z_offset + qa.z * rm.d, qbx = rm.x_offset + qb.x * rm.w, qbz = rm.z_offset + qb.z * rm.d;
            var elen = Math.hypot(qbx - qax, qbz - qaz); if (elen < 0.4) continue;
            var eang = Math.atan2(qbz - qaz, qbx - qax), emx = (qax + qbx) / 2, emz = (qaz + qbz) / 2;
            var inx = -Math.sin(eang), inz = Math.cos(eang);   // inward normal (toward centroid)
            if ((ccx - emx) * inx + (ccz - emz) * inz < 0) { inx = -inx; inz = -inz; }
            var band = new THREE.Mesh(new THREE.PlaneGeometry(elen, BW), bandMat);
            band.rotation.x = -Math.PI / 2; band.rotation.z = -eang;   // lay flat, align length to the edge
            band.position.set(emx + inx * BW / 2, 0.02, emz + inz * BW / 2);   // sit just above the marble
            addToRoom(rm, band);
          }
        }
        // Legacy rect-style doors ({wall:north|south|east|west}) on a now-shaped room
        // are otherwise dropped (edgeWall only cuts edge-indexed doors). Map each to
        // the polygon edge whose outward normal best matches that side, so it renders.
        (rm.doors || []).forEach(function (d) {
          if (typeof d.edge === 'number' || !d.wall) return;
          var want = { north: [0, -1], south: [0, 1], west: [-1, 0], east: [1, 0] }[d.wall]; if (!want) return;
          var bestE = -1, bestDot = -2;
          for (var ei = 0; ei < SHAPE.length; ei++) {
            var pa2 = SHAPE[ei], pb2 = SHAPE[(ei + 1) % SHAPE.length];
            var ex = (pb2.x - pa2.x) * rm.w, ez = (pb2.z - pa2.z) * rm.d, el = Math.hypot(ex, ez) || 1;
            var mxw = rm.x_offset + (pa2.x + pb2.x) / 2 * rm.w, mzw = rm.z_offset + (pa2.z + pb2.z) / 2 * rm.d;
            var nx = -ez / el, nz = ex / el;
            if ((mxw - ccx) * nx + (mzw - ccz) * nz < 0) { nx = -nx; nz = -nz; }
            var dot = nx * want[0] + nz * want[1];
            if (dot > bestDot) { bestDot = dot; bestE = ei; }
          }
          if (bestE >= 0) d.edge = bestE;
        });
        for (var e = 0; e < SHAPE.length; e++) {
          var pa = SHAPE[e], pb = SHAPE[(e + 1) % SHAPE.length];
          edgeWall(rm, e, rm.x_offset + pa.x * rm.w, rm.z_offset + pa.z * rm.d, rm.x_offset + pb.x * rm.w, rm.z_offset + pb.z * rm.d, wallMaterial(e), ccx, ccz);
        }
      } else {
        var fmat = new THREE.MeshStandardMaterial({ color: 0x8a8f96, roughness: rm.floor_image ? 0.82 : 0.95, side: THREE.DoubleSide });
        var rhStair = holesFor(rm), fl, metreUV = rhStair.length > 0;
        if (rhStair.length) { fl = new THREE.Mesh(shapeWithHoles([[0, 0], [rm.w, 0], [rm.w, rm.d], [0, rm.d]], rhStair), fmat); fl.rotation.x = Math.PI / 2; fl.position.set(rm.x_offset, 0, rm.z_offset); }
        else { fl = new THREE.Mesh(new THREE.PlaneGeometry(rm.w, rm.d), fmat); fl.rotation.x = -Math.PI / 2; fl.position.set(cx, 0, cz); }
        addToRoom(rm, fl);
        // Floor picture priority: uploaded floor_image > floor-plan tracing. PlaneGeometry UVs are 0..1 (1:1);
        // the stairwell shapeWithHoles path uses metre UVs, so scale one stretched copy over the whole floor.
        var floorPic = rm.floor_image || rm.floorplan;
        var rTileM = rm.floor_tile_m || 2;
        if (floorPic) { loadTex(floorPic, function (tex) {
          if (rm.floor_image) {
            var ru = metreUV ? 1 / rTileM : rm.w / rTileM, rv = metreUV ? 1 / rTileM : rm.d / rTileM;   // tile at the configured size
            if (rm.floor_grout) { fmat.map = groutFloorTex(tex, ru, rv, groutLineW(rm.floor_grout_mm, rTileM)); }
            else { tex.wrapS = tex.wrapT = THREE.RepeatWrapping; tex.repeat.set(ru, rv); fmat.map = tex; }
          } else if (metreUV) { tex.wrapS = tex.wrapT = THREE.ClampToEdgeWrapping; tex.repeat.set(1 / rm.w, 1 / rm.d); fmat.map = tex; }   // stretch floorplan tracing
          else { fmat.map = tex; }
          fmat.color.set(0xffffff); fmat.needsUpdate = true;
        }); }
        if (rm.ceiling) {                               // painted ceiling image
          var cmat = new THREE.MeshBasicMaterial({ side: THREE.DoubleSide });
          var cl = new THREE.Mesh(new THREE.PlaneGeometry(rm.w, rm.d), cmat);
          cl.rotation.x = Math.PI / 2; cl.position.set(cx, rm.h || WALL_H, cz);   // faces down
          addToRoom(rm, cl);
          loadTex(rm.ceiling, function (tex) { cmat.map = tex; cmat.needsUpdate = true; });
        }
        // #1176: plan-mode rooms always render through the polygon/edge path above (every room has a
        // shape now), so this branch is only the legacy auto-ROW layout: back+front full walls with
        // doorways auto-cut between consecutive rooms.
        var rx = rm.x_offset + rm.w;
        wallSeg(rm.w, cx, rm.z_offset, 0, rwMat);
        wallSeg(rm.w, cx, rm.z_offset + rm.d, Math.PI, rwMat);
        if (i === 0) wallSeg(rm.d, rm.x_offset, cz, Math.PI / 2, rwMat);
        if (i === ROOMS.length - 1) {
          wallSeg(rm.d, rx, cz, -Math.PI / 2, rwMat);
        } else {
          var half = (rm.d - DOOR) / 2;
          wallSeg(half, rx, cz - rm.d / 2 + half / 2, -Math.PI / 2, rwMat);
          wallSeg(half, rx, cz + rm.d / 2 - half / 2, -Math.PI / 2, rwMat);
        }
      }
      // No ceiling image set: cap the room with a plaster ceiling + a fancy cornice
      // (crown moulding) running around the top of the walls.
      if (!rm.ceiling) {
        var ceilY = rm.h || WALL_H, ceilHoles = ceilingHolesFor(rm);   // #1169 open the ceiling where a stair rises into the room above
        if (SHAPE) {
          var csh = new THREE.Shape(); SHAPE.forEach(function (p, j) { var px = p.x * rm.w, pz = p.z * rm.d; if (j === 0) csh.moveTo(px, pz); else csh.lineTo(px, pz); }); csh.closePath(); addHoles(csh, ceilHoles);
          var dcl = new THREE.Mesh(new THREE.ShapeGeometry(csh), ceilMat); dcl.rotation.x = Math.PI / 2; dcl.position.set(rm.x_offset, ceilY, rm.z_offset); addToRoom(rm, dcl);
          var gcx = 0, gcz = 0; SHAPE.forEach(function (p) { gcx += rm.x_offset + p.x * rm.w; gcz += rm.z_offset + p.z * rm.d; }); gcx /= SHAPE.length; gcz /= SHAPE.length;
          for (var ce = 0; ce < SHAPE.length; ce++) { var ca = SHAPE[ce], cb = SHAPE[(ce + 1) % SHAPE.length]; addCornice(rm, rm.x_offset + ca.x * rm.w, rm.z_offset + ca.z * rm.d, rm.x_offset + cb.x * rm.w, rm.z_offset + cb.z * rm.d, ceilY, gcx, gcz); }
        } else {
          var dclr = ceilHoles.length
            ? new THREE.Mesh(shapeWithHoles([[0, 0], [rm.w, 0], [rm.w, rm.d], [0, rm.d]], ceilHoles), ceilMat)
            : new THREE.Mesh(new THREE.PlaneGeometry(rm.w, rm.d), ceilMat);
          dclr.rotation.x = Math.PI / 2; dclr.position.set(ceilHoles.length ? rm.x_offset : cx, ceilY, ceilHoles.length ? rm.z_offset : cz); addToRoom(rm, dclr);
          var x0 = rm.x_offset, z0 = rm.z_offset, x1 = rm.x_offset + rm.w, z1 = rm.z_offset + rm.d;
          addCornice(rm, x0, z0, x1, z0, ceilY, cx, cz); addCornice(rm, x1, z0, x1, z1, ceilY, cx, cz);
          addCornice(rm, x1, z1, x0, z1, ceilY, cx, cz); addCornice(rm, x0, z1, x0, z0, ceilY, cx, cz);
        }
      }
      // #1469: interior dividers are surfaced like any other wall. They are keyed
      // by their string id (`wall-1780600482102`) rather than a numeric edge
      // index, and the "|b" suffix addresses the BACK face - the same convention
      // placements already use to hang a picture on the far side of a divider.
      // Until now they were hardcoded to `wallMat`, so a divider always rendered
      // in plain plaster while the walls around it could be painted or papered.
      //
      // Each face resolves independently. When both resolve to the same material
      // (the common case - no override, or one that applies to the whole wall) it
      // stays a SINGLE double-sided plane, exactly as before. Only when the two
      // faces genuinely differ does it build two coincident single-sided planes,
      // which cannot z-fight because each renders the opposite face.
      var _sideCache = {};
      function sideVariant(mat, side) {
        if (mat.side === side) return mat;
        var k = (mat.uuid || '') + ':' + side;
        if (_sideCache[k]) return _sideCache[k];
        var c = mat.clone(); c.side = side; _sideCache[k] = c; return c;
      }
      (rm.walls || []).forEach(function (w) {          // interior dividers (normalized within room)
        var ax = rm.x_offset + w.x1 * rm.w, az = rm.z_offset + w.z1 * rm.d, bx = rm.x_offset + w.x2 * rm.w, bz = rm.z_offset + w.z2 * rm.d;
        var len = Math.hypot(bx - ax, bz - az); if (len < 0.1) return;
        var ang = Math.atan2(bz - az, bx - ax);
        var px = (ax + bx) / 2, py = RH / 2, pz = (az + bz) / 2;
        var fMat = wallMaterial(w.id), bMat = wallMaterial(w.id + '|b');
        if (fMat === bMat) {
          var m = new THREE.Mesh(new THREE.PlaneGeometry(len, RH), fMat);
          m.position.set(px, py, pz); m.rotation.y = -ang; addToRoom(rm, m); _collide(m, rm);
        } else {
          var mf = new THREE.Mesh(new THREE.PlaneGeometry(len, RH), sideVariant(fMat, THREE.FrontSide));
          mf.position.set(px, py, pz); mf.rotation.y = -ang; addToRoom(rm, mf);
          var mb = new THREE.Mesh(new THREE.PlaneGeometry(len, RH), sideVariant(bMat, THREE.BackSide));
          mb.position.set(px, py, pz); mb.rotation.y = -ang; addToRoom(rm, mb);
          _collide(mf, rm);   // one collider is enough: the two planes are coincident
        }
      });
      // Live conservation status tint (hidden until the Live button is pressed).
      (function () {
        var lv = rm.live || { status: 'none' };
        var tmat = new THREE.MeshBasicMaterial({ color: STATUS_COLOR[lv.status] || STATUS_COLOR.none, transparent: true, opacity: 0.3, side: THREE.DoubleSide, depthWrite: false });
        var tmesh;
        if (SHAPE) {
          var ts = new THREE.Shape(); SHAPE.forEach(function (p, j) { var px = p.x * rm.w, pz = p.z * rm.d; if (j === 0) ts.moveTo(px, pz); else ts.lineTo(px, pz); }); ts.closePath();
          tmesh = new THREE.Mesh(new THREE.ShapeGeometry(ts), tmat); tmesh.rotation.x = Math.PI / 2; tmesh.position.set(rm.x_offset, 0.04, rm.z_offset);
        } else {
          tmesh = new THREE.Mesh(new THREE.PlaneGeometry(rm.w, rm.d), tmat); tmesh.rotation.x = -Math.PI / 2; tmesh.position.set(cx, 0.04, cz);
        }
        tmesh.visible = false;
        addToRoom(rm, tmesh); roomTints.push(tmesh);
      })();
      // Clickable "MAP" plaque on the back wall's left corner (usually white space).
      var mapIcon = makeWallIcon();
      mapIcon.position.set(rm.x_offset + 0.5, Math.min(RH - 0.4, 1.6), rm.z_offset + 0.06);
      mapIcon.userData.action = 'minimap';
      addToRoom(rm, mapIcon); pickables.push(mapIcon);
    }

    // #1276 build-on-approach / dispose-on-leave radii. build < dispose = hysteresis, so a
    // room's loads finish well before it can be disposed and rooms do not thrash on the edge.
    var SHELL_BUILD_R2 = 70 * 70, DISPOSE_R2 = 120 * 120;
    function buildNearShells() {
      var p = camera.position;   // the camera IS controls.object; this first runs before the controls exist
      for (var i = 0; i < ROOMS.length; i++) {
        var rm = ROOMS[i], rg = roomGroups[rm.id];
        if (rg && rg.shellBuilt) { continue; }
        var c = roomWorld(rm, rm.x_offset + rm.w / 2, rm.z_offset + rm.d / 2);
        var dx = p.x - c.x, dz = p.z - c.z;
        if (dx * dx + dz * dz < SHELL_BUILD_R2) { buildRoomShell(rm, i); }
      }
    }
    // #1276: free a far room's GPU resources - dispose per-room geometry + non-shared
    // materials/textures, splice its colliders, and reset its object stops so they rebuild on
    // return. Shared singleton materials are never disposed. In-room Gaussian splats are detached
    // from the shared DropInViewer too (#1278), freeing their GPU memory; they re-add on return.
    function disposeRoom(rm) {
      var rg = roomGroups[rm.id];
      if (!rg) { return; }
      rg.g.traverse(function (o) {
        if (o.geometry && o.geometry.dispose) { try { o.geometry.dispose(); } catch (e) {} }
        if (o.material) {
          var ms = Array.isArray(o.material) ? o.material : [o.material];
          ms.forEach(function (m) {
            // #1279 never dispose a shared singleton material (the original 8 via SHARED_MATS,
            // plus anything tagged userData.shared - pedestal/path/bench reused across rooms).
            if (!m || SHARED_MATS.indexOf(m) !== -1 || (m.userData && m.userData.shared)) { return; }
            ['map', 'normalMap', 'roughnessMap', 'metalnessMap', 'emissiveMap', 'aoMap', 'alphaMap'].forEach(function (t) {
              // #1279 a memoized texture (tree/tuft/person) is shared across rooms - skip it;
              // per-room textures (incl. marble/grass .clone()s) are not tagged and do get freed.
              if (m[t] && m[t].dispose && !(m[t].userData && m[t].userData.shared)) { try { m[t].dispose(); } catch (e) {} }
            });
            try { m.dispose(); } catch (e) {}
          });
        }
      });
      scene.remove(rg.g);
      if (rg.colliders && rg.colliders.length) {
        for (var ci = colliders.length - 1; ci >= 0; ci--) { if (rg.colliders.indexOf(colliders[ci]) !== -1) { colliders.splice(ci, 1); } }
      }
      for (var si = 0; si < STOPS.length; si++) { if (STOPS[si]._room === rm) { STOPS[si]._built = false; } }
      disposeRoomSplats(rm.id);   // #1278 free this room's Gaussian-splat GPU memory (re-adds on return via the _built reset)
      _disposedRooms[rm.id] = true;
      delete roomGroups[rm.id];
    }
    function disposeFarRooms() {
      var p = controls.object.position;
      for (var k in roomGroups) {
        var rg = roomGroups[k];
        if (!rg.shellBuilt || !rg.rm) { continue; }
        if (curRoom && rg.rm.id === curRoom.id) { continue; }   // never dispose the room the visitor is in
        var dx = p.x - rg.cwx, dz = p.z - rg.cwz;
        if (dx * dx + dz * dz > DISPOSE_R2) { disposeRoom(rg.rm); }
      }
    }
    // Build the shells: a small building builds them all up-front (unchanged); a lazy building
    // builds the spawn room + nearby rooms now and streams the rest via cullRooms.
    if (!LAZY) {
      ROOMS.forEach(function (rm, i) { buildRoomShell(rm, i); });
    } else {
      buildRoomShell(curRoom, ROOMS.indexOf(curRoom));
      buildNearShells();
    }

    // #1169 stairs: a straight flight or an L-shaped "elbow" linking two floors; click to change floor.
    (BUILDING && BUILDING.stairs ? BUILDING.stairs : []).forEach(function (st) {
      if ((st.from_floor || 0) === (st.to_floor == null ? 1 : st.to_floor)) return;   // must link two different floors
      var x = st.x, z = st.z, y0 = (st.from_floor || 0) * FLOOR_H, y1 = (st.to_floor || 1) * FLOOR_H;
      var rise = y1 - y0, width = st.width || 1.4, legLen = st.length || 3;   // legLen = run of each flight (metres)
      var stepMat = new THREE.MeshStandardMaterial({ color: 0xb6b1a8, roughness: 1 });
      // Build in a local group at (x,z), then spin by st.rot so it can face any way.
      var grp = new THREE.Group(); grp.position.set(x, 0, z); grp.rotation.y = (st.rot || 0) * Math.PI / 180; scene.add(grp);
      function flight(sx, sz, axis, ya, yb, m, depth, sign) {
        sign = sign || 1;
        for (var s = 0; s < m; s++) {
          var fy = ya + (s + 0.5) * (yb - ya) / m, step;
          if (axis === 'z') { step = new THREE.Mesh(new THREE.BoxGeometry(width, 0.18, depth), stepMat); step.position.set(sx, fy, sz + sign * s * depth); }
          else { step = new THREE.Mesh(new THREE.BoxGeometry(depth, 0.18, width), stepMat); step.position.set(sx + sign * s * depth, fy, sz); }
          grp.add(step);
        }
      }
      var footL, topL, hit, legSpecs = [];
      if (st.kind === 'elbow') {
        var h = (st.hand === 'left') ? -1 : 1;   // turn direction of the second flight
        var legLen2 = st.length2 || legLen;       // second leg can be a different length
        var half = Math.max(3, Math.round(Math.max(4, Math.abs(rise) / 0.2) / 2)), mid = y0 + rise / 2, depth = legLen / half, depth2 = legLen2 / half;
        flight(0, 0, 'z', y0, mid, half, depth, 1);                              // flight 1 along +z (length legLen)
        var land = new THREE.Mesh(new THREE.BoxGeometry(width + 0.2, 0.18, width + 0.2), stepMat); land.position.set(0, mid, legLen); grp.add(land);
        flight(h * (width / 2 + depth2), legLen, 'x', mid, y1, half, depth2, h);  // flight 2 turns left/right (length legLen2)
        var ex = h * (width / 2 + legLen2);
        legSpecs.push({ la: { x: 0, z: 0 }, lb: { x: 0, z: legLen }, ya: y0, yb: mid });
        legSpecs.push({ la: { x: 0, z: legLen }, lb: { x: ex, z: legLen }, ya: mid, yb: y1 });
        footL = { x: 0, y: y0, z: -0.8 }; topL = { x: ex + h * 0.8, y: y1, z: legLen };
        hit = new THREE.Mesh(new THREE.BoxGeometry(Math.abs(ex) + width + 1.2, Math.abs(rise) + 1.4, legLen + width + 1.2), new THREE.MeshBasicMaterial({ visible: false }));
        hit.position.set(ex / 2, (y0 + y1) / 2, legLen / 2); grp.add(hit);
        var eUp = makeTextSprite('{{ __('STAIRS ↑') }}', 0.42); eUp.position.set(0, y0 + 1.4, -0.8); grp.add(eUp);
        var eDn = makeTextSprite('{{ __('STAIRS ↓') }}', 0.42); eDn.position.set(ex, y1 + 1.4, legLen); grp.add(eDn);
      } else {
        var n = Math.max(4, Math.round(Math.abs(rise) / 0.2)), depth = legLen / n;
        flight(0, -legLen / 2, 'z', y0, y1, n, depth, 1);
        legSpecs.push({ la: { x: 0, z: -legLen / 2 }, lb: { x: 0, z: legLen / 2 }, ya: y0, yb: y1 });
        footL = { x: 0, y: y0, z: -legLen / 2 - 0.8 }; topL = { x: 0, y: y1, z: legLen / 2 + 0.8 };
        hit = new THREE.Mesh(new THREE.BoxGeometry(width, Math.abs(rise) + 1.2, legLen), new THREE.MeshBasicMaterial({ visible: false }));
        hit.position.set(0, (y0 + y1) / 2, 0); grp.add(hit);
        var sUp = makeTextSprite('{{ __('STAIRS ↑') }}', 0.42); sUp.position.set(0, y0 + 1.4, -legLen / 2 - 0.8); grp.add(sUp);
        var sDn = makeTextSprite('{{ __('STAIRS ↓') }}', 0.42); sDn.position.set(0, y1 + 1.4, legLen / 2 + 0.8); grp.add(sDn);
      }
      grp.updateMatrixWorld(true);
      var fw = grp.localToWorld(new THREE.Vector3(footL.x, footL.y, footL.z));
      var tw = grp.localToWorld(new THREE.Vector3(topL.x, topL.y, topL.z));
      legSpecs.forEach(function (ls) {   // world-space walkable ramp corridors
        var A = grp.localToWorld(new THREE.Vector3(ls.la.x, 0, ls.la.z));
        var B = grp.localToWorld(new THREE.Vector3(ls.lb.x, 0, ls.lb.z));
        var dx = B.x - A.x, dz = B.z - A.z, len = Math.hypot(dx, dz) || 1;
        stairRamps.push({ ax: A.x, az: A.z, ux: dx / len, uz: dz / len, len: len, ya: ls.ya, yb: ls.yb, half: width / 2 + 0.4 });
      });
      hit.userData.action = 'stair';
      hit.userData.bot = { x: fw.x, fy: y0, z: fw.z };
      hit.userData.top = { x: tw.x, fy: y1, z: tw.z };
      pickables.push(hit);
    });

    // #1174 spotlights: dim the surroundings + light a spotlit object as you approach it.
    var spotObjects = [], hemiBase = hemiLight.intensity;
    function buildSpots() {
      scene.updateMatrixWorld(true);
      pickables.forEach(function (o) {
        if (o.userData._spotDone) return;
        var s = o.userData && o.userData.stop; if (!s || !s.spotlight) return;   // 0 off, 1 on-approach, 2 always-on
        o.userData._spotDone = true;
        var wp = new THREE.Vector3(); o.getWorldPosition(wp);
        var mode = (+s.spotlight) || 1;
        var sp = new THREE.SpotLight(0xfff2d0, mode === 2 ? 1.6 : 0, 14, Math.PI / 7, 0.5, 1.2);
        sp.position.set(wp.x, wp.y + 3.2, wp.z + 0.01);
        var tgt = new THREE.Object3D(); tgt.position.copy(wp); scene.add(tgt); sp.target = tgt;
        scene.add(sp);
        // Hung pictures use an UNLIT material (MeshBasic) that a SpotLight cannot affect, so capture
        // its material and brighten it directly when spotlit - that is what actually makes a picture pop.
        var picMat = null;
        o.traverse(function (n) { if (n.isMesh && n.material && n.material.map && (n.material.type === 'MeshBasicMaterial' || n.material.isMeshBasicMaterial)) picMat = n.material; });
        spotObjects.push({ x: wp.x, y: wp.y, z: wp.z, light: sp, mode: mode, mat: picMat });
      });
    }
    buildSpots(); setTimeout(buildSpots, 1500); setTimeout(buildSpots, 4000);   // re-scan as async images finish loading

    // Controls. Desktop = first-person pointer-lock (WASD + mouse). Touch devices
    // can't pointer-lock, so they get OrbitControls (drag to look, pinch to zoom)
    // plus the walk-to buttons to travel.
    var isTouch = ('ontouchstart' in window) || navigator.maxTouchPoints > 0;
    var controls = new THREE.PointerLockControls(camera, renderer.domElement);
    scene.add(controls.object);
    var blocker = document.getElementById('roomBlocker');
    var cross = document.getElementById('roomCrosshair');
    var orbit = null;
    var padDir = { x: 0, z: 0 };   // touch walking pad: held arrow (z +1 forward, x +1 right)

    if (isTouch && THREE.OrbitControls) {
      orbit = new THREE.OrbitControls(camera, renderer.domElement);
      orbit.enableDamping = true; orbit.dampingFactor = 0.12;
      orbit.target.set(0, 1.3, 0);
      orbit.minDistance = 1; orbit.maxDistance = Math.max(BLD_maxX - BLD_minX, BLD_maxZ - BLD_minZ);
      orbit.maxPolarAngle = Math.PI * 0.85;
      camera.position.set(curRoom.x_offset + curRoom.w / 2, 1.6, curRoom.z_offset + curRoom.d - 2);
      orbit.target.set(curRoom.x_offset + curRoom.w / 2, 1.3, curRoom.z_offset + curRoom.d / 2);
      blocker.style.display = 'none';
      cross.style.display = 'none';
      var padEl = document.getElementById('wtPad');
      if (padEl) {
        padEl.style.display = 'block';
        padEl.parentNode.classList.add('wt-pad');
        padEl.addEventListener('contextmenu', function (e) { e.preventDefault(); });
        padEl.querySelectorAll('button').forEach(function (b) {
          var on = function (e) { e.preventDefault(); e.stopPropagation(); try { b.setPointerCapture(e.pointerId); } catch (x) {} b.classList.add('on'); padDir.x = +(b.dataset.x || 0); padDir.z = +(b.dataset.z || 0); };
          var off = function (e) { b.classList.remove('on'); if (padDir.x === +(b.dataset.x || 0) && padDir.z === +(b.dataset.z || 0)) { padDir.x = 0; padDir.z = 0; } };
          b.addEventListener('pointerdown', on);
          b.addEventListener('pointerup', off); b.addEventListener('pointercancel', off); b.addEventListener('lostpointercapture', off);
        });
      }
    } else {
      blocker.addEventListener('click', function () { controls.lock(); });
      controls.addEventListener('lock', function () { blocker.style.display = 'none'; cross.style.display = 'block'; });
      controls.addEventListener('unlock', function () { if (panelOpen) { blocker.style.display = 'none'; cross.style.display = 'none'; return; } blocker.style.display = 'flex'; cross.style.display = 'none'; });   // #aim-focus: a popup unlocks the cursor without showing the re-enter blocker
    }

    var keys = {};
    document.addEventListener('keydown', function (e) {
      // #1186: when the visitor is typing in a text field (e.g. the injected AI Library
      // Assistant chat widget that sits on this page), do NOT consume the keystroke for
      // movement or hotkeys (V/H/Z/F/N) - it was stealing typed letters and popping overlays.
      var _t = e.target;
      if (_t && (_t.tagName === 'INPUT' || _t.tagName === 'TEXTAREA' || _t.tagName === 'SELECT' || _t.isContentEditable)) { return; }
      keys[e.code] = true;
      if (e.code === 'Escape') closeAllPopups();
      if (e.code === 'KeyH') {
        var hb = document.getElementById('roomHelp');
        hb.style.display = (hb.style.display === 'block') ? 'none' : 'block';
      }
      if (e.code === 'KeyV' && panelOpen) viewFullDetails();
      if (e.code === 'KeyZ') toggleZoom();      // #1163 - zoom in/out on what you're facing
      if (e.code === 'KeyF') toggleTorch();     // #1164 - spotlight / torch for dark corners
      if (e.code === 'KeyN') setNight(!nightMode);   // #night - night mode + flashlight
      // Space advances the guided tour - so on PC you can walk around an object
      // (pointer-locked) and step to the next stop without freeing the cursor.
      if (e.code === 'Space' && typeof tourState !== 'undefined' && tourState.playing) { e.preventDefault(); tourGoto(tourState.i + 1); }
    });
    document.addEventListener('keyup', function (e) { keys[e.code] = false; });

    // Format-aware model loader (glb/gltf/obj/stl/ply).
    // The actual file extension is authoritative: the stored model_format column
    // can be wrong (e.g. a .glb file mislabelled 'obj' in object_3d_model.format),
    // which would route a binary GLB to OBJLoader and render nothing - "Unexpected
    // line" garbage in the console and a grey/empty display case. Trust the URL's
    // recognised 3D extension first; fall back to model_format only when the URL
    // has no usable extension.
    function modelExt(s) {
      var u = (s.model_url || '').split('?')[0].toLowerCase();
      var m = u.match(/\.(glb|gltf|obj|fbx|stl|ply|pcd|splat|ksplat)$/);
      if (m) { return m[1]; }
      if (s.model_format) { return String(s.model_format).toLowerCase(); }
      return u.substring(u.lastIndexOf('.') + 1);
    }
    // Effective per-object tilt (degrees). Explicit Builder value wins; else auto:
    // OBJ/STL/PLY are usually Z-up so default to -90 X; glTF stays upright.
    function effTiltX(s) {
      if (s.tilt_x !== null && s.tilt_x !== undefined) return s.tilt_x;
      // Splats already get a 180-deg upright flip in loadSplat - don't add the mesh Z-up -90 on top
      // (that net 90-deg is what tipped them over). Curator fine-tunes via the Builder tilt control.
      if (s.splat_url) return 0;
      var e = modelExt(s);
      return (e === 'obj' || e === 'stl' || e === 'ply') ? -90 : 0;
    }
    function effTiltZ(s) {
      return (s.tilt_z !== null && s.tilt_z !== undefined) ? s.tilt_z : 0;
    }
    function greyMesh(geo) {
      geo.computeVertexNormals();
      return new THREE.Mesh(geo, new THREE.MeshStandardMaterial({ color: 0xb0a89a, roughness: 0.8, metalness: 0.05 }));
    }
    var _gltfLoader = null;
    function gltfLoader() {
      if (_gltfLoader) return _gltfLoader;
      _gltfLoader = new THREE.GLTFLoader();
      if (THREE.DRACOLoader) {   // decode DRACO-compressed meshes (no-op for uncompressed)
        var dl = new THREE.DRACOLoader();
        dl.setDecoderPath('/vendor/three/0.169.0/draco/');   // MUST match the loaded three.js (r169); the r137 decoder throws "DRACOLoader: Unexpected geometry type" and the model renders as a grey block
        _gltfLoader.setDRACOLoader(dl);
      }
      if (THREE.KTX2Loader) {   // transcode KTX2/Basis textures (no-op when none present)
        try {
          var kt = new THREE.KTX2Loader();
          kt.setTranscoderPath('/vendor/three/0.169.0/basis/');   // match the loaded three.js (r169), as with the Draco decoder above
          if (typeof renderer !== 'undefined' && renderer) { kt.detectSupport(renderer); }
          _gltfLoader.setKTX2Loader(kt);
        } catch (e) {}
      }
      return _gltfLoader;
    }
    // Studio environment so PBR metals (e.g. gold models) reflect light and show their real colour instead of
    // rendering near-black (a metallic surface with no environment reflects the dark background). Built once,
    // applied PER MODEL only, so the room's tuned (non-washed) lighting is unaffected.
    var _exEnv = null;
    function exhibitionEnv() {
      if (_exEnv) return _exEnv;
      var pg = new THREE.PMREMGenerator(renderer);
      var es = new THREE.Scene();
      es.add(new THREE.Mesh(new THREE.BoxGeometry(24, 14, 24), new THREE.MeshBasicMaterial({ color: 0x9aa0aa, side: THREE.BackSide })));
      var ceil = new THREE.Mesh(new THREE.PlaneGeometry(18, 18), new THREE.MeshBasicMaterial({ color: 0xffffff }));
      ceil.rotation.x = Math.PI / 2; ceil.position.y = 6.9; es.add(ceil);
      _exEnv = pg.fromScene(es, 0.04).texture; pg.dispose(); return _exEnv;
    }
    function applyEnv(obj) {
      var env = exhibitionEnv();
      obj.traverse(function (n) {
        if (!n.isMesh || !n.material) return;
        var mats = Array.isArray(n.material) ? n.material : [n.material];
        mats.forEach(function (m) { if ('envMap' in m) { m.envMap = env; if ('envMapIntensity' in m) m.envMapIntensity = 1.1; m.needsUpdate = true; } });
      });
    }
    // #1183 point clouds: cap delivered points so large scans stay interactive (esp. mobile).
    // Stride-subsample position (+ colour) when over the cap; log what was dropped (no silent truncation).
    var POINT_CAP = 1500000;
    function decimatePoints(geo, cap) {
      var pos = geo.attributes && geo.attributes.position;
      if (!pos || pos.count <= cap) return geo;
      var stride = Math.ceil(pos.count / cap), keep = Math.floor(pos.count / stride);
      function sub(attr) {
        if (!attr) return null;
        var item = attr.itemSize, src = attr.array, out = new src.constructor(keep * item);
        for (var i = 0, j = 0; j < keep; i += stride, j++) { for (var k = 0; k < item; k++) out[j * item + k] = src[i * item + k]; }
        return new THREE.BufferAttribute(out, item, attr.normalized);
      }
      var g2 = new THREE.BufferGeometry();
      g2.setAttribute('position', sub(pos));
      if (geo.attributes.color) g2.setAttribute('color', sub(geo.attributes.color));
      console.info('[exhibition] point cloud decimated', pos.count, '->', keep, '(cap ' + cap + ')');
      return g2;
    }
    function pointsFromGeometry(geo) {
      var g = decimatePoints(geo, POINT_CAP);
      var hasColor = !!(g.attributes && g.attributes.color);
      return new THREE.Points(g, new THREE.PointsMaterial({ size: 0.02, sizeAttenuation: true, vertexColors: hasColor, color: hasColor ? 0xffffff : 0xb9b2a6 }));
    }
    function loadModel(url, ext, onLoad, onError) {
      var twoSided = (ext === 'obj' || ext === 'stl' || ext === 'ply');   // these often have no/inverted normals
      var cb = function (o) {
        // Scanned/posed OBJ etc. frequently ship without vertex normals -> lighting can't shade them and they
        // render black (look "missing"). Compute normals when absent; render mesh-format models double-sided
        // so inverted/single-sided faces still show.
        o.traverse(function (n) {
          if (!n.isMesh) return;
          if (n.geometry && n.geometry.attributes && !n.geometry.attributes.normal) { try { n.geometry.computeVertexNormals(); } catch (e) {} }
          // OBJ ships no MTL here, so OBJLoader leaves a default Phong material that renders poorly/invisibly.
          // Give OBJ meshes a clean, visible stone-grey PBR material (textured glTF keeps its own materials).
          if (ext === 'obj') {
            var keepMap = (n.material && n.material.map) ? n.material.map : null;
            n.material = new THREE.MeshStandardMaterial({ color: keepMap ? 0xffffff : 0xb0a89a, map: keepMap, roughness: 0.85, metalness: 0.05, side: THREE.DoubleSide });
          } else if (twoSided && n.material) { var ms = Array.isArray(n.material) ? n.material : [n.material]; ms.forEach(function (m) { if (m) { m.side = THREE.DoubleSide; m.needsUpdate = true; } }); }
        });
        try { applyEnv(o); } catch (e) {}
        onLoad(o);
      };
      try {
        if (ext === 'glb' || ext === 'gltf') { gltfLoader().load(url, function (g) { cb(g.scene); }, undefined, onError); }
        else if (ext === 'obj') { new THREE.OBJLoader().load(url, function (o) { cb(o); }, undefined, onError); }
        else if (ext === 'stl') { new THREE.STLLoader().load(url, function (geo) { cb(greyMesh(geo)); }, undefined, onError); }
        // #1183 point cloud: .pcd always renders as points; .ply renders as points when it
        // has no faces (geo.index empty), else as a mesh (the #1156 photogrammetry path).
        else if (ext === 'pcd') { new THREE.PCDLoader().load(url, function (pts) { pts.geometry = decimatePoints(pts.geometry, POINT_CAP); if (pts.material) { pts.material.size = pts.material.size || 0.02; pts.material.sizeAttenuation = true; } onLoad(pts); }, undefined, onError); }
        else if (ext === 'ply') { new THREE.PLYLoader().load(url, function (geo) { if (geo.index && geo.index.count > 0) { cb(greyMesh(geo)); } else { onLoad(pointsFromGeometry(geo)); } }, undefined, onError); }
        else if (onError) { onError(); }
      } catch (e) { if (onError) onError(); }
    }

    // #1193 Gaussian splats composited into the room. One shared GaussianSplats3D DropInViewer
    // (a THREE.Object3D) holds every splat scene; each is positioned at its placement. Scenes
    // are added one at a time (the sorter/worker setup doesn't like concurrent adds).
    // #1278: _splatScenes mirrors the DropInViewer's scene list in add-order (index i here ==
    // scene index i in the viewer), each tagged with its room so a room-leave can detach exactly
    // its splats and free their GPU memory. Adds AND removes share the one queue because the
    // GaussianSplats3D sorter/worker dislikes concurrent scene operations.
    var _dropIn = null, _splatQueue = [], _splatBusy = false, _splatScenes = [];
    function dropInViewer() {
      if (_dropIn) return _dropIn;
      _dropIn = new GaussianSplats3D.DropInViewer({ gpuAcceleratedSort: false, sharedMemoryForWorkers: false });
      scene.add(_dropIn);
      return _dropIn;
    }
    function splatFormat(fmt) {
      fmt = String(fmt || '').toLowerCase();
      if (fmt === 'ply') return GaussianSplats3D.SceneFormat.Ply;
      if (fmt === 'ksplat') return GaussianSplats3D.SceneFormat.KSplat;
      return GaussianSplats3D.SceneFormat.Splat;
    }
    function pumpSplatQueue() {
      if (_splatBusy) return;
      var job = _splatQueue.shift();
      if (!job) return;
      _splatBusy = true;
      if (job.type === 'remove') {
        // #1278 detach a left room's splat scenes. Recompute indices NOW (the queue may have
        // added/removed scenes since this job was enqueued), then drop them in one call and keep
        // _splatScenes in sync (splice high-to-low so earlier indices stay valid).
        var idx = [];
        for (var i = 0; i < _splatScenes.length; i++) { if (_splatScenes[i].roomId === job.roomId) { idx.push(i); } }
        if (!idx.length) { _splatBusy = false; pumpSplatQueue(); return; }
        dropInViewer().removeSplatScenes(idx, false)
          .then(function () {
            idx.sort(function (a, b) { return b - a; }).forEach(function (i) { _splatScenes.splice(i, 1); });
            _splatBusy = false; pumpSplatQueue();
          })
          .catch(function () { _splatBusy = false; pumpSplatQueue(); });
        return;
      }
      dropInViewer().addSplatScene(job.url, job.opts)
        .then(function () { _splatScenes.push({ roomId: job.roomId }); _splatBusy = false; job.done(); pumpSplatQueue(); })
        .catch(function () { _splatBusy = false; job.fail(); pumpSplatQueue(); });
    }
    // #1278 enqueue removal of every splat scene belonging to a room being disposed.
    function disposeRoomSplats(roomId) {
      if (roomId == null) { return; }
      var has = false;
      for (var i = 0; i < _splatScenes.length; i++) { if (_splatScenes[i].roomId === roomId) { has = true; break; } }
      if (!has) { return; }
      _splatQueue.push({ type: 'remove', roomId: roomId });
      pumpSplatQueue();
    }
    function loadSplat(s, wp, room) {
      // on_floor: stand the splat straight on the floor (no pedestal), like the model path; else pedestal.
      var ph = (s._surfaceY != null && !+s.display_case) ? s._surfaceY : (s.on_floor ? 0 : addPedestal(wp.x, wp.z, 0.6, room));
      // Fit the splat to a real-world size from its sidecar bounding-sphere radius, so the native
      // (often huge) capture scale doesn't matter. Target = Builder "Size (units)" metres, else
      // ~0.8 m; curators tune Size/scale/tilt per object. Diameter (2*radius) maps to target.
      var radius = +s.splat_radius || 0;
      var center = (s.splat_center && s.splat_center.length === 3) ? s.splat_center : [0, 0, 0];
      var target = (s.size_units_used && s.size_units_used > 0) ? s.size_units_used : 0.8;
      var sc = (radius > 0 ? (target / (2 * radius)) : 0.01) * (s.scale || 1);
      var yaw = (s.rotation_deg || 0) * Math.PI / 180;
      // Captured splats (TRELLIS / .splat) are typically Y-down; flip 180 deg about X to stand
      // them upright, then apply the Builder's tilt + yaw. Curator corrects via the tilt controls.
      var euler = new THREE.Euler(Math.PI + effTiltX(s) * Math.PI / 180, yaw, effTiltZ(s) * Math.PI / 180, 'YXZ');
      var q = new THREE.Quaternion().setFromEuler(euler);
      // Centre the bounding sphere over the pedestal: scene origin = displayPoint - R*(centre*scale).
      var disp = new THREE.Vector3(wp.x, ph + target * 0.5, wp.z);
      var off = new THREE.Vector3(center[0], center[1], center[2]).multiplyScalar(sc).applyQuaternion(q);
      var pos = disp.clone().sub(off);
      // A DropInViewer splat is not raycastable, so it can't be clicked/described/spotlit on its
      // own. Add an invisible box at the splat's display position+size as the click target, carrying
      // the placement (userData.stop) exactly like a model - so click-for-info, narrate (T) and
      // spotlight all work for splats too.
      var splatProxy = new THREE.Mesh(
        new THREE.BoxGeometry(target, target, target),
        new THREE.MeshBasicMaterial({ transparent: true, opacity: 0, depthWrite: false })
      );
      splatProxy.position.copy(disp);
      splatProxy.userData.stop = s;
      if (room) { addToRoom(room, splatProxy); } else { scene.add(splatProxy); }
      pickables.push(splatProxy);
      _splatQueue.push({
        type: 'add',
        roomId: room ? room.id : null,   // #1278 so a room-leave can detach exactly this scene
        url: s.splat_url,
        opts: {
          format: splatFormat(s.model_format),
          position: [pos.x, pos.y, pos.z],
          scale: [sc, sc, sc],
          rotation: [q.x, q.y, q.z, q.w],
          splatAlphaRemovalThreshold: 5,
          showLoadingUI: false,
          progressiveLoad: false
        },
        done: function () { doneOne(); },
        fail: function () { addPlaceholder(wp, s, ph); doneOne(); }
      });
      pumpSplatQueue();
    }

    // Objects (pickables already declared before the room loop)
    var pedestalMat = new THREE.MeshStandardMaterial({ color: 0x3a3f47, roughness: 0.8 });
    pedestalMat.userData.shared = true;   // #1279 one pedestal material reused for every object in every room - never dispose on room-leave
    // #1217: corridors are counted up-front; each object adds itself to the in-flight
    // count when it is actually built (buildStop -> pending++), so build-on-approach in a
    // lazy building keeps the loading indicator correct. For a non-lazy building every
    // object is built immediately, so the peak count equals the old STOPS+CORRIDOR total.
    var pending = CORRIDOR.length;
    function doneOne() { pending--; if (pending <= 0) { loading.style.display = 'none'; roomReady(); } }

    function worldPos(s) {
      var rm = s._room || curRoom;
      return { x: rm.x_offset + s.pos_x * rm.w, z: rm.z_offset + s.pos_y * rm.d };
    }
    // Corridor object world position (fraction of the building bounding box).
    var CB = BUILDING ? { x0: BUILDING.min_x, z0: BUILDING.min_z, w: BUILDING.max_x - BUILDING.min_x, d: BUILDING.max_z - BUILDING.min_z } : { x0: 0, z0: 0, w: 0, d: 0 };
    function corridorPos(s) { return { x: CB.x0 + (s.pos_x || 0.5) * CB.w, z: CB.z0 + (s.pos_y || 0.5) * CB.d }; }
    // A free-standing framed picture on a slim post (corridor images/PDFs).
    function freeStandImage(x, z, s, tex, aspect) {
      var dsc = s.scale || 1, hgt = 1.4 * dsc, wdt = hgt * (aspect || 1);
      if (wdt > 2.4 * dsc) { wdt = 2.4 * dsc; hgt = wdt / (aspect || 1); }
      var base = 1.0, cy = base + hgt / 2, grp = new THREE.Group();
      var pole = new THREE.Mesh(new THREE.CylinderGeometry(0.04, 0.04, base, 8), pedestalMat); pole.position.y = base / 2; grp.add(pole);
      var frame = new THREE.Mesh(new THREE.BoxGeometry(wdt + 0.1, hgt + 0.1, 0.06), new THREE.MeshStandardMaterial({ color: 0x222222 })); frame.position.y = cy; grp.add(frame);
      var pic = new THREE.Mesh(new THREE.PlaneGeometry(wdt, hgt), new THREE.MeshBasicMaterial({ map: tex, side: THREE.DoubleSide })); pic.position.set(0, cy, 0.04); grp.add(pic);
      grp.position.set(x, 0, z); grp.rotation.y = (s.rotation_deg || 0) * Math.PI / 180;
      grp.traverse(function (n) { n.userData.stop = s; }); grp.userData.stop = s;
      scene.add(grp); pickables.push(grp);
    }

    // #1793 "On top": an object stands on the highest furniture or placed 3D object under its
    // spot (a desk, table, case, uploaded model or a museum object such as a table) instead of
    // on a pedestal. Those load in the background, so the object waits for them (at most 15 s).
    // ponytail: an On top object is not a surface for a third one stacked on it (no chains).
    function surfaceLoaded(rm, shellOnly) {
      if (!shellOnly) { rm._surfPending = Math.max(0, (rm._surfPending || 0) - 1); }
      if (rm._surfPending > 0 || !roomGroup(rm).shellBuilt) { return; }
      var waiting = rm._surfWait || []; rm._surfWait = [];
      waiting.forEach(function (cb) { cb(); });
    }
    function whenSurfacesReady(rm, cb) {
      var once = false, run = function () { if (!once) { once = true; cb(); } };
      // Checked after the current loop, so the room's other objects have started loading first.
      setTimeout(function () {
        if (!rm || (roomGroup(rm).shellBuilt && !(rm._surfPending > 0))) { run(); return; }
        (rm._surfWait = rm._surfWait || []).push(run);
        setTimeout(run, 15000);
      }, 0);
    }
    var _surfRay = new THREE.Raycaster();
    // Height of the top of `list` (default: the room's furniture) under room-local (x, z), in
    // room-local metres. When nothing is under the spot: the top of the list's bounding box if
    // `boxTop` is set (an item slid past the edge of the item it stands on), else 0.
    function surfaceTopAt(rm, x, z, list, boxTop) {
      list = list || (rm && rm._surfaces) || [];
      if (!list.length) { return 0; }
      var rg = roomGroup(rm); rg.g.updateWorldMatrix(true, true);
      _surfRay.set(rg.g.localToWorld(new THREE.Vector3(x - rg.cx, 30, z - rg.cz)), new THREE.Vector3(0, -1, 0));
      var hit = _surfRay.intersectObjects(list, true)[0];
      if (hit) { return Math.max(0, rg.g.worldToLocal(hit.point.clone()).y); }
      if (!boxTop) { return 0; }
      var box = new THREE.Box3(); list.forEach(function (o) { box.expandByObject(o); });
      // A room is only lifted and turned about the vertical, so local height = world height - room height.
      return box.isEmpty() ? 0 : Math.max(0, box.max.y - rg.g.getWorldPosition(new THREE.Vector3()).y);
    }
    // #1793 Add on top of: wait (at most 15 s) until the item underneath is in the scene.
    function whenStopShown(base, cb) {
      var t0 = Date.now();
      (function poll() {
        var objs = pickables.filter(function (o) { return o.userData && o.userData.stop === base; });
        if (objs.length || Date.now() - t0 > 15000) { cb(objs); return; }
        setTimeout(poll, 200);
      })();
    }
    function addPedestal(x, z, h, rm) {
      var p = new THREE.Mesh(new THREE.BoxGeometry(0.7, h, 0.7), pedestalMat);
      p.position.set(x, h / 2, z); addToRoom(rm, p); return h;
    }
    // A glass display case (wooden plinth + glass vitrine + metal cap). Returns the plinth-top Y
    // where the item sits (inside the glass). Used when an item is flagged display_case.
    function addDisplayCase(x, z, rm) {
      var g = new THREE.Group(); g.position.set(x, 0, z);
      var woodM = new THREE.MeshStandardMaterial({ color: 0x5a4634, roughness: 0.7 });
      var metalM = new THREE.MeshStandardMaterial({ color: 0x9a9b9d, metalness: 0.7, roughness: 0.35 });
      var base = new THREE.Mesh(new THREE.BoxGeometry(0.9, 0.9, 0.9), woodM); base.position.y = 0.45; g.add(base);
      var glass = new THREE.Mesh(new THREE.BoxGeometry(0.82, 1.0, 0.82), glassMat); glass.position.y = 1.4; g.add(glass);
      var cap = new THREE.Mesh(new THREE.BoxGeometry(0.88, 0.05, 0.88), metalM); cap.position.y = 1.92; g.add(cap);
      addToRoom(rm, g); return 0.9;
    }
    // A small standing image on the display-case plinth (for picture items shown in a case).
    function addCaseImage(rm, x, z, ph, s, tex, aspect) {
      var h = 0.55, w = h * (aspect || 1); if (w > 0.62) { w = 0.62; h = w / (aspect || 1); }
      var grp = new THREE.Group();
      var pic = new THREE.Mesh(new THREE.PlaneGeometry(w, h), new THREE.MeshBasicMaterial({ map: tex, side: THREE.DoubleSide }));
      pic.position.y = ph + h / 2 + 0.04; grp.add(pic);
      grp.position.set(x, 0, z); grp.rotation.y = (s.rotation_deg || 0) * Math.PI / 180;
      grp.traverse(function (n) { n.userData.stop = s; }); grp.userData.stop = s;
      addToRoom(rm, grp); pickables.push(grp);
    }
    // A picture lying flat: on the floor, else on a table, under low glass when it is in a case.
    // The table and glass grow with the picture, so the display scale works here too. tilt_x
    // (0-60 degrees) props up the far edge, like a lectern, so it reads well from eye height.
    function layFlatImage(rm, x, z, s, tex, aspect) {
      var onFloor = !!s.on_floor && !s.display_case;
      var size = (onFloor ? 1.5 : 0.8) * (s.scale || 1), a = aspect || 1;
      var w = a >= 1 ? size : size * a, d = a >= 1 ? size / a : size;
      var t = Math.max(0, Math.min(60, +s.tilt_x || 0)) * Math.PI / 180;
      var onTop = s._surfaceY != null && !s.display_case;   // #1793 on the furniture under it
      var rise = d * Math.sin(t), run = d * Math.cos(t), top = onTop ? s._surfaceY : (onFloor ? 0 : 0.78);
      var grp = new THREE.Group();
      if (!onFloor && !onTop) {
        var table = new THREE.Mesh(new THREE.BoxGeometry(w + 0.16, top, run + 0.16), new THREE.MeshStandardMaterial({ color: 0x5a4634, roughness: 0.7 }));
        table.position.y = top / 2; grp.add(table);
      }
      var sheet = new THREE.Group();
      var mount = new THREE.Mesh(new THREE.BoxGeometry(w + 0.04, d + 0.04, 0.012), new THREE.MeshStandardMaterial({ color: 0xe9e4d8, roughness: 0.9 }));
      var pic = new THREE.Mesh(new THREE.PlaneGeometry(w, d), new THREE.MeshBasicMaterial({ map: tex, side: THREE.DoubleSide }));
      pic.position.z = 0.009;
      sheet.add(mount); sheet.add(pic);
      sheet.rotation.x = t - Math.PI / 2;   // the picture's top edge points away from the viewer
      sheet.position.y = top + 0.012 + rise / 2; grp.add(sheet);
      if (s.display_case) {
        var gh = rise + 0.22;
        var glass = new THREE.Mesh(new THREE.BoxGeometry(w + 0.12, gh, run + 0.12), glassMat);
        glass.position.y = top + gh / 2; grp.add(glass);
      }
      grp.position.set(x, 0, z); grp.rotation.y = (s.rotation_deg || 0) * Math.PI / 180;
      grp.traverse(function (n) { n.userData.stop = s; }); grp.userData.stop = s;
      addToRoom(rm, grp); pickables.push(grp);
    }
    function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }

    // Hang a framed picture flat on the nearest wall (pictures on walls, not pedestals).
    // Choose where a picture hangs: a specific wall (perimeter key or interior id)
    // when assigned, otherwise the nearest wall (perimeter + interior dividers).
    // A wall segment candidate (used for interior dividers AND polygon edges):
    // projects the object onto the segment and faces the picture into the room.
    function segCand(key, ax, az, bx, bz, px, pz, hw, inset, forceSide) {
      var ex = bx - ax, ez = bz - az, L2 = ex * ex + ez * ez;
      if (L2 < 0.01) return null;
      var t = Math.max(0, Math.min(1, ((px - ax) * ex + (pz - az) * ez) / L2));
      var projx = ax + t * ex, projz = az + t * ez;
      return { key: key, dist: Math.hypot(px - projx, pz - projz), get: function () {
        var ang = Math.atan2(ez, ex), nx = -Math.sin(ang), nz = Math.cos(ang);
        var side = (forceSide != null) ? forceSide : (((px - projx) * nx + (pz - projz) * nz) >= 0 ? 1 : -1);
        var len = Math.sqrt(L2), tt = Math.max(hw / len, Math.min(1 - hw / len, t));
        var cx = ax + tt * ex, cz = az + tt * ez;
        return { x: cx + nx * inset * side, z: cz + nz * inset * side, ry: Math.atan2(nx * side, nz * side) };
      } };
    }
    function wallSpot(wallKey, px, pz, hw, inset, rm) {
      var x0 = rm.x_offset, x1 = rm.x_offset + rm.w, zN = rm.z_offset, zS = rm.z_offset + rm.d;
      var cands = [];
      var shaped = rm.shape && rm.shape.length >= 3;
      if (shaped) {   // the real walls are the polygon edges, not the bounding box
        rm.shape.forEach(function (pa, i) {
          var pb = rm.shape[(i + 1) % rm.shape.length];
          var c = segCand('edge:' + i, rm.x_offset + pa.x * rm.w, rm.z_offset + pa.z * rm.d, rm.x_offset + pb.x * rm.w, rm.z_offset + pb.z * rm.d, px, pz, hw, inset);
          if (c) cands.push(c);
        });
      } else {
        cands.push({ key: 'north', dist: pz - zN, get: function () { return { x: clamp(px, x0 + hw, x1 - hw), z: zN + inset, ry: 0 }; } });
        cands.push({ key: 'south', dist: zS - pz, get: function () { return { x: clamp(px, x0 + hw, x1 - hw), z: zS - inset, ry: Math.PI }; } });
        cands.push({ key: 'west', dist: px - x0, get: function () { return { x: x0 + inset, z: clamp(pz, zN + hw, zS - hw), ry: Math.PI / 2 }; } });
        cands.push({ key: 'east', dist: x1 - px, get: function () { return { x: x1 - inset, z: clamp(pz, zN + hw, zS - hw), ry: -Math.PI / 2 }; } });
      }
      // Interior dividers have two faces: a "|b" key forces the back face.
      var keyBack = (typeof wallKey === 'string' && wallKey.slice(-2) === '|b');
      var wallBase = keyBack ? wallKey.slice(0, -2) : wallKey;
      (rm.walls || []).forEach(function (w) {
        var force = null, ck = w.id;
        if (wallBase === w.id) { ck = wallKey; force = keyBack ? -1 : null; }   // back = forced face; front (bare) keeps legacy auto side
        var c = segCand(ck, rm.x_offset + w.x1 * rm.w, rm.z_offset + w.z1 * rm.d, rm.x_offset + w.x2 * rm.w, rm.z_offset + w.z2 * rm.d, px, pz, hw, inset, force);
        if (c) cands.push(c);
      });
      var chosen = null;
      if (wallKey) { for (var i = 0; i < cands.length; i++) { if (cands[i].key === wallKey) { chosen = cands[i]; break; } } }
      if (!chosen) { chosen = cands[0]; for (var j = 1; j < cands.length; j++) { if (cands[j].dist < chosen.dist) chosen = cands[j]; } }
      return chosen.get();
    }

    // Exact spot from a chosen wall + along-wall u (0-1) - used by the wall editor.
    function wallSpotUV(wallKey, u, hw, inset, rm) {
      var x0 = rm.x_offset, x1 = rm.x_offset + rm.w, zN = rm.z_offset, zS = rm.z_offset + rm.d;
      if (wallKey === 'north') return { x: clamp(x0 + u * rm.w, x0 + hw, x1 - hw), z: zN + inset, ry: 0 };
      if (wallKey === 'south') return { x: clamp(x0 + u * rm.w, x0 + hw, x1 - hw), z: zS - inset, ry: Math.PI };
      if (wallKey === 'west') return { x: x0 + inset, z: clamp(zN + u * rm.d, zN + hw, zS - hw), ry: Math.PI / 2 };
      if (wallKey === 'east') return { x: x1 - inset, z: clamp(zN + u * rm.d, zN + hw, zS - hw), ry: -Math.PI / 2 };
      // Polygon edge: along-wall u, facing the room centroid (into the room).
      if (typeof wallKey === 'string' && wallKey.indexOf('edge:') === 0 && rm.shape) {
        var sh = rm.shape, nn = sh.length, i = parseInt(wallKey.slice(5), 10), pa = sh[i], pb = sh[(i + 1) % nn];
        if (!pa || !pb) return null;
        var ax = rm.x_offset + pa.x * rm.w, az = rm.z_offset + pa.z * rm.d, bx = rm.x_offset + pb.x * rm.w, bz = rm.z_offset + pb.z * rm.d;
        var ex = bx - ax, ez = bz - az, len = Math.hypot(ex, ez) || 1, tt = clamp(u, hw / len, 1 - hw / len);
        var nx = -ez / len, nz = ex / len;   // left normal of this edge
        // Winding-consistent inward side: the centroid test flips on concave edges (walls "behind the
        // wall"), so vote across ALL edges (length-weighted) - convex edges outweigh concave ones - and
        // use that single inward side for every edge.
        var ccx = 0, ccz = 0; sh.forEach(function (p) { ccx += rm.x_offset + p.x * rm.w; ccz += rm.z_offset + p.z * rm.d; }); ccx /= nn; ccz /= nn;
        var acc = 0;
        for (var k = 0; k < nn; k++) {
          var qa = sh[k], qb = sh[(k + 1) % nn];
          var qax = rm.x_offset + qa.x * rm.w, qaz = rm.z_offset + qa.z * rm.d, qbx = rm.x_offset + qb.x * rm.w, qbz = rm.z_offset + qb.z * rm.d;
          var qex = qbx - qax, qez = qbz - qaz, ql = Math.hypot(qex, qez) || 1;
          acc += ((ccx - (qax + qbx) / 2) * (-qez / ql) + (ccz - (qaz + qbz) / 2) * (qex / ql)) * ql;
        }
        var side = acc >= 0 ? 1 : -1;
        var mx = ax + tt * ex, mz = az + tt * ez;
        return { x: mx + nx * inset * side, z: mz + nz * inset * side, ry: Math.atan2(nx * side, nz * side) };
      }
      // Interior divider: a "|b" suffix selects the back face (the other side of the wall).
      var sideSign = 1, baseKey = wallKey;
      if (typeof wallKey === 'string' && wallKey.slice(-2) === '|b') { sideSign = -1; baseKey = wallKey.slice(0, -2); }
      var w = (rm.walls || []).filter(function (ww) { return ww.id === baseKey; })[0];
      if (w) {
        var ax = rm.x_offset + w.x1 * rm.w, az = rm.z_offset + w.z1 * rm.d, bx = rm.x_offset + w.x2 * rm.w, bz = rm.z_offset + w.z2 * rm.d;
        var ex = bx - ax, ez = bz - az, len = Math.hypot(ex, ez) || 1;
        var tt = clamp(u, hw / len, 1 - hw / len);
        var ang = Math.atan2(ez, ex), nx = -Math.sin(ang), nz = Math.cos(ang);
        return { x: ax + tt * ex + nx * inset * sideSign, z: az + tt * ez + nz * inset * sideSign, ry: Math.atan2(nx * sideSign, nz * sideSign) };
      }
      return null;
    }

    // heratio#1139 - the printed label card beside each piece.
    //
    // Canvas texture rather than an HTML overlay: it has to sit in world space so
    // it turns with the wall and occludes correctly. Drawn at 4x the world size in
    // pixels so it stays readable close up without a second texture.
    //
    // Cached by content: a gallery hangs the same object in several rooms, and the
    // card is identical each time.
    var _labelCache = {};
    function labelCard(title, caption) {
      var key = title + ' ' + (caption || '');
      if (_labelCache[key]) return _labelCache[key];

      var W = 0.30, H = 0.13;                       // metres - a real museum card
      var PX = 4 * 512;
      var cv = document.createElement('canvas');
      cv.width = PX; cv.height = Math.round(PX * (H / W));
      var g = cv.getContext('2d');

      g.fillStyle = '#f4f1ea'; g.fillRect(0, 0, cv.width, cv.height);       // warm card stock
      g.strokeStyle = '#c9c2b4'; g.lineWidth = 8;
      g.strokeRect(4, 4, cv.width - 8, cv.height - 8);

      // Title, wrapped to at most two lines, ellipsised rather than shrunk so the
      // type size stays consistent from card to card across the room.
      g.fillStyle = '#1a1a1a';
      g.font = 'bold 116px Georgia, serif';
      g.textBaseline = 'top';
      var MAXW = cv.width - 120;
      var words = String(title || '').split(/\s+/).filter(Boolean);
      var lines = [], cur = '', dropped = false;
      for (var i = 0; i < words.length; i++) {
        var trial = cur ? cur + ' ' + words[i] : words[i];
        if (g.measureText(trial).width > MAXW && cur) {
          if (lines.length === 1) { dropped = true; break; }   // second line is full
          lines.push(cur); cur = words[i];
        } else {
          cur = trial;
        }
      }
      if (cur) lines.push(cur);
      // A title that did not fit in two lines is ellipsised. This has to be done
      // here rather than by re-measuring the pushed lines: every line in `lines`
      // fits by construction, so a width test on them can never be true.
      if (dropped && lines.length) {
        var last = lines[lines.length - 1];
        while (last.length > 1 && g.measureText(last + '...').width > MAXW) last = last.slice(0, -1);
        lines[lines.length - 1] = last + '...';
      }
      // Word wrapping cannot break inside a word, so a single token longer than the
      // card (an accession number, a German compound, a URL) would still be painted
      // straight over the edge. Clamp every line by character as a backstop.
      lines = lines.map(function (ln) {
        if (g.measureText(ln).width <= MAXW) return ln;
        while (ln.length > 1 && g.measureText(ln + '...').width > MAXW) ln = ln.slice(0, -1);

        return ln + '...';
      });
      lines.forEach(function (ln, i) { g.fillText(ln, 60, 50 + i * 132); });

      if (caption) {
        g.fillStyle = '#5a5348';
        g.font = 'italic 90px Georgia, serif';
        var cap = String(caption);
        while (cap.length > 4 && g.measureText(cap).width > cv.width - 120) cap = cap.slice(0, -1);
        g.fillText(cap, 60, 50 + lines.length * 132 + 16);
      }

      var tex = new THREE.CanvasTexture(cv);
      tex.anisotropy = 8;
      tex.colorSpace = THREE.SRGBColorSpace;
      var mesh = new THREE.Mesh(
        new THREE.PlaneGeometry(W, H),
        new THREE.MeshBasicMaterial({ map: tex, side: THREE.DoubleSide, transparent: true })
      );
      _labelCache[key] = { mesh: mesh, w: W, h: H };

      return _labelCache[key];
    }

    function hangOnWall(wp, s, tex, aspect) {
      var dsc = s.scale || 1;                       // display size from Builder Bigger/Smaller
      var hgt = 1.5 * dsc, wdt = hgt * (aspect || 1);
      var capW = 2.6 * dsc;
      if (wdt > capW) { wdt = capW; hgt = wdt / (aspect || 1); }
      var hw = wdt / 2;
      var inset = 0.08, cy, spot, rmh = s._room || curRoom;
      var wallH = rmh.h || WALL_H;                   // hang within this room's wall height
      var hasUV = (s.wall_u !== null && s.wall_u !== undefined && s.wall_or_zone);
      if (hasUV) {
        spot = wallSpotUV(s.wall_or_zone, s.wall_u, hw, inset, rmh);
        cy = clamp((s.wall_v != null ? s.wall_v : 0.5) * wallH, hgt / 2 + 0.1, wallH - hgt / 2 - 0.1);
      }
      if (!spot) {
        spot = wallSpot(s.wall_or_zone, wp.x, wp.z, hw, inset, rmh);
        cy = clamp(1.6, hgt / 2 + 0.1, wallH - hgt / 2 - 0.1);
      }
      var frame = new THREE.Mesh(new THREE.BoxGeometry(wdt + 0.12, hgt + 0.12, 0.06), new THREE.MeshStandardMaterial({ color: 0x222222 }));
      var pic = new THREE.Mesh(new THREE.PlaneGeometry(wdt, hgt), new THREE.MeshBasicMaterial({ map: tex, side: THREE.DoubleSide }));
      pic.position.z = 0.045;
      var grp = new THREE.Group();
      grp.add(frame); grp.add(pic);
      // heratio#1139 - printed label card. Cloned because the cache holds one mesh
      // and an Object3D can have only one parent; the clone shares geometry and
      // material, so a room full of labels costs one texture each, not one per hang.
      if (s.label_visible === undefined || s.label_visible) {
        var card = labelCard(s.title, s.caption);
        var lm = card.mesh.clone();
        var gap = 0.06;
        var below = cy - hgt / 2 - gap - card.h / 2;
        if (below > 0.25) {
          // Standard placement: centred under the piece.
          lm.position.set(0, -(hgt / 2 + gap + card.h / 2), 0.05);
        } else {
          // Piece hangs too low for a card beneath it - the label would clip the
          // floor - so put it beside, on the right, at the piece's own height.
          lm.position.set(wdt / 2 + gap + card.w / 2, 0, 0.05);
        }
        grp.add(lm);
      }
      // Cascade stacked layers: objects sharing a wall spot fan out (depth + along-wall + down)
      // so each is visible and the front one is clickable (#1140), for UV and auto placements alike.
      var st = s._stack || 0;
      var n = { x: Math.sin(spot.ry), z: Math.cos(spot.ry) };        // wall normal (into room)
      var tg = { x: Math.cos(spot.ry), z: -Math.sin(spot.ry) };      // along the wall
      grp.position.set(
        spot.x + n.x * st * 0.07 + tg.x * st * 0.14,
        cy - st * 0.12,
        spot.z + n.z * st * 0.07 + tg.z * st * 0.14
      );
      grp.rotation.y = spot.ry;
      grp.traverse(function (n) { n.userData.stop = s; });
      grp.userData.stop = s;
      addToRoom(s._room, grp); pickables.push(grp);
    }

    // Render a PDF's first page to a texture (PDF.js) for the gallery wall.
    function renderPdfTexture(url, onTex, onErr) {
      if (!window.pdfjsLib) { if (onErr) onErr(); return; }
      pdfjsLib.getDocument(url).promise.then(function (pdf) { return pdf.getPage(1); }).then(function (page) {
        var vp = page.getViewport({ scale: 1.5 });
        var canvas = document.createElement('canvas');
        canvas.width = vp.width; canvas.height = vp.height;
        return page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise.then(function () {
          onTex(new THREE.CanvasTexture(canvas), vp.width / vp.height);
        });
      }).catch(function () { if (onErr) onErr(); });
    }

    function buildStop(s) {
      if (s._built) return;   // #1217 build-on-approach: each object's heavy content is built once
      s._built = true;
      pending++;              // count this object as in-flight (balanced by its doneOne)
      var wp = worldPos(s);
      // #1793 Sits in a case: a set height (the floor of a library display case) wins over
      // working the height out from furniture or another item, and over the own pedestal/table.
      if (s.surface_y !== null && s.surface_y !== undefined && s.surface_y !== '' && s._surfaceY == null) { s._surfaceY = +s.surface_y; }
      if (s.on_placement_id && !+s.display_case && s._surfaceY == null && !s._stackTried && s._room) {   // #1793 on another item
        var base = null;
        for (var bi = 0; bi < STOPS.length; bi++) { if (+STOPS[bi].id === +s.on_placement_id && STOPS[bi] !== s) { base = STOPS[bi]; } }
        if (base) {
          buildStop(base);   // make sure the item underneath is loading
          whenStopShown(base, function (objs) {
            s._stackTried = true;   // not shown in time: the item stands on its own instead
            if (objs.length) { s._surfaceY = surfaceTopAt(s._room, wp.x, wp.z, objs, true); }
            s._built = false; pending--; buildStop(s);
          });
          return;
        }
      }
      if (+s.on_surface && !+s.display_case && s._surfaceY == null && s._room) {   // #1793
        whenSurfacesReady(s._room, function () {
          s._surfaceY = surfaceTopAt(s._room, wp.x, wp.z);
          s._built = false; pending--; buildStop(s);
        });
        return;
      }
      var onTop = s._surfaceY != null && !+s.display_case;
      // #1193 Object-scale splats render in-room; scene-scale captures (big bounding radius)
      // fall through to a thumbnail card that opens the standalone framed viewer. >15 = scene.
      if (s.splat_url && !(+s.splat_radius > 15)) { loadSplat(s, wp, s._room); return; }
      if (s.kind === '3d' && s.model_url && s.model_oversize) {
        // Model too large to parse in the browser (would freeze) - show a pedestal + placeholder instead.
        var phO = onTop ? s._surfaceY : addPedestal(wp.x, wp.z, 0.6, s._room);
        addPlaceholder(wp, s, phO); doneOne();
      } else if (s.kind === '3d' && s.model_url) {
        var inCase = !!s.display_case;
        // on_floor: stand the model straight on the floor (no pedestal). Case takes precedence if both set.
        var ph = inCase ? addDisplayCase(wp.x, wp.z, s._room) : (onTop ? s._surfaceY : (s.on_floor ? 0 : addPedestal(wp.x, wp.z, 0.6, s._room)));
        var asSurface = !!s._room && !+s.on_surface;   // #1793 others may stand on this object
        if (asSurface) { s._room._surfPending = (s._room._surfPending || 0) + 1; }
        loadModel(s.model_url, modelExt(s), function (obj) {
          // Per-object orientation (auto up-axis guess unless overridden in Builder).
          obj.rotation.x = effTiltX(s) * Math.PI / 180;
          obj.rotation.z = effTiltZ(s) * Math.PI / 180;
          // Wrap in a pivot so the builder's rotation_deg spins it (yaw) on its base.
          var pivot = new THREE.Group();
          pivot.add(obj);
          var box = new THREE.Box3().setFromObject(pivot);
          var size = box.getSize(new THREE.Vector3());
          var maxd = Math.max(size.x, size.y, size.z) || 1;
          // Display size: Builder "Size (units)" = real metres of the longest
          // dimension (0/blank -> default 1.5m). A glass case fixes its own fit.
          var fit3d = inCase ? 0.55 : ((s.size_units_used && s.size_units_used > 0) ? s.size_units_used : 1.5);
          pivot.scale.setScalar((fit3d / maxd) * (s.scale || 1));
          pivot.rotation.y = (s.rotation_deg || 0) * Math.PI / 180;
          pivot.updateMatrixWorld(true);
          box = new THREE.Box3().setFromObject(pivot);
          var c = box.getCenter(new THREE.Vector3());
          pivot.position.x += wp.x - c.x;
          pivot.position.z += wp.z - c.z;
          pivot.position.y += ph - box.min.y;
          pivot.traverse(function (n) { if (n.isMesh) { n.userData.stop = s; } });
          pivot.userData.stop = s;
          addToRoom(s._room, pivot); pickables.push(pivot); doneOne();
          if (asSurface) { (s._room._surfaces = s._room._surfaces || []).push(pivot); surfaceLoaded(s._room); }
        }, function () {
          addPlaceholder(wp, s, ph); doneOne();
          if (asSurface) { surfaceLoaded(s._room); }
        });
      } else if (s.image_url) {
        loadTex(s.image_url, function (tex) {
          var aspect = (tex.image && tex.image.width ? tex.image.width : 1) / (tex.image && tex.image.height ? tex.image.height : 1);
          if (s.lay_flat) { layFlatImage(s._room, wp.x, wp.z, s, tex, aspect); }
          else if (s.display_case) { var phc = addDisplayCase(wp.x, wp.z, s._room); addCaseImage(s._room, wp.x, wp.z, phc, s, tex, aspect); }   // item shown inside a glass case
          else if (onTop) { addCaseImage(s._room, wp.x, wp.z, s._surfaceY, s, tex, aspect); }   // #1793 a small picture standing on the furniture
          else if (s.on_floor || (s._room && s._room.is_outdoor)) { freeStandImage(wp.x, wp.z, s, tex, aspect); }   // On floor / outdoor: stand the picture free on the ground instead of hanging it
          else { hangOnWall(wp, s, tex, aspect); }
          doneOne();
        }, undefined, function () { addPlaceholder(wp, s, onTop ? s._surfaceY : addPedestal(wp.x, wp.z, 0.4, s._room)); doneOne(); });
      } else if (s.kind === 'pdf' && s.doc_url) {
        renderPdfTexture(s.doc_url, function (tex, aspect) {
          if (s.lay_flat) { layFlatImage(s._room, wp.x, wp.z, s, tex, aspect); }
          else if (onTop) { addCaseImage(s._room, wp.x, wp.z, s._surfaceY, s, tex, aspect); }   // #1793
          else { hangOnWall(wp, s, tex, aspect); }
          doneOne();
        }, function () { addPlaceholder(wp, s, addPedestal(wp.x, wp.z, 0.4, s._room)); doneOne(); });
      } else {
        var ph3 = onTop ? s._surfaceY : addPedestal(wp.x, wp.z, 0.4, s._room);
        addPlaceholder(wp, s, ph3); doneOne();
      }
    }

    // #1217 build-on-approach: in a big (lazy) building, each object's heavy content
    // (3D models, textures, splats) is built only when the visitor nears its room. Small
    // buildings (lazy=false) build everything up-front, exactly as before. Room shells
    // (walls = colliders) are always built up-front, so collision, teleport and wayfinding
    // are unaffected; objects just stream in as you approach. Rooms are never disposed in
    // this first slice (dispose-on-leave + instancing is follow-up #1276).
    var LAZY_STOPS = !!(typeof BUILDING !== 'undefined' && BUILDING && BUILDING.lazy);
    var STOP_BUILD_R2 = 70 * 70;   // build a room's objects when its centre is within this (m^2); > the 52 m visibility cull
    function buildRoomStops(rm) {
      if (!rm) return;
      for (var i = 0; i < STOPS.length; i++) { if (STOPS[i]._room === rm) buildStop(STOPS[i]); }
    }
    function buildNearStops() {
      var p = controls.object.position;
      for (var i = 0; i < STOPS.length; i++) {
        var s = STOPS[i];
        if (s._built) continue;
        var rm = s._room;
        if (!rm) { buildStop(s); continue; }
        var c = roomWorld(rm, rm.x_offset + rm.w / 2, rm.z_offset + rm.d / 2);
        var dx = p.x - c.x, dz = p.z - c.z;
        if (dx * dx + dz * dz < STOP_BUILD_R2) buildStop(s);
      }
    }
    if (!LAZY_STOPS) {
      STOPS.forEach(function (s) { buildStop(s); });
    } else {
      buildRoomStops(curRoom);   // spawn room's objects up-front (regardless of camera position)
      buildNearStops();          // + any other rooms already within range
    }
    if (pending <= 0) { loading.style.display = 'none'; roomReady(); }   // nothing in flight right now (e.g. all objects far in a lazy building)

    function addPlaceholder(wp, s, ph) {
      var m = new THREE.Mesh(new THREE.BoxGeometry(0.8, 0.8, 0.8), new THREE.MeshStandardMaterial({ color: 0x6c757d }));
      m.position.set(wp.x, ph + 0.4, wp.z); m.userData.stop = s;
      addToRoom(s._room, m); pickables.push(m);
    }

    // Corridor objects: free-standing in building space (between/around rooms).
    CORRIDOR.forEach(function (s) {
      var cp = corridorPos(s);
      if (s.kind === '3d' && s.model_url && s.model_oversize) {
        addPlaceholder({ x: cp.x, z: cp.z }, s, addPedestal(cp.x, cp.z, 0.6)); doneOne();   // too large to load
      } else if (s.kind === '3d' && s.model_url) {
        var ph = addPedestal(cp.x, cp.z, 0.6);   // no room -> added to scene
        loadModel(s.model_url, modelExt(s), function (obj) {
          obj.rotation.x = effTiltX(s) * Math.PI / 180; obj.rotation.z = effTiltZ(s) * Math.PI / 180;
          var pivot = new THREE.Group(); pivot.add(obj);
          var box = new THREE.Box3().setFromObject(pivot), size = box.getSize(new THREE.Vector3()), maxd = Math.max(size.x, size.y, size.z) || 1;
          var fit3dC = (s.size_units_used && s.size_units_used > 0) ? s.size_units_used : 1.5;   // "Size (units)" = metres (longest side); 0 -> 1.5m default
          pivot.scale.setScalar((fit3dC / maxd) * (s.scale || 1)); pivot.rotation.y = (s.rotation_deg || 0) * Math.PI / 180; pivot.updateMatrixWorld(true);
          box = new THREE.Box3().setFromObject(pivot); var c = box.getCenter(new THREE.Vector3());
          pivot.position.x += cp.x - c.x; pivot.position.z += cp.z - c.z; pivot.position.y += ph - box.min.y;
          pivot.traverse(function (n) { if (n.isMesh) n.userData.stop = s; }); pivot.userData.stop = s;
          scene.add(pivot); pickables.push(pivot); doneOne();
        }, function () { addPlaceholder({ x: cp.x, z: cp.z }, s, ph); doneOne(); });
      } else if (s.image_url) {
        loadTex(s.image_url, function (tex) {
          var aspect = (tex.image && tex.image.width ? tex.image.width : 1) / (tex.image && tex.image.height ? tex.image.height : 1);
          freeStandImage(cp.x, cp.z, s, tex, aspect); doneOne();
        }, undefined, function () { addPlaceholder({ x: cp.x, z: cp.z }, s, addPedestal(cp.x, cp.z, 0.4)); doneOne(); });
      } else if (s.kind === 'pdf' && s.doc_url) {
        renderPdfTexture(s.doc_url, function (tex, aspect) { freeStandImage(cp.x, cp.z, s, tex, aspect); doneOne(); },
          function () { addPlaceholder({ x: cp.x, z: cp.z }, s, addPedestal(cp.x, cp.z, 0.4)); doneOne(); });
      } else {
        addPlaceholder({ x: cp.x, z: cp.z }, s, addPedestal(cp.x, cp.z, 0.4)); doneOne();
      }
    });

    // Detail inlay (in-canvas info block; click anywhere closes it; V opens record).
    var inlay = document.getElementById('wtInlay');
    var panelOpen = false;
    var currentStop = null;
    var RECOMMEND_URL = '{{ route('exhibition-space.recommend', ['slug' => $space->slug]) }}';
    function loadRelated(s) {
      var box = document.getElementById('wtRelated'), items = document.getElementById('wtRelatedItems');
      if (!box || !items) return;
      box.style.display = 'none'; items.innerHTML = '';
      if (!s.information_object_id) return;
      fetch(RECOMMEND_URL + '?io=' + s.information_object_id).then(function (r) { return r.json(); }).then(function (d) {
        if (!d.ok || !d.items || !d.items.length || s !== currentStop) return;
        d.items.forEach(function (it) {
          var b = document.createElement('button');
          b.type = 'button'; b.className = 'btn btn-sm btn-outline-light';
          b.title = (it.reason || '') + (it.room_name ? ' (' + it.room_name + ')' : '');
          b.innerHTML = (it.ai ? '<i class="fas fa-wand-magic-sparkles me-1"></i>' : '') + (it.title || ('#' + it.io_id)).replace(/[<>&]/g, '');
          b.addEventListener('click', function (e) { e.stopPropagation(); var st = stopByPlacement(it.placement_id); if (st) flyTo(st); });
          items.appendChild(b);
        });
        box.style.display = 'block';
      }).catch(function () {});
    }
    function stopByPlacement(pid) { for (var i = 0; i < STOPS.length; i++) { if (STOPS[i].id === pid) return STOPS[i]; } return null; }
    // Audio description (docent): hold T (Talk) + click an object to hear its description read aloud.
    function showNarr(on) { var n = document.getElementById('wtNarr'); if (n) n.style.display = on ? 'block' : 'none'; }
    var _narrAudio = null;   // current neural-TTS playback (#1168)
    var _narrSeq = 0;        // bumps on every start/stop, so a late TTS reply for an older request never plays
    // One voice at a time on the page: tell the site voice assistant we are speaking, and stop
    // our own narration and tour audio when it (or anything else) starts speaking.
    function claimVoice() { window.dispatchEvent(new CustomEvent('ahg:speak', { detail: 'walkthrough' })); }
    window.addEventListener('ahg:speak', function (e) {
      if (e.detail !== 'walkthrough') { stopNarrate(); if (typeof stopTourAudio === 'function') stopTourAudio(); }
    });
    function stopNarrate() {
      _narrSeq++;
      try { if (window.speechSynthesis) window.speechSynthesis.cancel(); } catch (e) {}
      if (_narrAudio) { try { _narrAudio.pause(); } catch (e) {} _narrAudio = null; }
      showNarr(false);
    }
    function setNarrLabel(html) { var n = document.getElementById('wtNarr'); if (n) { n.innerHTML = html; n.style.display = 'block'; } }
    var WT_VOICE = null;   // selected SpeechSynthesisVoice (fallback path only)
    var TTS_URL = '{{ route('exhibition-space.tts') }}';   // #1168 neural TTS via the gateway
    // Browser speech-synthesis fallback (used if the neural gateway TTS is unavailable).
    function speakBrowser(text, onDone) {
      try {
        if (!('speechSynthesis' in window)) { if (onDone) onDone(); return; }
        window.speechSynthesis.cancel();
        claimVoice();
        var u = new SpeechSynthesisUtterance(text);
        u.rate = 0.95; u.lang = document.documentElement.lang || 'en';
        if (WT_VOICE) { u.voice = WT_VOICE; u.lang = WT_VOICE.lang || u.lang; }
        u.onend = function () { showNarr(false); if (onDone) onDone(); };
        u.onerror = function () { showNarr(false); if (onDone) onDone(); };
        setNarrLabel('<i class="fas fa-volume-high me-1"></i>{{ __('Reading description... (Esc to stop)') }}');
        window.speechSynthesis.speak(u);
      } catch (e) { if (onDone) onDone(); }
    }
    // #1168: narrate with neural TTS from the AI gateway (Piper); fall back to the
    // browser voice on any failure so narration never breaks.
    function speakText(text, onDone) {
      stopNarrate();
      if (typeof stopTourAudio === 'function') stopTourAudio();
      claimVoice();
      var mySeq = _narrSeq;
      try {
        setNarrLabel('<i class="fas fa-volume-high me-1"></i>{{ __('Narrating... (Esc to stop)') }}');
        var fd = new FormData(); fd.append('text', text); fd.append('_token', WT_CSRF);
        fetch(TTS_URL, { method: 'POST', headers: { 'X-CSRF-TOKEN': WT_CSRF }, body: fd })
          .then(function (r) { if (!r.ok) throw new Error('tts ' + r.status); return r.blob(); })
          .then(function (blob) {
            if (mySeq !== _narrSeq) return;   // a newer request (or a stop) came in while this one loaded
            if (!blob || blob.size < 64) throw new Error('empty');
            var url = URL.createObjectURL(blob);
            var a = new Audio(url); _narrAudio = a;
            a.onended = function () { URL.revokeObjectURL(url); if (_narrAudio === a) _narrAudio = null; showNarr(false); if (onDone) onDone(); };
            a.onerror = function () { URL.revokeObjectURL(url); if (_narrAudio === a) _narrAudio = null; speakBrowser(text, onDone); };
            var p = a.play(); if (p && p.catch) { p.catch(function () { speakBrowser(text, onDone); }); }
          })
          .catch(function () { if (mySeq === _narrSeq) speakBrowser(text, onDone); });
      } catch (e) { speakBrowser(text, onDone); }
    }
    function narrate(s, force) {
      var desc = (s.description || '').trim();
      if (desc && !force) { speakText((s.title ? s.title + '. ' : '') + desc); return; }
      // No metadata (or force=G): ask the AI gateway to describe it, then read it out.
      setNarrLabel('<i class="fas fa-wand-magic-sparkles me-1"></i>{{ __('Generating AI description...') }}');
      fetch('/exhibition-space/object/' + s.information_object_id + '/describe' + (force ? '?fresh=1' : ''), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          var ai = (d && d.description) ? d.description : null;
          var text = ai || '{{ __('No description available for this object.') }}';
          var dd = document.getElementById('inlayDesc');
          if (dd && currentStop === s) dd.textContent = (ai ? '🤖 ' + text : text);   // robot emoji marks an AI description
          speakText((s.title ? s.title + '. ' : '') + text);
        })
        .catch(function () { stopNarrate(); });
    }
    // #1185 AI docent: ask a grounded question about the current object; answer is shown + spoken.
    var ASK_TMPL = '{{ url('exhibition-space/object') }}/__IO__/ask';
    var ASK_CHIPS = ['{{ __('Tell me about this') }}', '{{ __('Who made it?') }}', '{{ __('When is it from?') }}', '{{ __('Why does it matter?') }}'];
    function askDocent(s, q) {
      if (!s || !s.information_object_id || !q) return;
      var ansEl = document.getElementById('wtAskAnswer'), btn = document.getElementById('wtAskBtn');
      if (ansEl) { ansEl.style.display = 'block'; ansEl.innerHTML = '<i class="fas fa-circle-notch fa-spin me-1"></i>{{ __('The docent is thinking…') }}'; }
      if (btn) btn.disabled = true;
      fetch(ASK_TMPL.replace('__IO__', s.information_object_id) + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (btn) btn.disabled = false;
          var a = (d && d.answer) ? d.answer : '{{ __('Sorry, the record does not let me answer that right now.') }}';
          if (ansEl && currentStop === s) { ansEl.style.display = 'block'; ansEl.textContent = '🤖 ' + a; }
          if (d && d.answer) speakText(a);
        })
        .catch(function () { if (btn) btn.disabled = false; if (ansEl) ansEl.textContent = '{{ __('Sorry, I could not answer that right now.') }}'; });
    }
    function buildAskChips(s) {
      var box = document.getElementById('wtAskChips'); if (!box) return; box.innerHTML = '';
      ASK_CHIPS.forEach(function (c) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm btn-outline-info py-0 text-start'; b.style.cssText = 'font-size:11px;white-space:normal;max-width:100%;';
        b.textContent = c;
        b.addEventListener('click', function (e) { e.stopPropagation(); askDocent(s, c); });
        box.appendChild(b);
      });
    }
    // #1185 auto-walk: "take me to / where is / show me <object>" -> match an object by title
    // across the whole building and walk the visitor there (flyTo opens its panel on arrival).
    var NAV_RE = /\b(take me|walk me|bring me|lead me|go to|navigate to|where(?:'?s| is| are)?|show me|find)\b/i;
    function navTarget(query) {
      var q = query.toLowerCase().replace(NAV_RE, ' ')
        .replace(/\b(the|a|an|to|me|please|object|exhibit|item|that|this|is|are|located|in|on|near)\b/g, ' ');
      var toks = q.split(/[^a-z0-9]+/).filter(function (t) { return t.length > 2; });
      if (!toks.length) return null;
      var best = null, bestScore = 0;
      STOPS.forEach(function (s) {
        var title = (s.title || '').toLowerCase(); if (!title) return;
        var score = 0; toks.forEach(function (t) { if (title.indexOf(t) >= 0) score++; });
        if (score > bestScore) { bestScore = score; best = s; }
      });
      return bestScore > 0 ? best : null;
    }
    function docentTryNavigate(query) {
      if (!NAV_RE.test(query)) return false;
      var t = navTarget(query);
      if (!t) return false;
      flyTo(t);   // walks there and opens the target's panel on arrival
      speakText('{{ __('Right this way.') }} ' + (t.title || ''));
      return true;
    }
    (function () {
      var btn = document.getElementById('wtAskBtn'), inp = document.getElementById('wtAskInput');
      function go() {
        var q = (inp && inp.value || '').trim(); if (!q) return; if (inp) inp.value = '';
        if (docentTryNavigate(q)) return;             // "take me to X" -> walk there
        if (currentStop) askDocent(currentStop, q);   // otherwise answer about this object
      }
      if (btn) btn.addEventListener('click', function (e) { e.stopPropagation(); go(); });
      if (inp) {
        inp.addEventListener('keydown', function (e) { e.stopPropagation(); if (e.key === 'Enter') { e.preventDefault(); go(); } });
        inp.addEventListener('click', function (e) { e.stopPropagation(); });   // focus the field, don't poke the canvas
      }
    })();
    // #1185 ROOM docent: ask about the whole exhibition, grounded in every placed object.
    // Reachable any time via the "Ask the docent" HUD button - no object panel required.
    var ASK_ROOM_URL = '{{ route('exhibition-space.ask-room', ['slug' => $space->slug]) }}';
    var ROOM_Q_URL = '{{ route('exhibition-space.room-questions', ['slug' => $space->slug]) }}';
    var CONVERSE_URL = '{{ route('exhibition-space.converse', ['slug' => $space->slug]) }}';   // #1185 conversational docent
    var docentHistory = [];   // [{q,a}] recent turns, replayed for context
    var roomChipsLoaded = false;
    function askRoomDocent(q) {
      if (!q) return;
      var ansEl = document.getElementById('wtRoomAskAnswer'), btn = document.getElementById('wtRoomAskBtn');
      if (ansEl) { ansEl.style.display = 'block'; ansEl.innerHTML = '<i class="fas fa-circle-notch fa-spin me-1"></i>{{ __('The docent is thinking…') }}'; }
      if (btn) btn.disabled = true;
      fetch(ASK_ROOM_URL + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (btn) btn.disabled = false;
          var a = (d && d.answer) ? d.answer : '{{ __('Sorry, the catalogue does not let me answer that right now.') }}';
          if (ansEl) { ansEl.style.display = 'block'; ansEl.textContent = '🤖 ' + a; }
          if (d && d.answer) speakText(a);
        })
        .catch(function () { if (btn) btn.disabled = false; if (ansEl) ansEl.textContent = '{{ __('Sorry, I could not answer that right now.') }}'; });
    }
    // #1185 CONVERSATIONAL docent: the answer box becomes an append-only transcript; each turn
    // carries the recent history + the visitor's location, and the docent can offer to walk
    // the visitor to a suggested next object.
    function docentAppend(who, text) {
      var box = document.getElementById('wtRoomAskAnswer'); if (!box) return null;
      box.style.display = 'block';
      var row = document.createElement('div'); row.className = 'mb-2';
      var tag = document.createElement('span');
      if (who === 'you') { tag.className = 'text-info fw-bold'; tag.textContent = '{{ __('You') }}: '; }
      else { tag.textContent = '🤖 '; }
      row.appendChild(tag); row.appendChild(document.createTextNode(text));
      box.appendChild(row); box.scrollTop = box.scrollHeight;
      return row;
    }
    function docentWalkButton(title) {
      var t = navTarget(title); if (!t) return;
      var box = document.getElementById('wtRoomAskAnswer'); if (!box) return;
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'btn btn-sm btn-outline-light py-0 mb-2 text-start'; b.style.cssText = 'font-size:11px;white-space:normal;max-width:100%;';
      b.innerHTML = '<i class="fas fa-shoe-prints me-1"></i>';
      b.appendChild(document.createTextNode('{{ __('Walk me to') }} ' + title));   // the title comes from the docent's answer: text, not markup
      b.addEventListener('click', function (e) { e.stopPropagation(); try { if (controls && controls.lock) controls.lock(); } catch (er) {} flyTo(t); });
      box.appendChild(b); box.scrollTop = box.scrollHeight;
    }
    function converseRoomDocent(q) {
      if (!q) return;
      docentAppend('you', q);
      var btn = document.getElementById('wtRoomAskBtn'); if (btn) btn.disabled = true;
      var thinking = docentAppend('bot', '{{ __('thinking…') }}');
      var nearIo = (currentStop && currentStop.information_object_id) ? currentStop.information_object_id : null;
      var roomId = (typeof curRoom !== 'undefined' && curRoom && curRoom.id != null) ? curRoom.id : null;
      fetch(CONVERSE_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': WT_CSRF, 'Accept': 'application/json' },
        body: JSON.stringify({ q: q, history: docentHistory.slice(-6), near_io: nearIo, room_id: roomId })
      })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (btn) btn.disabled = false;
          if (thinking && thinking.parentNode) thinking.parentNode.removeChild(thinking);
          var a = (d && d.answer) ? d.answer : '{{ __('Sorry, the catalogue does not let me answer that right now.') }}';
          docentAppend('bot', a);
          if (d && d.answer) { docentHistory.push({ q: q, a: a }); speakText(a); }
          if (d && d.suggest) docentWalkButton(d.suggest);
        })
        .catch(function () { if (btn) btn.disabled = false; if (thinking) thinking.textContent = '{{ __('Sorry, I could not answer that right now.') }}'; });
    }
    function loadRoomChips() {
      if (roomChipsLoaded) return; roomChipsLoaded = true;
      var box = document.getElementById('wtRoomAskChips'); if (!box) return;
      fetch(ROOM_Q_URL, { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d || !d.questions || !d.questions.length) return;
          box.innerHTML = '';
          d.questions.forEach(function (c) {
            var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm btn-outline-info py-0 text-start'; b.style.cssText = 'font-size:11px;white-space:normal;max-width:100%;';   // long object titles wrap inside the panel
            b.textContent = c;
            b.addEventListener('click', function (e) { e.stopPropagation(); roomGo(c); });
            box.appendChild(b);
          });
        })
        .catch(function () { roomChipsLoaded = false; });
    }
    function roomGo(q) {
      var inp = document.getElementById('wtRoomAskInput');
      q = (q || (inp && inp.value) || '').trim(); if (!q) return; if (inp) inp.value = '';
      if (docentTryNavigate(q)) return;   // "take me to X" works from the room docent too
      converseRoomDocent(q);              // #1185 multi-turn, room-aware, suggests where to go next
    }
    (function () {
      var open = document.getElementById('wtRoomDocentBtn'), panel = document.getElementById('wtRoomDocent'),
          close = document.getElementById('wtRoomDocentClose'), btn = document.getElementById('wtRoomAskBtn'),
          inp = document.getElementById('wtRoomAskInput');
      if (open && panel) {
        open.addEventListener('click', function (e) {
          e.stopPropagation();
          var show = panel.style.display === 'none' || !panel.style.display;
          panel.style.display = show ? 'block' : 'none';
          if (show) { loadRoomChips(); try { if (controls && controls.unlock) controls.unlock(); } catch (er) {} try { inp && inp.focus(); } catch (er2) {} }
        });
      }
      if (close && panel) close.addEventListener('click', function (e) { e.stopPropagation(); panel.style.display = 'none'; });
      if (btn) btn.addEventListener('click', function (e) { e.stopPropagation(); roomGo(); });
      if (inp) {
        inp.addEventListener('keydown', function (e) { e.stopPropagation(); if (e.key === 'Enter') { e.preventDefault(); roomGo(); } });
        inp.addEventListener('click', function (e) { e.stopPropagation(); });
      }
      if (panel) panel.addEventListener('click', function (e) { e.stopPropagation(); });
    })();
    function openPanel(s) {
      document.getElementById('inlayTitle').textContent = s.title;
      // #1186: show the generative per-object wall label (caption) above the catalogue description.
      var _cap = (s.caption || '').trim(), _dsc = (s.description || '').trim();
      var _inlay = document.getElementById('inlayDesc');
      if (_cap) { _inlay.innerHTML = '<em>' + _cap.replace(/[<>&]/g, '') + '</em>' + (_dsc ? '<br><br>' + _dsc.replace(/[<>&]/g, '') : ''); }
      else { _inlay.textContent = _dsc || '{{ __('No description available.') }}'; }
      // #1277 borrowed peer object: a clear read-only / attribution badge, and no local "ask the
      // docent" box (there is no local record to ground an answer in).
      if (s.remote) {
        var _peer = (s.remote_peer || '').replace(/[<>&]/g, '');
        _inlay.innerHTML = '<span class="badge bg-primary mb-1"><i class="fas fa-people-arrows me-1"></i>{{ __('Read-only - courtesy of') }} ' + (_peer || '{{ __('a partner institution') }}') + '</span>' + (_dsc ? '<br><br>' + _dsc.replace(/[<>&]/g, '') : '');
      }
      buildAskChips(s);
      var _askBox = document.getElementById('wtAsk'); if (_askBox) _askBox.style.display = s.remote ? 'none' : '';
      var _ae = document.getElementById('wtAskAnswer'); if (_ae) { _ae.style.display = 'none'; _ae.textContent = ''; }
      var _ai = document.getElementById('wtAskInput'); if (_ai) _ai.value = '';
      var rec = document.getElementById('inlayRec');
      if (s.record_url) { rec.href = s.record_url; rec.style.display = ''; } else { rec.style.display = 'none'; }
      var bkb = document.getElementById('inlayBook'); if (bkb) bkb.style.display = s.book ? '' : 'none';
      var sv = document.getElementById('inlaySplat');   // #1193 "View in 3D" for scene-scale splats
      if (sv) { if (s.splat_view_url) { sv.href = s.splat_view_url; sv.style.display = ''; } else { sv.style.display = 'none'; } }
      inlay.style.display = 'block';
      panelOpen = true;
      currentStop = s;
      // #1150: a docent leading a tour spotlights whatever object they open, so
      // everyone following is flown to it on the next presence beat.
      if (typeof CAN_DOCENT !== 'undefined' && CAN_DOCENT && myTourActive && s && s.information_object_id) { myFocus = s.information_object_id; }
      // #1173 log the object view for visitor analytics (anonymous token only).
      try { if (typeof VISIT_EVENT !== 'undefined' && s && s.information_object_id) { fetch(VISIT_EVENT, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': WT_CSRF, 'Accept': 'application/json' }, body: JSON.stringify({ token: MY_TOKEN, type: 'object', object_id: s.information_object_id, room_id: (s._room ? s._room.id : null) }) }); } } catch (e) {}
      loadRelated(s);
      // #aim-focus: once the popup is up, free the mouse and put focus on the popup so you can
      // click it (Close / View record / related) straight away - then click it (or away) to close.
      try { if (controls && controls.isLocked && controls.unlock) controls.unlock(); } catch (e) {}
      if (blocker) blocker.style.display = 'none';
      if (cross) cross.style.display = 'none';
      var _ic = document.getElementById('inlayClose'); if (_ic) { try { _ic.focus({ preventScroll: true }); } catch (e2) { try { _ic.focus(); } catch (e3) {} } }
    }
    function closeAllPopups() {
      inlay.style.display = 'none';
      if (typeof closeRecordOverlay === 'function') closeRecordOverlay();   // #1142 Esc also leaves the record view
      var rb = document.getElementById('wtRelated'); if (rb) rb.style.display = 'none';
      stopNarrate();
      panelOpen = false;
      currentStop = null;
      // #aim-focus: closing a popup re-engages pointer-lock so walking resumes seamlessly (this is
      // always reached from a click or Esc - a valid user gesture for requestPointerLock). On
      // desktop only; orbit/touch mode never locks. If the record overlay is still up, leave it.
      try {
        var _rec = document.getElementById('recOverlay');
        if (!orbit && controls && controls.lock && !controls.isLocked && (!_rec || _rec.style.display !== 'block')) controls.lock();
      } catch (e) {}
    }
    // #1142 show the full record INSIDE the walkthrough; "Back to gallery" returns instantly.
    function openRecordOverlay(url) {
      if (!url) return;
      var ov = document.getElementById('recOverlay'), fr = document.getElementById('recFrame'), ot = document.getElementById('recOpenTab');
      if (!ov) { window.open(url, '_blank'); return; }
      fr.src = url; if (ot) ot.href = url; ov.style.display = 'block';
      try { if (controls && controls.unlock) controls.unlock(); } catch (e) {}   // free the cursor so you can read/close
    }
    function closeRecordOverlay() {
      var ov = document.getElementById('recOverlay'), fr = document.getElementById('recFrame');
      if (ov) ov.style.display = 'none';
      if (fr) fr.src = 'about:blank';   // stop the record loading/playing behind the gallery
    }
    // ===== Book reader: turn the pages of a placed scrapbook or album (its child records) =====
    var BOOK_BASE = '{{ route('exhibition-space.book', ['slug' => $space->slug, 'placement' => 0]) }}'.replace(/0$/, '');
    var bk = { el: document.getElementById('wtBook'), pages: [], i: 0, busy: false, single: false, open: false };
    function bkSet(id, n) {   // put page n (0-based) on a page or leaf face; outside the book = blank
      var e = document.getElementById(id), p = bk.pages[n];
      e.innerHTML = '';
      e.classList.toggle('bk-blank', !p);
      if (p) {
        var im = document.createElement('img'); im.src = p.image_url; im.alt = p.title || ''; e.appendChild(im);
        if (p.full_url) {   // the small preview shows at once; the original replaces it when loaded, sharp enough to read
          var hi = new Image();
          hi.onload = function () { if (im.parentNode === e) im.src = p.full_url; };
          hi.src = p.full_url;
        }
      }
    }
    function bkLR(v) { return bk.single ? [-1, v] : [2 * v - 1, 2 * v]; }   // [left, right] page numbers of view v
    function bkMax() { return bk.single ? bk.pages.length - 1 : Math.floor(bk.pages.length / 2); }
    function bkShow() {
      var lr = bkLR(bk.i), n = bk.pages.length;
      bkSet('bkL', lr[0]); bkSet('bkR', lr[1]);
      var vis = lr.filter(function (k) { return k >= 0 && k < n; }).map(function (k) { return k + 1; });
      document.getElementById('bkCount').textContent = (vis.length > 1 ? '{{ __('Pages') }} ' + vis[0] + '-' + vis[1] : '{{ __('Page') }} ' + vis[0]) + ' {{ __('of') }} ' + n;
      var cur = bk.pages[lr[1]] || bk.pages[lr[0]], pr = document.getElementById('bkPageRec');
      if (cur && cur.record_url) { pr.href = cur.record_url; pr.style.display = ''; } else { pr.style.display = 'none'; }
      document.getElementById('bkPrev').disabled = bk.i <= 0;
      document.getElementById('bkNext').disabled = bk.i >= bkMax();
      [bk.i - 1, bk.i + 1].forEach(function (v) { bkLR(v).forEach(function (k) { if (bk.pages[k]) { (new Image()).src = bk.pages[k].full_url || bk.pages[k].image_url; } }); });   // preload the next turn
    }
    function bkTurn(dir) {
      var to = bk.i + dir;
      if (bk.busy || to < 0 || to > bkMax()) return;
      var a = bkLR(bk.i), b = bkLR(to), leaf = document.getElementById('bkLeaf');
      if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { bk.i = to; bkShow(); return; }
      bk.busy = true;
      var from, end;   // the leaf hinges on the spine: forward it carries the old right page over, back it brings the new one in
      if (dir > 0) { bkSet('bkL', a[0]); bkSet('bkR', b[1]); bkSet('bkFront', a[1]); bkSet('bkBack', b[0]); from = 0; end = -180; }
      else { bkSet('bkL', b[0]); bkSet('bkR', a[1]); bkSet('bkFront', b[1]); bkSet('bkBack', a[0]); from = -180; end = 0; }
      leaf.classList.remove('go'); leaf.style.transform = 'rotateY(' + from + 'deg)'; leaf.style.display = 'block';
      void leaf.offsetWidth;
      leaf.classList.add('go'); leaf.style.transform = 'rotateY(' + end + 'deg)';
      var done = false, fin = function () { if (done) return; done = true; leaf.style.display = 'none'; leaf.classList.remove('go'); bk.i = to; bk.busy = false; bkShow(); };
      leaf.addEventListener('transitionend', fin, { once: true }); setTimeout(fin, 900);
    }
    function bkFit() {   // size the book to the walkthrough box: two pages side by side, or one on a narrow or upright screen
      bk.single = bk.el.clientWidth < 700 || bk.el.clientHeight > bk.el.clientWidth;
      bk.el.classList.toggle('single', bk.single);
      var ratio = bk.single ? 0.71 : 1.42, w = Math.max(120, Math.min(bk.el.clientWidth - 40, (bk.el.clientHeight - 120) * ratio)), st = document.getElementById('bkStage');
      st.style.width = w + 'px'; st.style.height = (w / ratio) + 'px';
    }
    window.addEventListener('resize', function () {
      if (!bk.open || bk.busy) return;
      var first = bkLR(bk.i).filter(function (k) { return k >= 0; })[0] || 0, was = bk.single;
      bkFit();
      if (was !== bk.single && bk.pages.length) { bk.i = bk.single ? first : Math.floor((first + 1) / 2); bkShow(); }   // keep the same page in view
    });
    function bookOpen(s) {
      if (!s || !s.id || !bk.el) return;
      bk.pages = []; bk.i = 0; bk.busy = false; bk.open = true;
      bk.el.style.display = 'flex';
      bkFit();
      document.getElementById('bkTitle').textContent = s.title || '';
      document.getElementById('bkCount').textContent = '{{ __('Opening the book...') }}';
      document.getElementById('bkPageRec').style.display = 'none'; document.getElementById('bkBookRec').style.display = 'none';
      bkSet('bkL', -1); bkSet('bkR', -1);
      fetch(BOOK_BASE + s.id, { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
        if (!bk.open) return;
        if (!d || !d.pages || !d.pages.length) { document.getElementById('bkCount').textContent = '{{ __('This book has no pages to show.') }}'; return; }
        bk.pages = d.pages;
        if (d.title) document.getElementById('bkTitle').textContent = d.title;
        var br = document.getElementById('bkBookRec'); if (d.record_url) { br.href = d.record_url; br.style.display = ''; }
        bkShow();
      }).catch(function () { if (bk.open) document.getElementById('bkCount').textContent = '{{ __('The book could not be opened.') }}'; });
      try { document.getElementById('bkNext').focus({ preventScroll: true }); } catch (e) {}
    }
    function bookClose() {
      if (!bk.el) return;
      bk.open = false; bk.el.style.display = 'none';
      var ib = document.getElementById('inlayBook'); if (ib && ib.offsetParent) { try { ib.focus({ preventScroll: true }); } catch (e) {} }
    }
    (function () {
      if (!bk.el) return;
      var on = function (id, fn) { var e = document.getElementById(id); if (e) e.addEventListener('click', function (ev) { ev.stopPropagation(); fn(); }); };
      on('inlayBook', function () { bookOpen(currentStop); });
      on('bkClose', bookClose); on('bkPrev', function () { bkTurn(-1); }); on('bkNext', function () { bkTurn(1); });
      // While the book is open it owns the keyboard: arrows turn pages, Esc closes it, nothing walks.
      window.addEventListener('keydown', function (e) {
        if (!bk.open) return;
        if (e.key === 'ArrowRight' || e.key === 'PageDown') { e.preventDefault(); bkTurn(1); }
        else if (e.key === 'ArrowLeft' || e.key === 'PageUp') { e.preventDefault(); bkTurn(-1); }
        else if (e.key === 'Escape') { e.preventDefault(); bookClose(); }
        else if (e.key === 'Tab' || e.key === 'Enter' || e.key === ' ') { return; }
        e.stopImmediatePropagation();
      }, true);
      // Swipe to turn; a tap on the right half turns forward, on the left half back.
      var stage = document.getElementById('bkStage'), sx = null;
      stage.addEventListener('pointerdown', function (e) { if (!e.target.closest('.bk-nav')) sx = e.clientX; });
      stage.addEventListener('pointerup', function (e) {
        if (sx === null) return;
        var dx = e.clientX - sx, r = stage.getBoundingClientRect(); sx = null;
        if (Math.abs(dx) > 40) bkTurn(dx < 0 ? 1 : -1);
        else if (Math.abs(dx) < 8) bkTurn(e.clientX > r.left + r.width / 2 ? 1 : -1);
      });
    })();
    function viewFullDetails() {
      // #1277 a borrowed peer record lives on another origin (likely un-iframeable) - open it in a
      // new tab; a local record still shows in the in-walkthrough overlay.
      if (currentStop && currentStop.remote && currentStop.record_url) { window.open(currentStop.record_url, '_blank', 'noopener'); return; }
      if (currentStop && currentStop.record_url) openRecordOverlay(currentStop.record_url);
    }
    (function () {
      var rc = document.getElementById('recClose'); if (rc) rc.addEventListener('click', function (e) { e.stopPropagation(); closeRecordOverlay(); });
      var ir = document.getElementById('inlayRec'); if (ir) ir.addEventListener('click', function (e) {
        var href = ir.getAttribute('href');
        if (!href || href === '#') { e.preventDefault(); return; }
        // #1277 remote: let the native target="_blank" carry the peer record to a new tab.
        if (currentStop && currentStop.remote) { e.stopPropagation(); return; }
        e.preventDefault(); e.stopPropagation(); openRecordOverlay(href);
      });
    })();
    document.getElementById('inlayClose').addEventListener('click', function (e) { e.stopPropagation(); closeAllPopups(); });

    // ---- Walk-to navigator: travel the camera to an object and open its panel ----
    var fly = null;
    function flyTo(s) {
      if (LAZY_STOPS) { buildStop(s); buildRoomStops(s._room || curRoom); }   // #1217 ensure the target object + its room are built before flying there
      var wp = worldPos(s);
      var rm = s._room || curRoom;
      var ccx = rm.x_offset + rm.w / 2, ccz = rm.z_offset + rm.d / 2;   // object's room centre
      var look = new THREE.Vector3(wp.x, 1.3, wp.z);
      var lookY = 1.3;
      var stand;
      if (s.view_x !== null && s.view_x !== undefined && s.view_y !== null && s.view_y !== undefined) {
        // 1) Curator-chosen viewing spot (room-local fraction) - stand exactly there.
        stand = new THREE.Vector3(rm.x_offset + s.view_x * rm.w, 1.6, rm.z_offset + s.view_y * rm.d);
      } else if (s.wall_or_zone) {
        // 2) Wall-hung object: stand directly in FRONT of the picture, along the
        //    wall's inward normal, using the SAME spot the renderer hangs it at
        //    (wall_u/wall_v), not the raw pos_x/pos_y.
        var spot = (s.wall_u !== null && s.wall_u !== undefined)
          ? wallSpotUV(s.wall_or_zone, s.wall_u, 1.3, 0.08, rm)
          : wallSpot(s.wall_or_zone, wp.x, wp.z, 1.3, 0.08, rm);
        if (spot) {
          var nx = Math.sin(spot.ry), nz = Math.cos(spot.ry);   // inward normal (into the room)
          stand = new THREE.Vector3(spot.x + nx * 2.4, 1.6, spot.z + nz * 2.4);
          var wallH = rm.h || WALL_H;
          lookY = (s.wall_v !== null && s.wall_v !== undefined) ? Math.max(0.5, Math.min(wallH - 0.3, s.wall_v * wallH)) : 1.5;
          look.set(spot.x, lookY, spot.z);
        }
      }
      if (!stand) {
        // 3) Fallback: stand on the room-centre side facing the object.
        var toC = new THREE.Vector3(ccx - wp.x, 0, ccz - wp.z);
        if (toC.lengthSq() < 0.01) toC.set(0, 0, 1);
        toC.normalize();
        stand = new THREE.Vector3(wp.x + toC.x * 2.6, 1.6, wp.z + toC.z * 2.6);
      }
      var m = 0.6;
      stand.x = Math.max(rm.x_offset + m, Math.min(rm.x_offset + rm.w - m, stand.x));
      stand.z = Math.max(rm.z_offset + m, Math.min(rm.z_offset + rm.d - m, stand.z));
      // Map both the target and the look-at through the room's rotation so they
      // land on the object's actual (rotated) world position.
      var sw = roomWorld(rm, stand.x, stand.z), lw = roomWorld(rm, look.x, look.z);
      stand.set(sw.x, 1.6, sw.z); look.set(lw.x, lookY, lw.z);
      // Walk to the next stop instead of jumping: duration scales with distance at
      // a walking pace, and we keep a starting look-point so the view turns toward
      // the object gradually (rather than snapping to face it immediately).
      var fromPos = controls.object.position.clone();
      var walkDist = Math.hypot(stand.x - fromPos.x, stand.z - fromPos.z);
      var walkDur = Math.max(0.8, Math.min(8, walkDist / 1.5));   // ~1.5 m/s
      var camDir = new THREE.Vector3(); camera.getWorldDirection(camDir);
      var lookFrom = new THREE.Vector3(fromPos.x + camDir.x * 3, lookY, fromPos.z + camDir.z * 3);
      fly = { from: fromPos, to: stand, look: look, lookFrom: lookFrom,
              targetFrom: orbit ? orbit.target.clone() : null, t: 0, dur: walkDur };
      // During a guided tour the tour banner already shows the title + narration,
      // so skip the big detail inlay (it clutters the screen, esp. on mobile).
      // Manual walk-to / object taps still open it.
      if (!(typeof tourState !== 'undefined' && tourState.playing)) openPanel(s);
    }
    (function buildNav() {
      var nav = document.getElementById('roomNav');
      if (!nav) return;
      STOPS.forEach(function (s, i) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'btn btn-sm btn-outline-secondary flex-shrink-0';
        b.innerHTML = '<span class="badge bg-primary me-1">' + (i + 1) + '</span>' +
          (s.title || ('#' + s.information_object_id)).replace(/[<>&]/g, '');
        b.title = '{{ __('Walk to this object') }}';
        b.addEventListener('click', function () { flyTo(s); });
        nav.appendChild(b);
      });
    })();

    // Click-to-select via centre crosshair while locked.
    var ray = new THREE.Raycaster();
    renderer.domElement.addEventListener('click', function (e) {
      if (window.__annotateMode) { placeGraffiti(e); return; }   // #1165 - graffiti mode: drop text where you look
      if (window.__figureMode && !aimingObject) { placeFigure(e); return; }   // figure tool: drop a person (but let object clicks through)
      // Left click acts like Esc: if a popup is open, close it (and nothing else).
      if (panelOpen) { closeAllPopups(); return; }
      var ndc;
      if (orbit) {
        var rect = renderer.domElement.getBoundingClientRect();
        ndc = { x: ((e.clientX - rect.left) / rect.width) * 2 - 1, y: -((e.clientY - rect.top) / rect.height) * 2 + 1 };
      } else {
        if (!controls.isLocked) return;
        ndc = { x: 0, y: 0 };
      }
      ray.setFromCamera(ndc, camera);
      var stealing = (keys['KeyS'] || window.__stealMode);
      var hits = ray.intersectObjects(pickables, true);
      if (hits.length) {
        var o = hits[0].object;
        while (o && !o.userData.stop && !o.userData.action) o = o.parent;
        if (o && o.userData.action === 'minimap') { toggleMinimap(true); return; }
        if (o && o.userData.action === 'door' && o.userData.doorDest) {   // click a door to jump to the room on the OTHER side
          var dDest = o.userData.doorDest, dHome = o.userData.doorHome;
          var target = (dHome && curRoom && dDest && curRoom.id === dDest.id) ? dHome : dDest;   // already in the dest (e.g. the open garden)? go back to the wall's room
          enterRoom(target); return;
        }
        if (o && o.userData.action === 'stair') {   // #1169 click stairs to change floor
          var cp = controls.object, tp = o.userData.top, bt = o.userData.bot;
          var dest = (Math.abs(cp.position.y - bt.fy) < Math.abs(cp.position.y - tp.fy)) ? tp : bt;
          curFloorY = dest.fy; cp.position.set(dest.x, dest.fy + eyeBase, dest.z); return;
        }
        if (o && o.userData.stop) {
          if (stealing) { setStealBtn(false); stealAlarm(o.userData.stop); return; }   // "steal" -> sets off the alarm
          openPanel(o.userData.stop); if (keys['KeyT'] || keys['KeyG']) narrate(o.userData.stop, keys['KeyG']);   // T = talk; G = force a fresh AI description (#1167)
          return;
        }
      }
      if (stealing) { var ns = nearestStealable(); if (ns) { setStealBtn(false); stealAlarm(ns); } }   // missed: grab the closest object
    });

    // Mouse wheel moves forward / backward through the gallery.
    // When you look up at the ceiling, the viewer naturally lowers/leans back to
    // take it in; returns to standing height when looking level/down.
    var _wd = new THREE.Vector3();
    var eyeBase = 1.6;   // standing eye height (m); hold U + mouse wheel to stand taller / crouch
    var curFloorY = 0;   // #1169 Y of the floor the visitor is standing on (set by stairs)
    function eyeHeight() {
      camera.getWorldDirection(_wd);
      var up = Math.max(0, Math.min(1, (_wd.y - 0.2) / 0.7));
      return curFloorY + Math.max(0.35, eyeBase - up * 1.1);   // floor-aware; looking up leans the view
    }
    // --- Collision (#1169): walls block you; staircases are walkable ramps ---
    var _cray = new THREE.Raycaster(), _vo = new THREE.Vector3(), _vd = new THREE.Vector3();
    function moveBlocked(px, pz, dirx, dirz, dist) {
      if (!colliders.length) return false;
      _vo.set(px, curFloorY + 1.0, pz); _vd.set(dirx, 0, dirz);
      _cray.set(_vo, _vd); _cray.far = dist + 0.45;
      var h = _cray.intersectObjects(colliders, false);
      return h.length > 0 && h[0].distance < dist + 0.45;
    }
    function tryMove(o, dx, dz) {
      if (dx !== 0 && !moveBlocked(o.position.x, o.position.z, dx > 0 ? 1 : -1, 0, Math.abs(dx))) o.position.x += dx;
      if (dz !== 0 && !moveBlocked(o.position.x, o.position.z, 0, dz > 0 ? 1 : -1, Math.abs(dz))) o.position.z += dz;
    }
    function rampAt(x, z) {   // returns {y, x, z} clamped onto a staircase, or null
      for (var i = 0; i < stairRamps.length; i++) {
        var r = stairRamps[i];
        var t = ((x - r.ax) * r.ux + (z - r.az) * r.uz) / r.len;
        if (t < -0.05 || t > 1.05) continue;
        var perp = (x - r.ax) * (-r.uz) + (z - r.az) * r.ux;
        if (Math.abs(perp) > r.half) continue;
        var tc = Math.max(0, Math.min(1, t)), pc = Math.max(-r.half, Math.min(r.half, perp));
        return { y: r.ya + (r.yb - r.ya) * tc, x: r.ax + r.ux * (tc * r.len) - r.uz * pc, z: r.az + r.uz * (tc * r.len) + r.ux * pc };
      }
      return null;
    }
    function clampInRoom(o) {
      var m = 0.6;
      o.position.x = Math.max(BLD_minX + m, Math.min(BLD_maxX - m, o.position.x));
      o.position.z = Math.max(BLD_minZ + m, Math.min(BLD_maxZ - m, o.position.z));
      if (!PLAN_MODE) {   // auto-row: keep within current room's depth band
        var rm = roomAt(o.position.x, o.position.z);
        o.position.z = Math.max(rm.z_offset + m, Math.min(rm.z_offset + rm.d - m, o.position.z));
      }
      var rmp = rampAt(o.position.x, o.position.z);   // on a staircase: ride the slope, locked to its width
      if (rmp) { o.position.x = rmp.x; o.position.z = rmp.z; curFloorY = rmp.y; }
      // Floors change ONLY via stairs - never auto-drop the visitor onto a stacked room below (e.g. a basement).
      o.position.y += (eyeHeight() - o.position.y) * 0.3;   // smooth crouch/stand
    }
    renderer.domElement.addEventListener('wheel', function (e) {
      e.preventDefault();
      // #1186: the wheel always walks (forward/back). Figure selection moved to the
      // click-to-pick icon row (figurePicker), so figure mode no longer steals the wheel.
      if (keys['KeyU']) {
        // Hold U + wheel: stand taller (roll up) / crouch down (roll down).
        eyeBase = Math.max(0.6, Math.min(2.2, eyeBase + (e.deltaY < 0 ? 1 : -1) * 0.1));
        var o = controls.object; o.position.y = eyeHeight();
        var hh = document.getElementById('wtHeight');
        if (hh) { hh.textContent = '↕ ' + eyeBase.toFixed(2) + ' m'; hh.style.display = 'block'; clearTimeout(window._wtHT); window._wtHT = setTimeout(function () { hh.style.display = 'none'; }, 1200); }
        return;
      }
      controls.moveForward((e.deltaY < 0 ? 1 : -1) * 0.6);
      clampInRoom(controls.object);
    }, { passive: false });

    // Right-click releases pointer lock (frees the mouse). Listen on mousedown
    // (button 2) because the browser suppresses contextmenu while pointer-locked.
    renderer.domElement.addEventListener('contextmenu', function (e) { e.preventDefault(); });
    renderer.domElement.addEventListener('mousedown', function (e) {
      if (e.button !== 2) return;
      e.preventDefault();
      if (controls.isLocked) controls.unlock();   // right-click frees the mouse cursor
      var hb = document.getElementById('roomHelp');   // #1166 - right-click shows the help/controls menu
      if (hb) hb.style.display = 'block';
    });

    // Help / controls overlay toggle.
    var helpBox = document.getElementById('roomHelp');
    document.getElementById('roomHelpBtn').addEventListener('click', function (e) {
      e.stopPropagation();
      helpBox.style.display = (helpBox.style.display === 'block') ? 'none' : 'block';
    });

    // ---- Building minimap: top-down plan, tap a room to teleport into it ----
    function enterRoom(rm) {
      if (LAZY_STOPS) buildRoomStops(rm);   // #1217 build the target room's objects before teleporting in
      var c = roomWorld(rm, rm.x_offset + rm.w / 2, rm.z_offset + rm.d / 2);
      curFloorY = (rm.floor || 0) * FLOOR_H;   // #1169 land on the room's floor
      controls.object.position.set(c.x, curFloorY + 1.6, c.z);
      if (orbit) {
        camera.position.set(c.x, curFloorY + 1.6, c.z + Math.min(rm.w, rm.d) * 0.6 + 1);
        orbit.target.set(c.x, curFloorY + 1.3, c.z); orbit.update();
      }
      curRoom = rm; toggleMinimap(false);
      if (typeof setDefaultTourForRoom === 'function') setDefaultTourForRoom();   // default the tour selector to this room's tour
    }
    var miniFloor = null;   // which floor the minimap is showing
    function miniFloors() { var s = {}; ROOMS.forEach(function (r) { s[r.floor || 0] = 1; }); return Object.keys(s).map(Number).sort(function (a, b) { return a - b; }); }
    function miniFloorLabel(f) { return f === 0 ? '{{ __('Ground') }}' : (f < 0 ? ('{{ __('Basement') }}' + (f < -1 ? ' ' + (-f) : '')) : ('{{ __('Floor') }} ' + f)); }
    function buildMinimap() {
      var floors = miniFloors();
      var here = findRoomAtWorld(controls.object.position.x, controls.object.position.z, null);
      if (miniFloor === null || floors.indexOf(miniFloor) < 0) miniFloor = here ? (here.floor || 0) : (floors[0] || 0);
      var fr = ROOMS.filter(function (r) { return (r.floor || 0) === miniFloor; });
      var mnx = 1e9, mxx = -1e9, mnz = 1e9, mxz = -1e9;
      fr.forEach(function (rm) { [[rm.x_offset, rm.z_offset], [rm.x_offset + rm.w, rm.z_offset], [rm.x_offset, rm.z_offset + rm.d], [rm.x_offset + rm.w, rm.z_offset + rm.d]].forEach(function (c) { var w = roomWorld(rm, c[0], c[1]); if (w.x < mnx) mnx = w.x; if (w.x > mxx) mxx = w.x; if (w.z < mnz) mnz = w.z; if (w.z > mxz) mxz = w.z; }); });
      if (!isFinite(mnx)) { mnx = BLD_minX; mxx = BLD_maxX; mnz = BLD_minZ; mxz = BLD_maxZ; }
      var pad = 10, vw = 236, sx = (mxx - mnx) || 1, sz = (mxz - mnz) || 1;
      var sc = (vw - 2 * pad) / Math.max(sx, sz), vh = Math.round(sz * sc + 2 * pad);
      var P = function (x, z) { return ((x - mnx) * sc + pad) + ',' + ((z - mnz) * sc + pad); };
      var btns = floors.map(function (f) { return '<button type="button" class="btn btn-sm ' + (f === miniFloor ? 'btn-primary' : 'btn-outline-light') + ' py-0 px-1 me-1 mb-1 minifloor" data-f="' + f + '" style="font-size:10px">' + miniFloorLabel(f) + '</button>'; }).join('');
      var svg = '<div class="mb-1">' + btns + '</div><svg width="' + vw + '" height="' + vh + '" style="background:#11141a;border-radius:4px;display:block;">';
      fr.forEach(function (rm) {
        var i = ROOMS.indexOf(rm);
        var pts = [[rm.x_offset, rm.z_offset], [rm.x_offset + rm.w, rm.z_offset], [rm.x_offset + rm.w, rm.z_offset + rm.d], [rm.x_offset, rm.z_offset + rm.d]]
          .map(function (c) { var w = roomWorld(rm, c[0], c[1]); return P(w.x, w.z); }).join(' ');
        svg += '<polygon data-i="' + i + '" points="' + pts + '" fill="' + (rm === here ? '#0d6efd' : 'rgba(255,255,255,.16)') + '" stroke="#fff" stroke-width="1" style="cursor:pointer"/>';
        var cc = roomWorld(rm, rm.x_offset + rm.w / 2, rm.z_offset + rm.d / 2);
        svg += '<text x="' + ((cc.x - mnx) * sc + pad) + '" y="' + ((cc.z - mnz) * sc + pad + 3) + '" fill="#fff" font-size="9" text-anchor="middle" style="pointer-events:none">' + (rm.name || '').substring(0, 14) + '</text>';
      });
      svg += '</svg>';
      var el = document.getElementById('wtMiniSvg'); el.innerHTML = svg;
      el.querySelectorAll('polygon').forEach(function (p) { p.addEventListener('click', function () { enterRoom(ROOMS[+p.getAttribute('data-i')]); }); });
      el.querySelectorAll('.minifloor').forEach(function (b) { b.addEventListener('click', function (e) { e.stopPropagation(); miniFloor = +b.getAttribute('data-f'); buildMinimap(); }); });
    }
    function toggleMinimap(show) {
      var m = document.getElementById('wtMinimap');
      if (show === undefined) show = (m.style.display === 'none' || !m.style.display);
      if (show) buildMinimap();
      m.style.display = show ? 'block' : 'none';
    }
    document.getElementById('roomMapBtn').addEventListener('click', function (e) { e.stopPropagation(); toggleMinimap(); });
    document.getElementById('wtMiniClose').addEventListener('click', function (e) { e.stopPropagation(); toggleMinimap(false); });

    // ---- Live data overlay: tint rooms by conservation status + readout HUD ----
    var liveOn = false;
    function toggleLive(show) {
      liveOn = (show === undefined) ? !liveOn : show;
      roomTints.forEach(function (t) { t.visible = liveOn; });
      var p = document.getElementById('wtLive'); if (p) p.style.display = liveOn ? 'block' : 'none';
      if (liveOn) updateLive();
    }
    function fmtLive(lv) {
      if (!lv || lv.status === 'none' || !lv.readings) return '<div class="text-white-50">{{ __('No live readings yet.') }}</div>';
      var r = lv.readings, parts = [];
      if (r.lux) parts.push('{{ __('Light') }}: ' + Math.round(r.lux.value) + ' lux' + (lv.lux_target ? ' / ' + Math.round(lv.lux_target) : ''));
      if (r.temp_c) parts.push('{{ __('Temp') }}: ' + r.temp_c.value + ' C');
      if (r.humidity) parts.push('{{ __('Humidity') }}: ' + r.humidity.value + '%');
      if (r.visitors) parts.push('{{ __('Visitors') }}: ' + Math.round(r.visitors.value));
      var col = { ok: '#7bd88f', warn: '#ffd454', alert: '#ff8a8a' }[lv.status] || '#cccccc';
      var reasons = (lv.reasons && lv.reasons.length) ? '<div class="text-white-50 mt-1" style="font-size:11px">' + lv.reasons.join('<br>') + '</div>' : '';
      return '<div style="color:' + col + ';font-weight:bold;text-transform:uppercase">' + lv.status + '</div><div>' + parts.join('<br>') + '</div>' + reasons;
    }
    function updateLive() {
      if (!liveOn) return;
      var pos = controls.object.position, r = findRoomAtWorld(pos.x, pos.z, null) || curRoom, body = document.getElementById('wtLiveBody');
      if (body && r) body.innerHTML = '<div class="fw-bold mb-1">' + (r.name || '') + '</div>' + fmtLive(r.live);
    }
    document.getElementById('roomLiveBtn').addEventListener('click', function (e) { e.stopPropagation(); toggleLive(); });

    // Distance-cull far rooms (whole groups) in large buildings to save draw cost.
    var CULL2 = 52 * 52;
    function cullRooms() {
      var p = controls.object.position;
      if (LAZY) {
        buildNearShells();   // #1276 build a room's shell as the visitor nears it
        buildNearStops();    // #1217 then its objects
        disposeFarRooms();   // #1276 free rooms beyond the dispose radius (hysteresis)
      }
      for (var k in roomGroups) { var rg = roomGroups[k]; var dx = p.x - rg.cwx, dz = p.z - rg.cwz; rg.g.visible = (dx * dx + dz * dz) < CULL2; }
    }

    // Header reflects the room the visitor is currently standing in.
    var _lastRoomId = null, _nameEl = document.getElementById('wtSpaceName');
    var _bldBtn = document.getElementById('editBuilderBtn'), _bldTmpl = _bldBtn ? _bldBtn.getAttribute('data-tmpl') : null;
    // #1156: the 360/Matterport button follows you - it shows only in rooms that carry an embed URL.
    var _360Btn = document.getElementById('wt360Btn'), _360Ov = document.getElementById('wt360Overlay'),
      _360Frame = document.getElementById('wt360Frame'), _360Close = document.getElementById('wt360Close'), _360Url = null;
    function open360() {
      if (!_360Url || !_360Ov) return;
      try { if (controls && controls.unlock) controls.unlock(); } catch (e) {}
      _360Frame.src = _360Url; _360Ov.style.display = 'block';
    }
    function close360() { if (!_360Ov) return; _360Ov.style.display = 'none'; _360Frame.src = ''; }
    if (_360Btn) _360Btn.addEventListener('click', open360);
    if (_360Close) _360Close.addEventListener('click', close360);
    function updateRoomName() {
      var p = controls.object.position, r = findRoomAtWorld(p.x, p.z, null);
      if (r && r.id !== _lastRoomId) {
        _lastRoomId = r.id; if (_nameEl) _nameEl.textContent = r.name || '';
        // Edit-in-Builder follows you: it opens the builder for the room you're standing in.
        if (_bldBtn && _bldTmpl && r.slug) _bldBtn.setAttribute('href', _bldTmpl.replace('__SLUG__', r.slug));
        if (typeof setDefaultTourForRoom === 'function') setDefaultTourForRoom();   // play button defaults to this room's tour
        _360Url = (r.scan_embed && /^https?:\/\//i.test(r.scan_embed)) ? r.scan_embed : null;
        if (_360Btn) _360Btn.style.display = _360Url ? '' : 'none';
        if (!_360Url) close360();
      }
    }
    updateRoomName();
    // Build button: resolve the room you're standing in AT CLICK TIME (authoritative), so
    // pressing "Edit in Builder" always opens the current room's builder - even if you're in
    // a doorway/corridor when the per-frame room tracking last updated the link.
    if (_bldBtn && _bldTmpl) {
      _bldBtn.addEventListener('click', function (e) {
        try {
          var pp = controls.object.position, rr = findRoomAtWorld(pp.x, pp.z, null);
          if (rr && rr.slug) { e.preventDefault(); window.location.href = _bldTmpl.replace('__SLUG__', rr.slug); }
        } catch (err) {}
      });
    }

    // Movement loop
    var clock = new THREE.Clock();
    var vel = new THREE.Vector3();
    var _nameTick = 0;
    // heratio#1152 - VR locomotion: left thumbstick moves (headset-relative), right turns.
    function xrMove(dt) {
      var session = renderer.xr.getSession(); if (!session) return;
      var mx = 0, mz = 0, turn = 0;
      session.inputSources.forEach(function (src) {
        if (!src.gamepad) return; var ax = src.gamepad.axes || [];
        var x = (ax[2] !== undefined ? ax[2] : (ax[0] || 0)), y = (ax[3] !== undefined ? ax[3] : (ax[1] || 0));
        if (src.handedness === 'right') { turn += x; } else { mx += x; mz += y; }
      });
      if (Math.abs(mx) < 0.15) mx = 0; if (Math.abs(mz) < 0.15) mz = 0; if (Math.abs(turn) < 0.25) turn = 0;
      var o = controls.object;
      if (turn) o.rotation.y -= turn * dt * 1.6;
      if (mx || mz) {
        var cam = renderer.xr.getCamera(camera), dir = new THREE.Vector3(); cam.getWorldDirection(dir); dir.y = 0;
        if (dir.lengthSq() < 1e-4) return; dir.normalize();
        var right = new THREE.Vector3(dir.z, 0, -dir.x), sp = 2.5 * dt;
        o.position.x += (dir.x * (-mz) + right.x * mx) * sp;
        o.position.z += (dir.z * (-mz) + right.z * mx) * sp;
        following = false;
        o.position.x = Math.max(BLD_minX + 0.6, Math.min(BLD_maxX - 0.6, o.position.x));
        o.position.z = Math.max(BLD_minZ + 0.6, Math.min(BLD_maxZ - 0.6, o.position.z));
      }
    }
    function animate() {
      var dt = Math.min(0.05, clock.getDelta());
      if ((_nameTick = (_nameTick + 1) % 12) === 0) { updateRoomName(); cullRooms(); if (liveOn) updateLive(); }   // ~5x/sec
      if (renderer.xr.isPresenting) { xrMove(dt); if (window._wtPresenceFrame) window._wtPresenceFrame(dt); renderer.render(scene, camera); return; }
      if (fly) {
        fly.t += dt / fly.dur;
        var fk = Math.min(1, fly.t);
        var fe = fk * fk * (3 - 2 * fk);            // smoothstep
        var fo = controls.object;
        fo.position.lerpVectors(fly.from, fly.to, fe);
        fo.position.y = 1.6;
        if (orbit) {
          if (fly.targetFrom) orbit.target.lerpVectors(fly.targetFrom, fly.look, fe);
          orbit.update();
        } else if (fly.lookFrom) {
          camera.lookAt(new THREE.Vector3().lerpVectors(fly.lookFrom, fly.look, fe));   // turn the head gradually
        } else {
          camera.lookAt(fly.look);
        }
        if (fk >= 1) fly = null;
      } else if (orbit) {
        if (padDir.x || padDir.z) {   // touch pad: walk along the way you face; camera and look-at point move together
          following = false;
          var pc = camera.position, pfx = orbit.target.x - pc.x, pfz = orbit.target.z - pc.z, pl = Math.hypot(pfx, pfz) || 1;
          pfx /= pl; pfz /= pl;
          var pstep = 3.0 * dt, pb4x = pc.x, pb4z = pc.z;
          tryMove(camera, (pfx * padDir.z - pfz * padDir.x) * pstep, (pfz * padDir.z + pfx * padDir.x) * pstep);
          pc.x = Math.max(BLD_minX + 0.6, Math.min(BLD_maxX - 0.6, pc.x));
          pc.z = Math.max(BLD_minZ + 0.6, Math.min(BLD_maxZ - 0.6, pc.z));
          orbit.target.x += pc.x - pb4x; orbit.target.z += pc.z - pb4z;
        }
        orbit.update();
      } else if (controls.isLocked) {
        var speed = 4.0;
        vel.set(0, 0, 0);
        if (keys['KeyW'] || keys['ArrowUp']) vel.z += 1;
        if (keys['KeyS'] || keys['ArrowDown']) vel.z -= 1;
        if (keys['KeyA'] || keys['ArrowLeft']) vel.x -= 1;
        if (keys['KeyD'] || keys['ArrowRight']) vel.x += 1;
        if (vel.lengthSq() > 0) {
          following = false;                       // manual movement breaks docent-follow
          vel.normalize();
          var mo = controls.object, b4x = mo.position.x, b4z = mo.position.z;
          controls.moveRight(vel.x * speed * dt);
          controls.moveForward(vel.z * speed * dt);
          var ddx = mo.position.x - b4x, ddz = mo.position.z - b4z;   // walls block; resolve per-axis so you can slide
          mo.position.x = b4x; mo.position.z = b4z;
          tryMove(mo, ddx, ddz);
        }
        clampInRoom(controls.object);
      }
      if (window._wtPresenceFrame) window._wtPresenceFrame(dt);
      if (spotObjects.length) {   // #1174 proximity spotlight + surroundings dim
        var scp = controls.object.position, near = 1e9, act = null;
        for (var si = 0; si < spotObjects.length; si++) { var so = spotObjects[si], dd = Math.hypot(scp.x - so.x, scp.z - so.z) + Math.abs(scp.y - so.y) * 0.5; if (dd < near) { near = dd; act = so; } }
        var prox = Math.max(0, Math.min(1, (6.5 - near) / 6.5));
        for (var sj = 0; sj < spotObjects.length; sj++) {
          var s2 = spotObjects[sj];
          var base = s2.mode === 2 ? 2.2 : 0; var tgt = base + ((s2 === act) ? prox * 3.0 : 0);
          s2.light.intensity += (tgt - s2.light.intensity) * Math.min(1, dt * 5);
          if (s2.mat) {   // per-item glow: brighten the (unlit) picture so the spotlight is visible on it
            var gTgt = (s2.mode === 2) ? (1.55 + (s2 === act ? prox * 0.5 : 0)) : (1.0 + ((s2 === act) ? prox * 1.0 : 0));
            var nv = s2.mat.color.r + (gTgt - s2.mat.color.r) * Math.min(1, dt * 5);
            s2.mat.color.setRGB(nv, nv, nv);
          }
        }
        // Per-item lighting: the spotlight makes the OBJECT pop without darkening the whole room (gentle ambient dip only).
        hemiLight.intensity += ((hemiBase - prox * hemiBase * 0.22) - hemiLight.intensity) * Math.min(1, dt * 5);
      }
      if (typeof applyZoom === 'function') applyZoom(dt);   // #1163 smooth zoom
      updateAimPointer(dt);   // swap person<->hand pointer depending on whether you aim at an object
      if (sunDyn.intensity > 0) {   // #shadows: keep the sun's shadow frustum centred on the visitor so shadows stay sharp
        var scp = controls.object.position, st = SUN_TIMES[sunMode];
        if (st) { sunTarget.position.set(scp.x, 0, scp.z); sunDyn.position.set(scp.x + st.off[0], st.off[1], scp.z + st.off[2]); }
      }
      if (frontDoors.length) {   // #1171 doors swing/slide open as you approach, close as you leave
        var fcp = controls.object.position;
        for (var fi = 0; fi < frontDoors.length; fi++) {
          var fd = frontDoors[fi], fdist = Math.hypot(fcp.x - fd.x, fcp.z - fd.z);
          fd.open += ((fdist < 3.4 ? 1 : 0) - fd.open) * Math.min(1, dt * 4);
          for (var li = 0; li < fd.leaves.length; li++) {
            var lf = fd.leaves[li];
            if (fd.slide) lf.pivot.position.x = lf.hingeX - lf.sign * fd.open * lf.lw;   // slide into the wall
            else lf.pivot.rotation.y = lf.sign * (fd.flip || 1) * fd.open * 1.65;                          // swing on the hinge
          }
        }
      }
      renderer.render(scene, camera);
    }

    // ===== heratio#1150 - multi-user presence + live docent (HTTP polling) =====
    var PRESENCE_BEAT = '{{ route('exhibition-space.presence.beat', ['slug' => $space->slug]) }}';
    var PRESENCE_LEAVE = '{{ route('exhibition-space.presence.leave', ['slug' => $space->slug]) }}';
    var VISIT_EVENT = '{{ route('exhibition-space.visit-event', ['slug' => $space->slug]) }}';   // #1173
    var WT_CSRF = '{{ csrf_token() }}';
    var CAN_DOCENT = {{ ($canDocent ?? false) ? 'true' : 'false' }};
    var MY_TOKEN = sessionStorage.getItem('wt_token');
    if (!MY_TOKEN) { MY_TOKEN = 'p' + Math.random().toString(36).slice(2, 12); sessionStorage.setItem('wt_token', MY_TOKEN); }
    function wtHashHue(s) { var h = 0; for (var i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) % 360; return h; }
    var MY_COLOR = 'hsl(' + wtHashHue(MY_TOKEN) + ',70%,55%)';
    // #1192 a verified ticket holder is auto-identified by their RSVP name (overrides the
    // stored/anon default) so co-present attendees see each other by name in the live opening.
    var EVENT_NAME = @json(($eventCtx['attendee_name'] ?? null));
    var MY_NAME = EVENT_NAME || sessionStorage.getItem('wt_name') || (CAN_DOCENT ? '{{ __('Docent') }}' : '{{ __('Visitor') }}');
    var myTourActive = false, myFocus = 0, myDocentMsg = '';
    var following = false, followTarget = null, lastFocusSeen = 0;
    var avatars = {};   // token -> { grp, tx, tz, tyaw, role }

    function wtHueColor(hue) { var c = new THREE.Color(); c.setHSL((hue % 360) / 360, 0.7, 0.55); return c; }
    function stopByIo(ioId) { for (var i = 0; i < STOPS.length; i++) { if (STOPS[i].information_object_id === ioId) return STOPS[i]; } return null; }
    function makeAvatar(p) {
      var grp = new THREE.Group();
      var body = new THREE.Mesh(new THREE.CylinderGeometry(0.22, 0.3, 1.1, 12), new THREE.MeshStandardMaterial({ color: wtHueColor(wtHashHue(p.token || p.name || 'x')) }));
      body.position.y = 0.75; grp.add(body);
      var head = new THREE.Mesh(new THREE.SphereGeometry(0.22, 16, 12), new THREE.MeshStandardMaterial({ color: 0xf1d6b8 })); head.position.y = 1.5; grp.add(head);
      if (p.role === 'docent') { var ring = new THREE.Mesh(new THREE.TorusGeometry(0.3, 0.04, 8, 20), new THREE.MeshStandardMaterial({ color: 0xffd24a, emissive: 0x5a4600 })); ring.rotation.x = Math.PI / 2; ring.position.y = 2.0; grp.add(ring); }
      var lab = makeTextSprite((p.role === 'docent' ? '★ ' : '') + (p.name || 'Visitor'), 0.34); lab.position.y = 2.2; grp.add(lab);
      scene.add(grp); return grp;
    }
    function applyPeers(peers) {
      var seen = {};
      peers.forEach(function (p) {
        seen[p.token] = 1;
        var a = avatars[p.token];
        if (!a) { a = { grp: makeAvatar(p), role: p.role }; avatars[p.token] = a; a.grp.position.set(p.x || 0, 0, p.z || 0); }
        else if (a.role !== p.role) { scene.remove(a.grp); a.grp = makeAvatar(p); a.role = p.role; }   // role changed -> rebuild
        a.tx = (p.x != null ? p.x : a.grp.position.x); a.tz = (p.z != null ? p.z : a.grp.position.z); a.tyaw = (p.yaw != null ? p.yaw : 0);
      });
      Object.keys(avatars).forEach(function (t) { if (!seen[t]) { scene.remove(avatars[t].grp); delete avatars[t]; } });
      var total = peers.length + 1;
      var cnt = document.getElementById('wtPeopleCount'); if (cnt) cnt.textContent = total;
      var hn = document.getElementById('wtHereNowN'); if (hn) hn.textContent = total;
      var hl = document.getElementById('wtHereNowLbl'); if (hl) hl.textContent = (total === 1 ? '{{ __('you are alone here') }}' : '{{ __('here now') }}');
      var list = document.getElementById('wtPeopleList');
      if (list) { var html = '<div>• {{ __('You') }}' + (CAN_DOCENT && myTourActive ? ' ★' : '') + '</div>'; peers.forEach(function (p) { html += '<div>• ' + (p.role === 'docent' ? '★ ' : '') + (p.name || 'Visitor').replace(/[<>&]/g, '') + '</div>'; }); list.innerHTML = html; }
    }
    function applyTour(tour) {
      var banner = document.getElementById('wtDocentBanner'), followBtn = document.getElementById('wtFollowBtn');
      var theirTour = tour && tour.docent_token !== MY_TOKEN;
      if (theirTour) {
        if (followBtn) followBtn.style.display = 'block';
        followTarget = (following && tour.x != null) ? { x: tour.x, z: tour.z } : null;
        if (following && tour.focus_object_id && tour.focus_object_id !== lastFocusSeen) { lastFocusSeen = tour.focus_object_id; var st = stopByIo(tour.focus_object_id); if (st) flyTo(st); }
        if (banner) { banner.textContent = (following ? '{{ __('Following') }} ' : '{{ __('Guided tour live:') }} ') + (tour.docent_name || 'Docent') + (tour.msg ? (' - ' + tour.msg) : ''); banner.style.display = 'block'; }
      } else {
        if (followBtn) followBtn.style.display = 'none';
        following = false; followTarget = null;
        if (banner) banner.style.display = 'none';
      }
      if (CAN_DOCENT && myTourActive && banner) { banner.textContent = '{{ __('You are leading a tour') }}' + (myDocentMsg ? (' - ' + myDocentMsg) : ''); banner.style.display = 'block'; }
    }
    function wtBeat() {
      var pos = controls.object.position, rm = findRoomAtWorld(pos.x, pos.z, null);
      var dir = new THREE.Vector3(); camera.getWorldDirection(dir);
      var device = (renderer.xr && renderer.xr.isPresenting) ? 'vr' : (isTouch ? 'mobile' : 'desktop');
      var payload = { token: MY_TOKEN, name: MY_NAME, color: MY_COLOR, role: (CAN_DOCENT && myTourActive ? 'docent' : 'visitor'),
        room_id: (rm ? rm.id : null), x: pos.x, y: pos.y, z: pos.z, yaw: Math.atan2(dir.x, dir.z), device: device,
        tour_active: (myTourActive ? 1 : 0), focus_object_id: myFocus, docent_msg: myDocentMsg,
        cur_object: (panelOpen && currentStop ? currentStop.information_object_id : null) };   // #1187 per-object dwell
      fetch(PRESENCE_BEAT, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': WT_CSRF, 'Accept': 'application/json' }, body: JSON.stringify(payload) })
        .then(function (r) { return r.json(); }).then(function (d) { if (d && d.ok) { applyPeers(d.peers || []); applyTour(d.tour || null); } }).catch(function () {});
    }
    window._wtPresenceFrame = function (dt) {
      var k = Math.min(1, dt * 8);
      Object.keys(avatars).forEach(function (t) {
        var a = avatars[t]; if (a.tx == null) return;
        a.grp.position.x += (a.tx - a.grp.position.x) * k; a.grp.position.z += (a.tz - a.grp.position.z) * k;
        var d = a.tyaw - a.grp.rotation.y; while (d > Math.PI) d -= 2 * Math.PI; while (d < -Math.PI) d += 2 * Math.PI; a.grp.rotation.y += d * k;
      });
      if (following && followTarget) { var o = controls.object; o.position.x += (followTarget.x - o.position.x) * Math.min(1, dt * 2); o.position.z += (followTarget.z - o.position.z) * Math.min(1, dt * 2); }
    };
    // UI wiring
    (function () {
      var pBtn = document.getElementById('wtPeopleBtn'), panel = document.getElementById('wtPeople');
      if (pBtn) pBtn.addEventListener('click', function (e) { e.stopPropagation(); panel.style.display = (panel.style.display === 'block' ? 'none' : 'block'); });
      var hereNow = document.getElementById('wtHereNow');   // the always-visible pill opens the same panel
      if (hereNow && panel) hereNow.addEventListener('click', function (e) { e.stopPropagation(); panel.style.display = (panel.style.display === 'block' ? 'none' : 'block'); });
      var pc = document.getElementById('wtPeopleClose'); if (pc) pc.addEventListener('click', function () { panel.style.display = 'none'; });
      var ni = document.getElementById('wtNameInput'); if (ni) { ni.value = MY_NAME; ni.addEventListener('change', function () { MY_NAME = (this.value || '').slice(0, 40) || 'Visitor'; sessionStorage.setItem('wt_name', MY_NAME); wtBeat(); }); }
      var fb = document.getElementById('wtFollowBtn'); if (fb) fb.addEventListener('click', function () { following = !following; fb.classList.toggle('btn-warning', !following); fb.classList.toggle('btn-secondary', following); fb.innerHTML = following ? '<i class="fas fa-xmark me-1"></i>{{ __('Stop following') }}' : '<i class="fas fa-shoe-prints me-1"></i>{{ __('Follow the docent') }}'; });
      var tb = document.getElementById('wtTourBtn'), dm = document.getElementById('wtDocentMsg');
      if (tb) tb.addEventListener('click', function () { myTourActive = !myTourActive; if (!myTourActive) { myFocus = 0; myDocentMsg = ''; if (dm) dm.value = ''; } tb.classList.toggle('btn-success', !myTourActive); tb.classList.toggle('btn-danger', myTourActive); tb.innerHTML = myTourActive ? '<i class="fas fa-stop me-1"></i>{{ __('Stop tour') }}' : '<i class="fas fa-chalkboard-user me-1"></i>{{ __('Start guided tour') }}'; if (dm) dm.style.display = myTourActive ? 'block' : 'none'; wtBeat(); });
      if (dm) dm.addEventListener('input', function () { myDocentMsg = (this.value || '').slice(0, 200); });
    })();
    setInterval(wtBeat, 450); wtBeat();
    window.addEventListener('pagehide', function () { try { var fd = new FormData(); fd.append('_token', WT_CSRF); fd.append('token', MY_TOKEN); navigator.sendBeacon(PRESENCE_LEAVE, fd); } catch (e) {} });

    // ===== heratio#1163/#1164/#1165 - zoom, torch, wall graffiti =====
    // #1163 Zoom: Z toggles a telephoto FOV so you can inspect detail from where you stand.
    var BASE_FOV = camera.fov, zoomOn = false;
    function toggleZoom() { zoomOn = !zoomOn; }
    function applyZoom(dt) {
      var target = zoomOn ? 26 : BASE_FOV, f = camera.fov + (target - camera.fov) * Math.min(1, dt * 8);
      if (Math.abs(f - camera.fov) > 0.01) { camera.fov = f; camera.updateProjectionMatrix(); }
    }
    // #1164 Torch: F toggles a headlamp spotlight for dark corners.
    var torch = new THREE.SpotLight(0xfff3da, 0, 22, Math.PI / 5, 0.4, 1.2);
    torch.position.set(0, 0, 0); camera.add(torch);
    torch.target.position.set(0, 0, -1); camera.add(torch.target);
    if (!scene.children.includes(camera)) scene.add(camera);   // ensure camera (with torch) is in the graph
    function toggleTorch() { torch.intensity = torch.intensity > 0 ? 0 : 2.4; }
    function torchBtnState() { var tb = document.getElementById('wtTorchBtn'); if (tb) { tb.classList.toggle('btn-warning', torch.intensity > 0); tb.classList.toggle('btn-dark', torch.intensity === 0); } }
    // #night Night mode: walk the gallery after dark with the flashlight. The room drops to a dim
    // moonlit ambient (fairly dark, not pitch black - you can still read shapes) and the torch comes
    // on. We lower hemiBase (the proximity-dim target the animate loop lerps toward) so the dim level
    // sticks even in rooms with spotlit objects. Toggling off restores the previous lighting + torch.
    var nightMode = false, nightSaved = null;
    function setNight(on) {
      nightMode = !!on;
      var b = document.getElementById('wtNightBtn');
      if (on && !nightSaved) {
        nightSaved = { base: hemiBase, hcol: hemiLight.color.getHex(), dir: dir.intensity, bg: scene.background.getHex() };
        if (sunMode) setSun(0);                         // no daylight at night
        hemiBase = 0.13;                                // proximity lerp now targets this dim level
        hemiLight.intensity = hemiBase;
        hemiLight.color.setHex(0x9aa6c4);               // cool moonlight tint
        dir.intensity = 0.05;
        scene.background = new THREE.Color(0x05070d);   // near-black, faint blue
        if (torch.intensity === 0) { toggleTorch(); torchBtnState(); }
        if (b) { b.classList.add('btn-primary'); b.classList.remove('btn-dark'); }
      } else if (!on && nightSaved) {
        hemiBase = nightSaved.base; hemiLight.intensity = hemiBase;
        hemiLight.color.setHex(nightSaved.hcol);
        dir.intensity = nightSaved.dir;
        scene.background = new THREE.Color(nightSaved.bg);
        if (torch.intensity > 0) { toggleTorch(); torchBtnState(); }
        if (b) { b.classList.remove('btn-primary'); b.classList.add('btn-dark'); }
        nightSaved = null;
      }
    }
    var nBtn = document.getElementById('wtNightBtn');
    if (nBtn) nBtn.addEventListener('click', function (e) { e.stopPropagation(); setNight(!nightMode); });
    // #1165 Wall graffiti / annotations.
    var ANNOTATIONS = @json($annotations ?? []);
    var ANNOT_URL = '{{ route('exhibition-space.annotation', ['slug' => $space->slug]) }}';
    var ANNOT_DEL_URL = '{{ route('exhibition-space.annotation.delete', ['slug' => $space->slug, 'id' => '__ID__']) }}';
    var WT_AUTH = {{ auth()->check() ? 'true' : 'false' }};   // logged-in users persist graffiti to the DB; guests keep it client-side for the session only
    var WT_GRAFFITI_SS_KEY = 'wt_graffiti_{{ $space->slug }}';
    function loadSessionGraffiti() { try { return JSON.parse(sessionStorage.getItem(WT_GRAFFITI_SS_KEY) || '[]'); } catch (e) { return []; } }
    function saveSessionGraffiti(list) { try { sessionStorage.setItem(WT_GRAFFITI_SS_KEY, JSON.stringify(list)); } catch (e) {} }
    var graffitiSprites = [];
    function makeGraffitiTex(text, color) {
      var cv = document.createElement('canvas'), cx = cv.getContext('2d');
      cx.font = 'bold 64px "Comic Sans MS", "Marker Felt", cursive';
      var w = Math.min(1400, cx.measureText(text).width + 60);
      cv.width = w; cv.height = 110;
      cx.font = 'bold 64px "Comic Sans MS", "Marker Felt", cursive';
      cx.lineWidth = 7; cx.strokeStyle = 'rgba(0,0,0,.55)'; cx.textBaseline = 'middle';
      cx.fillStyle = color || '#e23b3b';
      cx.strokeText(text, 18, 58); cx.fillText(text, 18, 58);
      var tx = new THREE.CanvasTexture(cv); tx.minFilter = THREE.LinearFilter; tx.needsUpdate = true;
      return { tex: tx, w: w };
    }
    function addGraffiti(a) {
      var g = makeGraffitiTex(a.text, a.color), sw = g.w / 110 * 0.9, obj;
      if (a.yaw !== null && a.yaw !== undefined) {
        // Pinned flat to the wall it was tagged on (yaw = the wall's facing).
        obj = new THREE.Mesh(new THREE.PlaneGeometry(sw, 0.9), new THREE.MeshBasicMaterial({ map: g.tex, transparent: true, depthWrite: false, side: THREE.DoubleSide }));
        obj.rotation.y = a.yaw;
      } else {
        obj = new THREE.Sprite(new THREE.SpriteMaterial({ map: g.tex, transparent: true, depthWrite: false }));
        obj.scale.set(sw, 0.9, 1);
      }
      obj.position.set(a.x, a.y, a.z);
      obj.userData.graffiti = true; obj.userData.graffitiId = a.id || null; obj.userData.graffitiSid = a.sid || null; scene.add(obj);
      graffitiSprites.push(obj); return obj;
    }
    (ANNOTATIONS || []).forEach(addGraffiti);   // render existing (persisted) graffiti
    loadSessionGraffiti().forEach(addGraffiti);  // render this browser-session's own graffiti (guests)
    function placeGraffiti(e) {
      var ndc;
      if (orbit) { var r = renderer.domElement.getBoundingClientRect(); ndc = { x: ((e.clientX - r.left) / r.width) * 2 - 1, y: -((e.clientY - r.top) / r.height) * 2 + 1 }; }
      else { if (!controls.isLocked) { setAnnotate(false); return; } ndc = { x: 0, y: 0 }; }
      ray.setFromCamera(ndc, camera);
      // In graffiti mode, clicking an existing tag deletes it.
      var gh = ray.intersectObjects(graffitiSprites, false);
      if (gh.length) {
        var sp = gh[0].object;
        if (window.confirm('{{ __('Delete this graffiti?') }}')) {
          if (sp.userData.graffitiId) { fetch(ANNOT_DEL_URL.replace('__ID__', sp.userData.graffitiId), { method: 'POST', headers: { 'X-CSRF-TOKEN': WT_CSRF, 'Accept': 'application/json' } }).catch(function () {}); }
          else if (sp.userData.graffitiSid) { saveSessionGraffiti(loadSessionGraffiti().filter(function (a) { return a.sid !== sp.userData.graffitiSid; })); }
          scene.remove(sp); var gi = graffitiSprites.indexOf(sp); if (gi >= 0) graffitiSprites.splice(gi, 1);
        }
        setAnnotate(false); return;
      }
      var hits = ray.intersectObjects(scene.children, true).filter(function (h) { return !(h.object.userData && h.object.userData.graffiti) && h.distance > 0.4; });
      if (!hits.length) { setAnnotate(false); return; }
      var hit = hits[0], p = hit.point, txt = window.prompt('{{ __('Graffiti text (leave blank to cancel):') }}', '');
      if (!txt) { setAnnotate(false); return; }
      // Pin flat to the surface clicked: take its face normal (pointed toward the camera) as the yaw,
      // and nudge the tag just off the wall so it sits on the surface.
      var yaw = null;
      if (hit.face && hit.object && hit.object.matrixWorld) {
        var nrm = hit.face.normal.clone().transformDirection(hit.object.matrixWorld);
        var toCam = camera.getWorldPosition(new THREE.Vector3()).sub(p);
        if (nrm.dot(toCam) < 0) nrm.negate();
        yaw = Math.atan2(nrm.x, nrm.z);
        p = p.clone().add(nrm.multiplyScalar(0.03));
      }
      var rm = findRoomAtWorld(p.x, p.z, null);
      var a = { x: p.x, y: p.y, z: p.z, text: txt.slice(0, 160), room_id: (rm ? rm.id : null), color: '#e23b3b',
        author: (typeof MY_NAME !== 'undefined' ? MY_NAME : ''), yaw: yaw };
      if (!WT_AUTH) {
        // Guest: keep graffiti client-side for this browser session only - no DB write.
        a.sid = 's' + MY_TOKEN + '_' + graffitiSprites.length + '_' + txt.length;
        addGraffiti(a);
        var ss = loadSessionGraffiti(); ss.push(a); saveSessionGraffiti(ss);
        setAnnotate(false); return;
      }
      var newSp = addGraffiti(a);
      var body = 'text=' + encodeURIComponent(a.text) + '&x=' + a.x + '&y=' + a.y + '&z=' + a.z + '&room_id=' + (a.room_id || '') + '&color=' + encodeURIComponent(a.color) + '&author=' + encodeURIComponent(a.author) + (yaw !== null ? '&yaw=' + yaw : '') + '&_token=' + encodeURIComponent(WT_CSRF);
      fetch(ANNOT_URL, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': WT_CSRF, 'Accept': 'application/json' }, body: body })
        .then(function (r) { return r.json(); }).then(function (d) { if (d && d.annotation && d.annotation.id) newSp.userData.graffitiId = d.annotation.id; }).catch(function () {});
      setAnnotate(false);
    }
    function setAnnotate(on) {
      window.__annotateMode = on;
      var b = document.getElementById('wtGraffitiBtn'); if (b) { b.classList.toggle('btn-danger', on); b.classList.toggle('btn-dark', !on); }
      var ch = document.getElementById('roomCrosshair'); if (ch && on && controls.isLocked) ch.style.display = 'block';
    }
    var gBtn = document.getElementById('wtGraffitiBtn');
    if (gBtn) gBtn.addEventListener('click', function (e) { e.stopPropagation(); setAnnotate(!window.__annotateMode); });
    var tBtn = document.getElementById('wtTorchBtn');
    if (tBtn) tBtn.addEventListener('click', function (e) { e.stopPropagation(); toggleTorch(); tBtn.classList.toggle('btn-warning', torch.intensity > 0); tBtn.classList.toggle('btn-dark', torch.intensity === 0); });

    // ---- Figure tool: pointer becomes a person, wheel cycles man/woman, click drops a billboard figure ----
    var FIG_KINDS = ['man', 'woman', 'man-walking', 'woman-walking', 'stick', 'dog', 'mouse', 'chicken'], figIdx = 0;
    // #1186 per-kind real-world height (m) + sprite aspect (width/height): people are tall+narrow
    // (drawn on a 128x256 canvas), animals/walkers use the square emoji canvas, sized to life.
    var FIG_HEIGHTS = { man: 1.75, woman: 1.75, 'man-walking': 0.85, 'woman-walking': 0.85, stick: 1.75, dog: 0.7, mouse: 0.2, chicken: 0.5 };
    var FIG_ASPECT = { man: 0.5, woman: 0.5, stick: 0.5, 'man-walking': 1, 'woman-walking': 1, dog: 1, mouse: 1, chicken: 1 };
    var FIG_LABELS = { man: 'Man', woman: 'Woman', 'man-walking': 'Man walking', 'woman-walking': 'Woman walking', stick: 'Stick figure', dog: 'Dog', mouse: 'Mouse', chicken: 'Chicken' };
    function updateFigurePointer() {
      var ov = document.getElementById('figurePointer'); if (ov) ov.src = personCanvas(FIG_KINDS[figIdx]).toDataURL();
      highlightFigurePicker();
    }
    // #1186 click-to-pick icon row: one button per figure (thumbnail = the actual pointer art).
    function buildFigurePicker() {
      var box = document.getElementById('figurePicker'); if (!box || box.childElementCount) { return; }
      box.style.display = 'flex';   // it's toggled by setFigureMode; flex keeps the row layout
      box.style.display = 'none';
      FIG_KINDS.forEach(function (kind, i) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.title = FIG_LABELS[kind] || kind;
        btn.setAttribute('data-fig', String(i));
        btn.style.cssText = 'width:38px;height:38px;padding:2px;border-radius:6px;border:2px solid transparent;background:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;';
        var img = document.createElement('img');
        img.src = personCanvas(kind).toDataURL();
        img.alt = FIG_LABELS[kind] || kind;
        img.style.cssText = 'max-width:100%;max-height:100%;object-fit:contain;';
        btn.appendChild(img);
        btn.addEventListener('click', function (e) { e.stopPropagation(); figIdx = i; updateFigurePointer(); });
        box.appendChild(btn);
      });
    }
    function highlightFigurePicker() {
      var box = document.getElementById('figurePicker'); if (!box) { return; }
      Array.prototype.forEach.call(box.children, function (b) {
        b.style.borderColor = (String(figIdx) === b.getAttribute('data-fig')) ? '#ffc107' : 'transparent';
      });
    }
    function setFigureMode(on) {
      window.__figureMode = on;
      buildFigurePicker();
      var b = document.getElementById('wtFigureBtn'); if (b) { b.classList.toggle('btn-warning', on); b.classList.toggle('btn-dark', !on); }
      var ov = document.getElementById('figurePointer'); if (ov) ov.style.display = on ? 'block' : 'none';
      var hint = document.getElementById('figureHint'); if (hint) hint.style.display = on ? 'block' : 'none';
      var pick = document.getElementById('figurePicker'); if (pick) pick.style.display = on ? 'flex' : 'none';
      var ch = document.getElementById('roomCrosshair'); if (ch && on) ch.style.display = 'none';
      if (on) updateFigurePointer();
    }
    function placeFigure(e) {
      var ndc = { x: 0, y: 0 };
      if (orbit) { var r = renderer.domElement.getBoundingClientRect(); ndc = { x: ((e.clientX - r.left) / r.width) * 2 - 1, y: -((e.clientY - r.top) / r.height) * 2 + 1 }; }
      else if (!controls.isLocked) { return; }
      ray.setFromCamera(ndc, camera);
      var hits = ray.intersectObjects(scene.children, true).filter(function (h) { return h.distance > 0.5; });
      if (!hits.length) { return; }
      var p = hits[0].point, kind = FIG_KINDS[figIdx], pth = FIG_HEIGHTS[kind] || 1.75, ptw = pth * (FIG_ASPECT[kind] || 0.5);
      var grp = new THREE.Group();
      var psp = new THREE.Sprite(new THREE.SpriteMaterial({ map: personTexture(kind), transparent: true, depthWrite: true }));
      psp.scale.set(ptw, pth, 1); psp.position.y = pth / 2; grp.add(psp);
      grp.position.set(p.x, p.y, p.z); grp.userData.figure = true;
      scene.add(grp);
    }
    var figBtn = document.getElementById('wtFigureBtn');
    if (figBtn) figBtn.addEventListener('click', function (e) { e.stopPropagation(); setFigureMode(!window.__figureMode); });

    // Pointer styles: person (figure tool) / pointer-hand (over a clickable object) / circle (annotate).
    // Aiming the centre ray at an object swaps the person away for a plain hand so you can interact with it.
    var aimingObject = false, _aimAcc = 0;
    function updateAimPointer(dt) {
      if (orbit || !controls.isLocked) { aimingObject = false; var op0 = document.getElementById('objectPointer'); if (op0) op0.style.display = 'none'; return; }
      _aimAcc += dt; if (_aimAcc < 0.12) return; _aimAcc = 0;
      ray.setFromCamera({ x: 0, y: 0 }, camera);
      var hits = ray.intersectObjects(pickables, true), onObj = false;
      if (hits.length) { var o = hits[0].object; while (o && !o.userData.stop && !o.userData.action) o = o.parent; onObj = !!(o && (o.userData.stop || o.userData.action)); }
      aimingObject = onObj;
      var op = document.getElementById('objectPointer'), fp = document.getElementById('figurePointer');
      if (op) op.style.display = onObj ? 'block' : 'none';
      if (fp) fp.style.display = (window.__figureMode && !onObj) ? 'block' : 'none';   // person hides over an object
    }
    var sunBtn = document.getElementById('wtSunBtn');
    if (sunBtn) sunBtn.addEventListener('click', function (e) { e.stopPropagation(); setSun(sunMode + 1); });

    // Fullscreen the 3D viewer (resizes the renderer to fill the screen).
    (function () {
      var fb = document.getElementById('wtFsBtn'); if (!fb) return;
      var icon = fb.querySelector('i');
      function fsEl() { return document.fullscreenElement || document.webkitFullscreenElement || null; }
      function resize() { var w = room.clientWidth, h = room.clientHeight; if (renderer) renderer.setSize(w, h); if (camera) { camera.aspect = w / h; camera.updateProjectionMatrix(); } }
      function sync() {
        var on = !!fsEl();
        if (icon) icon.className = on ? 'fas fa-compress' : 'fas fa-expand';
        room.style.height = on ? '100vh' : '70vh';
        setTimeout(resize, 120);
      }
      fb.addEventListener('click', function (e) {
        e.stopPropagation();
        if (fsEl()) { (document.exitFullscreen || document.webkitExitFullscreen).call(document); }
        else { var rq = room.requestFullscreen || room.webkitRequestFullscreen; if (rq) rq.call(room); }
      });
      document.addEventListener('fullscreenchange', sync);
      document.addEventListener('webkitfullscreenchange', sync);
    })();

    // ===== authored audio guided tours (guide flies you around + narrates) =====
    var TOURS = @json($guidedTour ?? []);
    var tourState = { i: 0, playing: false, timer: null, stops: [] };
    var tourPlayBtn = document.getElementById('wtTourPlayBtn');
    var tourSelEl = document.getElementById('wtTourSel'), tourPick = document.getElementById('wtTourPick');
    if (tourPlayBtn && TOURS.length) tourPlayBtn.style.display = 'block';
    if (tourSelEl && TOURS.length) {
      TOURS.forEach(function (t, i) { var o = document.createElement('option'); o.value = i; o.textContent = t.name || ('Tour ' + (i + 1)); tourSelEl.appendChild(o); });
      if (TOURS.length > 1 && tourPick) tourPick.style.display = 'block';   // only show the picker when there is a choice
    }
    // Default the tour to the room you're standing in (tours are building-wide):
    // the first tour that has a stop in the current room. -1 if none.
    function tourIndexForRoom(roomId) {
      if (roomId == null) return -1;
      for (var ti = 0; ti < TOURS.length; ti++) {
        var st = TOURS[ti].stops || [];
        for (var si = 0; si < st.length; si++) {
          var sp = stopByIo(st[si].io_id);
          if (sp && sp._room && sp._room.id === roomId) return ti;
        }
      }
      return -1;
    }
    function currentRoomId() {
      try { var p = controls.object.position; var r = findRoomAtWorld(p.x, p.z, null); return r ? r.id : (curRoom && curRoom.id); }
      catch (e) { return curRoom && curRoom.id; }
    }
    function setDefaultTourForRoom() {
      // Guard: this can be called from updateRoomName() during init, BEFORE the
      // tour vars below are assigned (var hoisting -> undefined), so bail safely.
      if (typeof TOURS === 'undefined' || !TOURS || !TOURS.length || !tourSelEl) return;
      if (typeof tourState !== 'undefined' && tourState.playing) return;
      var ri = tourIndexForRoom(currentRoomId());
      if (ri >= 0) tourSelEl.value = ri;
    }
    function tourBanner(txt) { var b = document.getElementById('wtTourBanner'), t = document.getElementById('wtTourText'); if (t) t.textContent = txt; if (b) b.style.display = 'block'; }
    function updateTourBtn() { if (!tourPlayBtn) return; tourPlayBtn.innerHTML = tourState.playing ? '<i class="fas fa-pause"></i>' : '<i class="fas fa-play"></i>'; tourPlayBtn.classList.toggle('btn-warning', tourState.playing); tourPlayBtn.classList.toggle('btn-success', !tourState.playing); }
    function tourGoto(i) {
      clearTimeout(tourState.timer);   // cancel any pending auto-advance (manual Next/Prev or re-entry)
      stopNarrate(); stopTourAudio();
      if (i < 0) i = 0;
      var arr = tourState.stops;
      if (i >= arr.length) { tourStop(); return; }
      tourState.i = i; var s = arr[i], st = stopByIo(s.io_id);
      tourBanner((i + 1) + '/' + arr.length + '   ' + (st ? st.title : '') + (s.narration ? ('   -   ' + s.narration) : ''));
      if (st) flyTo(st);
      // Mobile auto-advances (walking is hard on touch). On PC the visitor steers:
      // they can walk around each object (Walk button -> pointer lock + WASD) and
      // press Next / Space when ready, so the tour never flies them away mid-look.
      var advance = function () {
        if (!tourState.playing) return;
        clearTimeout(tourState.timer);
        if (isTouch) {
          tourState.timer = setTimeout(function () { tourGoto(i + 1); }, Math.max(2, (s.dwell || 6)) * 1000);
        }
      };
      if (s.audio) { playStopAudio(s.audio, advance); }
      else if (s.narration) { speakText((st ? st.title + '. ' : '') + s.narration, advance); }
      else { fetch('/exhibition-space/object/' + s.io_id + '/describe', { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) { speakText((st ? st.title + '. ' : '') + ((d && d.description) || ''), advance); }).catch(advance); }
    }
    // Pre-recorded narration clip for a stop (curator-uploaded). Falls back to the
    // advance callback if the file can't load, so the tour never stalls.
    var tourAudioEl = null;
    function stopTourAudio() { if (tourAudioEl) { try { tourAudioEl.pause(); } catch (e) {} tourAudioEl = null; } }
    function playStopAudio(url, onDone) {
      stopTourAudio();
      stopNarrate();
      claimVoice();
      try {
        tourAudioEl = new Audio(url);
        tourAudioEl.onended = onDone;
        tourAudioEl.onerror = onDone;
        var p = tourAudioEl.play();
        if (p && p.catch) p.catch(function () { onDone(); });
      } catch (e) { onDone(); }
    }
    var tourQuick = document.getElementById('wtTourQuick'), tourQuickSel = document.getElementById('wtTourQuickSel');
    function quickShow(on) { if (tourQuick && TOURS.length) tourQuick.style.display = on ? 'block' : 'none'; }
    function tourPlay(forceIdx) {
      if (!TOURS.length) return;
      var rid = currentRoomId();
      var idx;
      if (typeof forceIdx === 'number') {
        idx = forceIdx;
      } else {
        // No explicit pick (the play button): default to a tour for the room you
        // are standing in, falling back to the selector / first tour.
        var ri = tourIndexForRoom(rid);
        idx = ri >= 0 ? ri : (tourSelEl ? (+tourSelEl.value || 0) : 0);
      }
      if (tourSelEl) tourSelEl.value = idx;
      tourState.stops = (TOURS[idx] && TOURS[idx].stops) || [];
      if (!tourState.stops.length) return;
      // Starting a tour from the ribbon button: drop the "Click to enter" blocker
      // so the tour is visible (it flies the camera without needing pointer lock;
      // the Walk button locks for free-roam when wanted).
      if (blocker) blocker.style.display = 'none';
      if (cross) cross.style.display = 'none';
      // Start at the first stop that is IN the current room, so it begins where
      // you're standing (explicit picks / mobile launcher start at the beginning).
      var startI = 0;
      if (typeof forceIdx !== 'number' && rid != null) {
        for (var k = 0; k < tourState.stops.length; k++) {
          var sp = stopByIo(tourState.stops[k].io_id);
          if (sp && sp._room && sp._room.id === rid) { startI = k; break; }
        }
      }
      quickShow(false);
      tourState.playing = true; tourState.i = startI; updateTourBtn(); tourGoto(startI);
    }
    function tourPause() { tourState.playing = false; clearTimeout(tourState.timer); stopNarrate(); stopTourAudio(); updateTourBtn(); }
    function tourStop() { tourState.playing = false; tourState.i = 0; clearTimeout(tourState.timer); stopNarrate(); stopTourAudio(); var b = document.getElementById('wtTourBanner'); if (b) b.style.display = 'none'; updateTourBtn(); quickShow(true); }
    if (tourPlayBtn) tourPlayBtn.addEventListener('click', function (e) { e.stopPropagation(); tourState.playing ? tourPause() : tourPlay(); });
    var tourStopBtn = document.getElementById('wtTourStopBtn'); if (tourStopBtn) tourStopBtn.addEventListener('click', function (e) { e.stopPropagation(); tourStop(); });
    // PC tour controls: Prev/Next steer the tour; Walk engages pointer-lock so the
    // visitor can roam around the current object (then Space/Next to continue).
    // Next/Prev show on ALL devices so a visitor can continue the tour manually
    // (mobile also auto-advances, but TTS end-events are unreliable there, so the
    // buttons let them keep going if it stalls). Walk is desktop-only (touch can't
    // pointer-lock).
    var tourNextBtn = document.getElementById('wtTourNextBtn'),
        tourPrevBtn = document.getElementById('wtTourPrevBtn'),
        tourWalkBtn = document.getElementById('wtTourWalkBtn');
    [tourNextBtn, tourPrevBtn].forEach(function (b) { if (b) b.style.display = ''; });
    if (tourWalkBtn) tourWalkBtn.style.display = isTouch ? 'none' : '';
    if (tourNextBtn) tourNextBtn.addEventListener('click', function (e) { e.stopPropagation(); if (tourState.playing) tourGoto(tourState.i + 1); });
    if (tourPrevBtn) tourPrevBtn.addEventListener('click', function (e) { e.stopPropagation(); if (tourState.playing) tourGoto(Math.max(0, tourState.i - 1)); });
    if (tourWalkBtn) tourWalkBtn.addEventListener('click', function (e) { e.stopPropagation(); try { if (controls && controls.lock) controls.lock(); } catch (_) {} });
    // Narration text visibility: hidden by default on mobile (it can be long and
    // cover the small screen); the CC button shows/hides it. Desktop shows it.
    var showTourText = !isTouch;
    var tourTextEl = document.getElementById('wtTourText'), tourTextBtn = document.getElementById('wtTourTextBtn');
    function applyTourTextVis() {
      if (tourTextEl) tourTextEl.style.display = showTourText ? '' : 'none';
      if (tourTextBtn) { tourTextBtn.classList.toggle('btn-light', showTourText); tourTextBtn.classList.toggle('btn-outline-light', !showTourText); }
    }
    applyTourTextVis();
    if (tourTextBtn) tourTextBtn.addEventListener('click', function (e) { e.stopPropagation(); showTourText = !showTourText; applyTourTextVis(); });
    if (tourSelEl) tourSelEl.addEventListener('change', function () { tourStop(); });   // switching tour resets to start
    // If no tour is authored, auto-build a "Full tour" of every object in order so
    // every walkable space has a tour to launch (#1182) - on desktop too, where it
    // now powers the floating launcher. Free-roam stays the default; the tour is
    // simply made available in the picker.
    if (!TOURS.length && STOPS.length) {
      TOURS = [{ name: '{{ __('Full tour') }}', stops: STOPS.map(function (s) { return { io_id: s.information_object_id, title: s.title || '', narration: '', dwell: 6 }; }) }];
    }

    // Mobile defaults to a guided tour (#1182): walking is hard on touch, so the
    // entry screen leads with "pick a tour and go" instead of dropping into
    // free-roam. An "Explore freely" link still enters the orbit free-roam. The
    // floating quick-launch button is reused for replay after a tour ends (see
    // quickShow()). Desktop is unchanged (isTouch gate).
    if (isTouch && TOURS.length && blocker) {
      var singleTour = TOURS.length === 1;
      var tourOpts = '';
      TOURS.forEach(function (t, i) {
        var nm = (t.name || ('Tour ' + (i + 1))).replace(/[<>&]/g, '');
        tourOpts += '<option value="' + i + '">' + nm + '</option>';
      });
      blocker.innerHTML =
        '<div class="text-center text-white" style="max-width:340px;padding:0 18px;">' +
          '<div style="font-size:2.2rem;"><i class="fas fa-route"></i></div>' +
          '<div class="fw-bold mt-2 mb-2">{{ __('Take a guided tour') }}</div>' +
          (singleTour
            ? '<div class="small text-white-50 mb-2">' + ((TOURS[0].name || 'Tour').replace(/[<>&]/g, '')) + '</div>'
            : '<select id="wtMobTourSel" class="form-select form-select-sm mb-2">' + tourOpts + '</select>') +
          '<button type="button" id="wtMobTourGo" class="btn btn-success btn-lg rounded-pill shadow w-100"><i class="fas fa-play me-2"></i>{{ __('Start tour') }}</button>' +
          '<div><button type="button" id="wtMobExplore" class="btn btn-sm btn-link text-white-50 mt-2">{{ __('Explore freely instead') }}</button></div>' +
          '<div class="small text-white-50 mt-2"><i class="fas fa-desktop me-1"></i>{{ __('On a PC or laptop you can roam the gallery freely.') }}</div>' +
        '</div>';
      blocker.style.cursor = 'default';
      blocker.style.display = 'flex';
      if (tourQuick) tourQuick.style.display = 'none';
      var mGo = document.getElementById('wtMobTourGo'), mSel = document.getElementById('wtMobTourSel');
      if (mGo) mGo.addEventListener('click', function (e) { e.stopPropagation(); blocker.style.display = 'none'; tourPlay(mSel ? (+mSel.value || 0) : 0); });
      var mExp = document.getElementById('wtMobExplore');
      if (mExp) mExp.addEventListener('click', function (e) { e.stopPropagation(); blocker.style.display = 'none'; });
    }

    // Surface the floating guided-tour launcher on ALL devices (incl. PC/laptop),
    // so the tour picker ("War room", "Royal room", …) is one click from the
    // walkthrough instead of buried in the Controls panel. Mobile already leads
    // with the entry-screen picker; this adds the same launcher for desktop and
    // is the replay control after a tour ends on any device.
    if (TOURS.length) {
      if (TOURS.length > 1 && tourQuickSel && !tourQuickSel.options.length) {
        tourQuickSel.classList.remove('d-none');
        TOURS.forEach(function (t, i) { var o = document.createElement('option'); o.value = i; o.textContent = t.name || ('Tour ' + (i + 1)); tourQuickSel.appendChild(o); });
      }
      var qb = document.getElementById('wtTourQuickBtn');
      if (qb) qb.addEventListener('click', function (e) { e.stopPropagation(); tourPlay(tourQuickSel ? (+tourQuickSel.value || 0) : 0); });
      if (!isTouch) quickShow(true);   // desktop: show now (mobile shows it via its entry flow / replay)
    }

    // Preview deep-link (?tour=N) from the builder "Preview" button: skip the entry
    // screen and auto-start that tour (desktop + mobile) once the scene has built.
    (function () {
      var qm = location.search.match(/[?&]tour=(\d+)/);
      if (!qm || !TOURS.length) return;
      var pidx = Math.min(+qm[1], TOURS.length - 1);
      if (blocker) blocker.style.display = 'none';
      if (cross) cross.style.display = 'none';
      setTimeout(function () { tourPlay(pidx); }, 600);
    })();

    // heratio#1217 wayfinding deep-link (?focus=<ioId>): the floor-plan directory's
    // "View in the walkthrough" links land here. Fly the visitor straight to that
    // object once the scene is built, using the existing stopByIo/flyTo helpers (the
    // 3D engine itself is untouched). Falls through harmlessly if the id is unknown.
    (function () {
      var fm = location.search.match(/[?&]focus=(\d+)/);
      if (!fm) return;
      var ioId = +fm[1];
      setTimeout(function () {
        try {
          var st = (typeof stopByIo === 'function') ? stopByIo(ioId) : null;
          if (st && typeof flyTo === 'function') { flyTo(st); }
        } catch (e) {}
      }, 700);
    })();

    // ===== narration voice selection =====
    function populateVoices() {
      if (!('speechSynthesis' in window)) return;
      var sel = document.getElementById('wtVoiceSel'); if (!sel) return;
      var vs = window.speechSynthesis.getVoices() || []; if (!vs.length) return;
      var saved = sessionStorage.getItem('wt_voice');
      sel.innerHTML = '<option value="">{{ __('Default') }}</option>';
      vs.forEach(function (v) { var o = document.createElement('option'); o.value = v.name; o.textContent = v.name + ' (' + v.lang + ')'; if (v.name === saved) { o.selected = true; WT_VOICE = v; } sel.appendChild(o); });
      sel.onchange = function () { var v = vs.filter(function (x) { return x.name === sel.value; })[0] || null; WT_VOICE = v; if (v) { sessionStorage.setItem('wt_voice', v.name); speakText('{{ __('Voice selected.') }}'); } else { sessionStorage.removeItem('wt_voice'); } };
    }
    if ('speechSynthesis' in window) { populateVoices(); window.speechSynthesis.onvoiceschanged = populateVoices; }

    // ===== "steal" easter egg: click an object in steal mode (or S+click) -> alarm =====
    var alarmState = { on: false, flick: null, timer: null, ac: null, osc: null, pulse: null, gain: null };
    var _stealWp = new THREE.Vector3();
    function nearestStealable() {   // closest placed object to the visitor (forgiving aim, esp. mobile)
      var cp = controls.object.position, best = null, bd = Infinity;
      pickables.forEach(function (o) { if (!o.userData || !o.userData.stop) return; o.getWorldPosition(_stealWp); var d = _stealWp.distanceTo(cp); if (d < bd) { bd = d; best = o.userData.stop; } });
      return best;
    }
    function alarmBeep(start) {
      try {
        if (start) {
          if (!alarmState.ac) alarmState.ac = new (window.AudioContext || window.webkitAudioContext)();
          var ac = alarmState.ac; if (ac.state === 'suspended') ac.resume();
          alarmState.osc = ac.createOscillator(); alarmState.gain = ac.createGain();
          alarmState.osc.type = 'square'; alarmState.osc.frequency.value = 820; alarmState.gain.gain.value = 0;
          alarmState.osc.connect(alarmState.gain); alarmState.gain.connect(ac.destination); alarmState.osc.start();
          alarmState.pulse = setInterval(function () { alarmState.gain.gain.value = alarmState.gain.gain.value > 0.01 ? 0 : 0.12; alarmState.osc.frequency.value = alarmState.osc.frequency.value > 800 ? 620 : 920; }, 250);
        } else {
          if (alarmState.pulse) clearInterval(alarmState.pulse);
          if (alarmState.osc) { try { alarmState.osc.stop(); } catch (e) {} alarmState.osc = null; }
        }
      } catch (e) {}
    }
    function stealAlarm(s) {
      if (alarmState.on) return; alarmState.on = true;
      var ov = document.getElementById('wtAlarm'), bar = document.getElementById('wtAlarmBar'), txt = document.getElementById('wtAlarmText');
      if (txt) txt.textContent = '{{ __('ALARM! Put') }} ' + (s && s.title ? s.title : '{{ __('that') }}') + ' {{ __('back!') }}';
      if (ov) ov.style.display = 'block'; if (bar) bar.style.display = 'block';
      var f = false;
      alarmState.flick = setInterval(function () { f = !f; if (ov) ov.style.opacity = f ? '0.4' : '0'; hemiLight.intensity = f ? 0.25 : 0.9; hemiLight.color.setHex(f ? 0xff3030 : 0xffffff); }, 130);
      alarmBeep(true);
      alarmState.timer = setTimeout(stopAlarm, 5000);   // auto switch-off after 5s
    }
    function stopAlarm() {
      if (!alarmState.on) return; alarmState.on = false;
      clearInterval(alarmState.flick); clearTimeout(alarmState.timer); alarmBeep(false);
      var ov = document.getElementById('wtAlarm'), bar = document.getElementById('wtAlarmBar');
      if (ov) { ov.style.opacity = '0'; ov.style.display = 'none'; } if (bar) bar.style.display = 'none';
      hemiLight.intensity = 0.9; hemiLight.color.setHex(0xffffff);
    }
    var alarmOff = document.getElementById('wtAlarmOff'); if (alarmOff) alarmOff.addEventListener('click', function (e) { e.stopPropagation(); stopAlarm(); });
    function setStealBtn(on) { window.__stealMode = on; var b = document.getElementById('wtStealBtn'); if (b) { b.classList.toggle('btn-danger', on); b.classList.toggle('btn-dark', !on); } }
    var stealBtn = document.getElementById('wtStealBtn'); if (stealBtn) stealBtn.addEventListener('click', function (e) { e.stopPropagation(); setStealBtn(!window.__stealMode); });

    renderer.setAnimationLoop(animate);   // #1152 - drives both desktop and WebXR frames

    window.addEventListener('resize', function () {
      W = room.clientWidth || W; H = room.clientHeight || H;
      camera.aspect = W / H; camera.updateProjectionMatrix();
      renderer.setSize(W, H);
    });
  })();
  </script>
  @endif
@endsection
