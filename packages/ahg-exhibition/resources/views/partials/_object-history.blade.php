{{--
  Exhibited in / Loans / Valuations panels for a museum or gallery record page.
  Include with ['objectId' => <information_object id>]. Data comes from
  AhgExhibition\Http\ObjectHistoryComposer; loans and valuations are staff only.
--}}

@if($historyExhibitions->isNotEmpty())
  <section class="border-bottom" id="exhibitedInArea">
    <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Exhibited in') }}</div></h2>
    <div class="table-responsive">
      <table class="table table-sm mb-0 align-middle">
        <thead>
          <tr>
            <th scope="col">{{ __('Exhibition') }}</th>
            <th scope="col">{{ __('Dates') }}</th>
            <th scope="col">{{ __('Venue') }}</th>
            <th scope="col">{{ __('Status') }}</th>
          </tr>
        </thead>
        <tbody>
          @foreach($historyExhibitions as $ex)
            <tr @class(['text-muted' => $ex->withdrawn_at])>
              <td>
                @if($historyLoggedIn)
                  <a href="{{ route('exhibition.show', $ex->id) }}">{{ $ex->title }}</a>
                @else
                  {{ $ex->title }}
                @endif
              </td>
              <td class="text-nowrap">
                {{ $ex->opening_date ?: __('Not set') }}
                @if($ex->closing_date || $ex->actual_closing_date)
                  - {{ $ex->actual_closing_date ?: $ex->closing_date }}
                @endif
              </td>
              <td>{{ $ex->venue }}</td>
              <td>
                <span class="badge bg-secondary">{{ $ex->status_label }}</span>
                @if($historyStaff)
                  @if($ex->withdrawn_at)
                    <div class="small">{{ __('Removed from this exhibition on :date', ['date' => \Carbon\Carbon::parse($ex->withdrawn_at)->toDateString()]) }}</div>
                  @elseif($ex->object_status_label)
                    <div class="small">{{ __('Object: :status', ['status' => $ex->object_status_label]) }}</div>
                  @endif
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>
@endif

@if($historyStaff)
  @php $__loanSector = request()->is('museum/*') ? 'museum' : 'gallery'; @endphp
  <section class="border-bottom" id="loansArea">
    <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Loans') }}</div></h2>
    {{-- Start a loan from the artwork itself: the loan form adds this record to the new loan. --}}
    @if(\Illuminate\Support\Facades\Route::has('loan.create'))
      <div class="px-3 pt-2 d-flex gap-2">
        <a href="{{ route('loan.create', ['object_id' => (int) $objectId, 'type' => 'out', 'sector' => $__loanSector]) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-arrow-right me-1"></i>{{ __('Loan out') }}</a>
        <a href="{{ route('loan.create', ['object_id' => (int) $objectId, 'type' => 'in', 'sector' => $__loanSector]) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>{{ __('Loan in') }}</a>
      </div>
    @endif
    @if($historyLoans->isEmpty())
      <p class="px-3 py-2 mb-0 text-muted small">{{ __('Not on any loan.') }}</p>
    @else
    <div class="table-responsive">
      <table class="table table-sm mb-0 align-middle">
        <thead>
          <tr>
            <th scope="col">{{ __('Loan') }}</th>
            <th scope="col">{{ __('In or out') }}</th>
            <th scope="col">{{ __('Partner') }}</th>
            <th scope="col">{{ __('Dates') }}</th>
            <th scope="col">{{ __('Status') }}</th>
          </tr>
        </thead>
        <tbody>
          @foreach($historyLoans as $loan)
            <tr>
              <td><a href="{{ route('loan.show', $loan->id) }}">{{ $loan->loan_number }}</a>@if($loan->title)<div class="small text-muted">{{ $loan->title }}</div>@endif</td>
              <td>{{ $loan->direction }}</td>
              <td>{{ $loan->partner_institution }}</td>
              <td class="text-nowrap">
                {{ $loan->start_date ?: __('Not set') }}@if($loan->end_date) - {{ $loan->end_date }}@endif
                @if($loan->return_date)<div class="small text-muted">{{ __('Returned :date', ['date' => $loan->return_date]) }}</div>@endif
              </td>
              <td><span class="badge bg-secondary">{{ $loan->status_label }}</span></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif
  </section>
