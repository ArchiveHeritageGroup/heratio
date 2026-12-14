{{--
  Describe object/image dialog. Include in after-content section.
  Usage: @include('ahg-core::partials._describe-modal', ['objectId' => $io->id, 'objectTitle' => $io->title])
  It shows the text only: the cataloguer copies what is right into the record.
--}}
@auth
@if(\Illuminate\Support\Facades\Route::has('io.ai.describe'))
<div class="modal fade" id="describeModal" tabindex="-1" aria-labelledby="describeModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header" style="background:var(--ahg-primary);color:#fff">
        <h5 class="modal-title" id="describeModalTitle"><i class="fas fa-eye me-2"></i>{{ __('Describe Object/Image') }}</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted small mb-3">{{ __('Writes a draft description of') }} <strong>{{ $objectTitle ?? __('this record') }}</strong>. {{ __('Nothing is saved: check the text and copy what is right into the record.') }}</p>
        <div class="text-center mb-3"><button type="button" class="btn btn-primary btn-lg" id="describeBtn"><i class="fas fa-eye me-2"></i>{{ __('Describe Object') }}</button></div>
        <div id="describeResult" aria-live="polite" style="white-space:pre-wrap"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button></div>
    </div>
  </div>
</div>
<script>
(function () {
  var btn = document.getElementById('describeBtn'), out = document.getElementById('describeResult');
  btn.addEventListener('click', function () {
    btn.disabled = true;
    out.className = 'text-muted';
    out.textContent = @json(__('Working... this can take a moment.'));
    fetch(@json(route('io.ai.describe', $objectId)), {
      method: 'POST',
      headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
      body: '{}'
    })
    .then(function (r) { return r.json(); })
    .then(function (d) {
      out.className = d.success ? 'border rounded p-3' : 'alert alert-danger';
      out.textContent = d.success ? d.description : (d.error || d.message || @json(__('The description failed.')));
    })
    .catch(function (e) { out.className = 'alert alert-danger'; out.textContent = e.message; })
    .finally(function () { btn.disabled = false; });
  });
})();
</script>
@endif
@endauth
