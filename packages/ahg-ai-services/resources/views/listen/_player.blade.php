{{--
  heratio#1853 - Listen player for a description page.

  Include on a record's show page:
    @include('ahg-ai-services::listen._player', ['slug' => $io->slug])

  The text comes from the server (route listen.script), built under the same
  access rules as the page; the player never sends text of its own. Audio is
  fetched one segment at a time (route listen.audio) and the segment being
  read is highlighted. Plain JavaScript, no external scripts.

  @copyright  Johan Pieterse / Plain Sailing Information Systems
  @license    AGPL-3.0-or-later
--}}
@if(($listenEnabled ?? true) && ! empty($slug))
@php($listenId = 'ahg-listen-'.substr(md5($slug), 0, 8))
<section class="ahg-listen card mb-3" id="{{ $listenId }}" aria-labelledby="{{ $listenId }}-h"
  data-script-url="{{ route('listen.script', $slug) }}" data-audio-url="{{ route('listen.audio', $slug) }}"
  data-msg-loading="{{ __('Loading the text...') }}" data-msg-playing="{{ __('Reading aloud.') }}"
  data-msg-paused="{{ __('Paused.') }}" data-msg-done="{{ __('Finished reading.') }}"
  data-msg-error="{{ __('Speech is not available right now. Please try again later.') }}"
  data-label-play="{{ __('Play') }}" data-label-pause="{{ __('Pause') }}" data-label-page="{{ __('Page :n') }}">
  <div class="card-header d-flex align-items-center justify-content-between">
    <h2 class="h6 mb-0" id="{{ $listenId }}-h"><i class="fas fa-volume-up me-1" aria-hidden="true"></i>{{ __('Listen') }}</h2>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-listen-open aria-expanded="false" aria-controls="{{ $listenId }}-body">
      {{ __('Listen to this record') }}
    </button>
  </div>
  <div class="card-body" id="{{ $listenId }}-body" hidden>
    <p class="small mb-2" id="{{ $listenId }}-note">
      <i class="fas fa-robot me-1" aria-hidden="true"></i>{{ __('The voice is synthetic: computer-generated speech, not a recording of a person.') }}
    </p>
    <div class="row g-2 align-items-end mb-2" role="group" aria-label="{{ __('What to read') }}">
      <div class="col-auto">
        <label class="form-label small mb-0" for="{{ $listenId }}-part">{{ __('Read') }}</label>
        <select class="form-select form-select-sm" id="{{ $listenId }}-part" data-listen-part>
          <option value="description">{{ __('Description') }}</option>
          <option value="transcription">{{ __('Transcription') }}</option>
        </select>
      </div>
      <div class="col-auto">
        <label class="form-label small mb-0" for="{{ $listenId }}-culture">{{ __('Language') }}</label>
        <select class="form-select form-select-sm" id="{{ $listenId }}-culture" data-listen-culture></select>
      </div>
      <div class="col-auto" data-listen-page-wrap hidden>
        <label class="form-label small mb-0" for="{{ $listenId }}-page">{{ __('Page') }}</label>
        <select class="form-select form-select-sm" id="{{ $listenId }}-page" data-listen-page></select>
      </div>
      <div class="col-auto">
        <label class="form-label small mb-0" for="{{ $listenId }}-rate">{{ __('Speed') }}</label>
        <select class="form-select form-select-sm" id="{{ $listenId }}-rate" data-listen-rate>
          <option value="0.75">0.75x</option>
          <option value="1" selected>1x</option>
          <option value="1.25">1.25x</option>
          <option value="1.5">1.5x</option>
        </select>
      </div>
    </div>
    <div class="btn-group mb-2" role="group" aria-label="{{ __('Player controls') }}">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-listen-prev aria-label="{{ __('Previous passage') }}"><i class="fas fa-step-backward" aria-hidden="true"></i></button>
      <button type="button" class="btn btn-sm btn-primary" data-listen-play aria-describedby="{{ $listenId }}-note" disabled>{{ __('Play') }}</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-listen-stop aria-label="{{ __('Stop') }}"><i class="fas fa-stop" aria-hidden="true"></i></button>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-listen-next aria-label="{{ __('Next passage') }}"><i class="fas fa-step-forward" aria-hidden="true"></i></button>
    </div>
    <p class="small mb-2" role="status" aria-live="polite" data-listen-status></p>
    <div class="ahg-listen-text border rounded p-2 small" data-listen-text tabindex="0" aria-label="{{ __('Text being read') }}"></div>
    <audio data-listen-audio preload="none"></audio>
  </div>