@endif

@if($historyStaff)
  <section class="border-bottom" id="valuationsArea">
    <h2 class="h5 mb-0 atom-section-header">
      <div class="d-flex p-3 border-bottom text-primary align-items-center">
        <span>{{ __('Valuations') }}</span>
      </div>
    </h2>
    {{-- Kept out of the heading: header links are styled as full-width section bars. --}}
    <div class="px-3 pt-2">
      <a href="{{ url('/gallery/valuations/create') }}?object_id={{ (int) $objectId }}" class="btn btn-sm btn-outline-primary">
        <i class="fas fa-plus me-1"></i>{{ __('Add valuation') }}
      </a>
    </div>
    <div class="field-list">
      @php $cur = $historyValuations['current']; @endphp
      <div class="field text-break row g-0">
        <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Current value') }}</h3>
        <div class="col-9 p-2">
          @if($cur)
            <strong>{{ $cur->currency }} {{ number_format((float) $cur->value_amount, 2) }}</strong>
            {{ __('on :date', ['date' => $cur->valuation_date]) }}
            @if($cur->appraiser_name) - {{ $cur->appraiser_name }}@endif
            @if($cur->valuation_type)<span class="badge bg-light text-dark border ms-1">{{ ucfirst(str_replace('_', ' ', $cur->valuation_type)) }}</span>@endif
          @else
            <span class="text-muted">{{ __('No current valuation recorded.') }}</span>
          @endif
        </div>
      </div>
      @if($historyValuations['history']->count() > 1 || ($historyValuations['history']->isNotEmpty() && ! $cur))
        <div class="field text-break row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Earlier valuations') }}</h3>
          <div class="col-9 p-2">
            <ul class="list-unstyled mb-0">
              @foreach($historyValuations['history'] as $v)
                @continue($cur && (int) $v->id === (int) $cur->id)
                <li>{{ $v->valuation_date }}: {{ $v->currency }} {{ number_format((float) $v->value_amount, 2) }}@if($v->appraiser_name) - {{ $v->appraiser_name }}@endif</li>
              @endforeach
            </ul>
          </div>
        </div>
      @endif
    </div>
  </section>
@endif
@if($historyStaff && ($historyInsurance->isNotEmpty() || $historyInsuranceUrl))
  <section class="border-bottom" id="insuranceArea">
    <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Insurance and indemnity') }}</div></h2>
    @if($historyInsuranceUrl)
      <div class="px-3 pt-2"><a href="{{ $historyInsuranceUrl }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-shield-alt me-1"></i>{{ __('Record insurance or indemnity') }}</a></div>
    @endif
    @if($historyInsurance->isEmpty())
      <p class="px-3 py-2 mb-0 text-muted small">{{ __('No insurance or indemnity recorded.') }}</p>
    @else
    <div class="table-responsive">
      <table class="table table-sm mb-0 align-middle">
        <thead><tr><th scope="col">{{ __('Kind') }}</th><th scope="col">{{ __('Reference') }}</th><th scope="col">{{ __('Insurer or indemnifier') }}</th><th scope="col">{{ __('Insured value') }}</th><th scope="col">{{ __('Cover period') }}</th><th scope="col">{{ __('Status') }}</th></tr></thead>
        <tbody>
          @foreach($historyInsurance as $cover)
            <tr>
              <td>{{ __($cover->kind_label) }}@if($cover->loan_number)<div class="small text-muted">{{ __('Loan :number', ['number' => $cover->loan_number]) }}</div>@endif</td>
              <td>{{ $cover->policy_number }}</td>
              <td>{{ $cover->insurer }}</td>
              <td class="text-nowrap">{{ $cover->coverage_amount !== null ? $cover->currency.' '.number_format((float) $cover->coverage_amount, 2) : '-' }}</td>
              <td class="text-nowrap">{{ $cover->start_date }} - {{ $cover->end_date }}@if($cover->renewal_date)<div class="small text-muted">{{ __('Renewal :date', ['date' => $cover->renewal_date]) }}</div>@endif</td>
              <td>@if(! $cover->is_active)<span class="badge bg-secondary">{{ __('No longer in force') }}</span>@elseif($cover->is_current)<span class="badge bg-success">{{ __('In force') }}</span>@else<span class="badge bg-light text-dark border">{{ __('Not in force on this date') }}</span>@endif</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif
  </section>
