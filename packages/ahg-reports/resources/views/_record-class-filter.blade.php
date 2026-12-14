{{-- Entity type filter of the Recent Updates report. Options: Dropdown Manager (report_record_class), see ReportService::recentClassOptions(). --}}
<div class="mb-3">
  <label class="form-label" for="rep-className">{{ __('Entity type') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
  <select id="rep-className" name="className" class="form-select form-select-sm">
    <option value="">{{ __('All types') }}</option>
    @include('ahg-core::components.dropdown-options', ['options' => $options, 'selected' => $selected])
  </select>
</div>