</section>
@once
<style nonce="{{ $listenNonce ?? '' }}">
  .ahg-listen-text { max-height: 16rem; overflow-y: auto; line-height: 1.6; }
  .ahg-listen-text .ahg-listen-label { font-weight: 600; display: block; margin-top: .4rem; }
  .ahg-listen-text .ahg-listen-current { background: #fff3cd; color: #262626; outline: 2px solid #10373E; outline-offset: 1px; }
</style>
<script nonce="{{ $listenNonce ?? '' }}">
(function () {
  'use strict';
  function Player(root) {
    var q = function (s) { return root.querySelector(s); };
    var el = { open: q('[data-listen-open]'), body: root.querySelector('.card-body'), part: q('[data-listen-part]'),
      culture: q('[data-listen-culture]'), page: q('[data-listen-page]'), pageWrap: q('[data-listen-page-wrap]'),
      rate: q('[data-listen-rate]'), play: q('[data-listen-play]'), stop: q('[data-listen-stop]'), prev: q('[data-listen-prev]'),
      next: q('[data-listen-next]'), status: q('[data-listen-status]'), text: q('[data-listen-text]'), audio: q('[data-listen-audio]') };
    var d = root.dataset, script = null, cur = 0, playing = false, loaded = false;

    function say(m) { el.status.textContent = m || ''; }
    function params(extra) {
      var p = new URLSearchParams({ part: el.part.value });
      if (el.culture.value) p.set('culture', el.culture.value);
      if (el.part.value === 'transcription' && el.page.value) p.set('page', el.page.value);
      Object.keys(extra || {}).forEach(function (k) { p.set(k, extra[k]); });
      return p.toString();
    }
    function fill(select, entries, selected) {
      select.textContent = '';
      entries.forEach(function (e) { var o = document.createElement('option'); o.value = e[0]; o.textContent = e[1]; o.selected = String(e[0]) === String(selected); select.appendChild(o); });
    }
    function render() {
      el.text.textContent = '';
      script.segments.forEach(function (s) {
        if (s.label) { var l = document.createElement('span'); l.className = 'ahg-listen-label'; l.textContent = s.label; el.text.appendChild(l); }
        var span = document.createElement('span'); span.dataset.seg = s.i; span.textContent = s.text + ' '; el.text.appendChild(span);
      });
      fill(el.culture, Object.keys(script.cultures).map(function (c) { return [c, script.cultures[c]]; }), script.culture);
      el.culture.disabled = script.part === 'transcription';
      el.pageWrap.hidden = script.part !== 'transcription' || script.pages < 2;
      var pages = []; for (var n = 1; n <= script.pages; n++) pages.push([n, d.labelPage.replace(':n', n)]);
      fill(el.page, pages, script.page);
      el.play.disabled = !script.has_voice || !script.segments.length;
      say(script.message);
    }
    function load() {
      stop(); say(d.msgLoading);
      fetch(d.scriptUrl + '?' + params(), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
        .then(function (j) { script = j; cur = 0; loaded = true; render(); })
        .catch(function () { say(d.msgError); });
    }
    function mark() {
      el.text.querySelectorAll('.ahg-listen-current').forEach(function (s) { s.classList.remove('ahg-listen-current'); s.removeAttribute('aria-current'); });
      var span = el.text.querySelector('[data-seg="' + cur + '"]');
      if (span && playing) { span.classList.add('ahg-listen-current'); span.setAttribute('aria-current', 'true'); span.scrollIntoView({ block: 'nearest' }); }
    }
    function setPlaying(on) { playing = on; el.play.textContent = on ? d.labelPause : d.labelPlay; el.play.setAttribute('aria-pressed', on ? 'true' : 'false'); mark(); }
    function playSeg() {
      if (!script || cur >= script.segments.length) { setPlaying(false); cur = 0; say(d.msgDone); return; }
      el.audio.src = d.audioUrl + '?' + params({ seg: cur });
      el.audio.playbackRate = parseFloat(el.rate.value) || 1;
      setPlaying(true); say(d.msgPlaying);
      el.audio.play().catch(function () { setPlaying(false); say(d.msgError); });
    }
    function toggle() {
      if (playing) { el.audio.pause(); setPlaying(false); say(d.msgPaused); return; }
      if (el.audio.src && el.audio.currentTime > 0 && !el.audio.ended) { setPlaying(true); say(d.msgPlaying); el.audio.play(); return; }
      playSeg();
    }
    function stop() { el.audio.pause(); el.audio.removeAttribute('src'); cur = 0; setPlaying(false); }
    function jump(by) { if (!script) return; cur = Math.max(0, Math.min(script.segments.length - 1, cur + by)); if (playing) playSeg(); else mark(); }

    el.open.addEventListener('click', function () {
      var show = el.body.hidden; el.body.hidden = !show; el.open.setAttribute('aria-expanded', show ? 'true' : 'false');
      if (show && !loaded) load();
      if (show) el.play.focus();
    });
    el.part.addEventListener('change', function () { el.culture.value = ''; el.page.value = ''; load(); });
    el.culture.addEventListener('change', load);
    el.page.addEventListener('change', load);
    el.rate.addEventListener('change', function () { el.audio.playbackRate = parseFloat(el.rate.value) || 1; });
    el.play.addEventListener('click', toggle);
    el.stop.addEventListener('click', function () { stop(); say(''); });
    el.prev.addEventListener('click', function () { jump(-1); });
    el.next.addEventListener('click', function () { jump(1); });
    el.audio.addEventListener('ended', function () { cur++; playSeg(); });
    el.audio.addEventListener('error', function () { if (playing) { setPlaying(false); say(d.msgError); } });
    root.addEventListener('keydown', function (e) {
      if (e.target.tagName === 'SELECT') return;
      if (e.key === 'k' || e.key === 'K') { e.preventDefault(); if (!el.play.disabled) toggle(); }
      if (e.key === 'j' || e.key === 'J') { e.preventDefault(); jump(-1); }
      if (e.key === 'l' || e.key === 'L') { e.preventDefault(); jump(1); }
    });
  }
  function init() { document.querySelectorAll('.ahg-listen').forEach(function (r) { if (!r.dataset.ready) { r.dataset.ready = '1'; Player(r); } }); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
</script>
@endonce
@endif