@endif
@if($historyStaff && ($historyTreatments->isNotEmpty() || $historyConservationUrl))
  <section class="border-bottom" id="conservationArea">
    <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Conservation treatments') }}</div></h2>
    @if($historyConservationUrl)
      <div class="px-3 pt-2"><a href="{{ $historyConservationUrl }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-hand-holding-medical me-1"></i>{{ __('Record a treatment') }}</a></div>
    @endif
    @if($historyTreatments->isEmpty())
      <p class="px-3 py-2 mb-0 text-muted small">{{ __('No conservation treatment recorded.') }}</p>
    @else
    <div class="table-responsive">
      <table class="table table-sm mb-0 align-middle">
        <thead><tr><th scope="col">{{ __('Reference') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col">{{ __('Treatment') }}</th><th scope="col">{{ __('Dates') }}</th><th scope="col">{{ __('Conservator') }}</th></tr></thead>
        <tbody>
          @foreach($historyTreatments as $t)
            <tr>
              <td class="text-nowrap">{{ $t->conservation_reference }}@if($t->check_reference)<div class="small text-muted">{{ __('From check :reference', ['reference' => $t->check_reference]) }}</div>@endif</td>
              <td><span class="badge bg-secondary">{{ __($t->status_label) }}</span></td>
              <td>@if($t->type_label)<strong>{{ __($t->type_label) }}</strong><br>@endif{{ \Illuminate\Support\Str::limit($t->treatment_performed ?: $t->treatment_proposal, 160) }}@if($t->condition_after)<div class="small text-muted">{{ __('Outcome') }}: {{ \Illuminate\Support\Str::limit($t->condition_after, 120) }}</div>@endif</td>
              <td class="text-nowrap">{{ $t->treatment_date }}@if($t->treatment_end_date) - {{ $t->treatment_end_date }}@endif</td>
              <td>{{ $t->conservator_name }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif
  </section>
@endif
@if($historyStaff && ($historyCare['salvage'] || $historyCare['reports']->isNotEmpty() || $historyCare['reviews']->isNotEmpty()))
  <section class="border-bottom" id="careRecordsArea">
    <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Emergency, loss and review') }}</div></h2>
    <div class="field-list">
      @if($historyCare['salvage'])
        <div class="field text-break row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Salvage priority') }}</h3>
          <div class="col-9 p-2"><strong>{{ __($historyCare['salvage']->label) }}</strong>@if($historyCare['salvage']->handling_note) - {{ $historyCare['salvage']->handling_note }}@endif</div>
        </div>
      @endif
      @if($historyCare['reports']->isNotEmpty())
        <div class="field text-break row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Loss and damage') }}</h3>
          <div class="col-9 p-2"><ul class="list-unstyled mb-0">
            @foreach($historyCare['reports'] as $r)
              <li>{{ $r->report_reference }}: {{ __($r->kind_label) }}, {{ __('discovered :date', ['date' => $r->discovered_date]) }} <span class="badge bg-light text-dark border">{{ __($r->status_label) }}</span>@if($r->police_reference) <span class="small text-muted">{{ __('Police :ref', ['ref' => $r->police_reference]) }}</span>@endif @if($r->insurance_claim_reference) <span class="small text-muted">{{ __('Claim :ref', ['ref' => $r->insurance_claim_reference]) }}</span>@endif</li>
            @endforeach
          </ul></div>
        </div>
      @endif
      @if($historyCare['reviews']->isNotEmpty())
        <div class="field text-break row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Collections review') }}</h3>
          <div class="col-9 p-2"><ul class="list-unstyled mb-0">
            @foreach($historyCare['reviews'] as $o)
              <li>{{ $o->review_reference }} ({{ $o->review_date }}): {{ $o->score ? __('score :s of :max', ['s' => $o->score, 'max' => 5]) : __('not scored yet') }}@if($o->action_label) - <strong>{{ __($o->action_label) }}</strong>@endif @if($o->deaccession_started_at)<span class="badge bg-warning text-dark">{{ __('Deaccession started') }}</span>@endif</li>
            @endforeach
          </ul></div>
        </div>
      @endif
    </div>
  </section>
@endif
