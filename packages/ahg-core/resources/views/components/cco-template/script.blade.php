{{--
  Object Template behaviour for the CCO edit forms (museum, gallery).
  Expects: $formId, $ccoTemplates (CcoTemplateService::forView), $ccoTemplateId.

  Choosing a template applies its field levels in place, without a reload:
  hidden fields are hidden (their inputs stay in the form, so values are kept
  and saved), required and recommended fields get a text badge and required
  inputs aria-required, sections left with no visible field are hidden, and
  the completeness meter counts the template's visible fields.
--}}
<script>
(function() {
  'use strict';
  var TEMPLATES = @json($ccoTemplates);
  var CURRENT = @json($ccoTemplateId);
  var INVALID = @json($errors->template->keys());
  var TEXT = {
    required: @json(__('Required')),
    recommended: @json(__('Recommended')),
    optional: @json(__('Optional'))
  };
  var LEVELS = ['required', 'recommended', 'optional', 'hidden'];

  function form() { return document.getElementById(@json($formId)); }

  function setShown(el, shown) {
    el.style.display = shown ? '' : 'none';
    if (shown) { el.removeAttribute('aria-hidden'); } else { el.setAttribute('aria-hidden', 'true'); }
  }

  function applyField(el, level) {
    LEVELS.forEach(function(l) { el.classList.remove('level-' + l); });
    el.classList.add('level-' + level);
    var shown = level !== 'hidden';
    setShown(el, shown);
    // A field alone in a grid column takes its column with it.
    var col = el.parentElement;
    if (col && /(^|\s)col-/.test(col.className) && col.querySelectorAll('.cco-field').length === 1) {
      setShown(col, shown);
    }

    var badges = el.querySelector('.field-badges');
    if (badges) {
      badges.querySelectorAll('.badge-required, .badge-recommended, .badge-optional').forEach(function(b) { b.remove(); });
      if (TEXT[level]) {
        var badge = document.createElement('span');
        badge.className = 'badge badge-' + level;
        badge.textContent = TEXT[level];
        badges.insertBefore(badge, badges.firstChild);
      }
    }
    var label = el.querySelector('.field-header label');
    if (label) {
      label.querySelectorAll('.required').forEach(function(s) { s.remove(); });
      if (level === 'required') {
        var star = document.createElement('span');
        star.className = 'required';
        star.setAttribute('aria-hidden', 'true');
        star.textContent = '*';
        label.appendChild(document.createTextNode(' '));
        label.appendChild(star);
      }
    }
    el.querySelectorAll('.field-input input:not([type="hidden"]), .field-input select, .field-input textarea').forEach(function(input) {
      if (level === 'required') { input.setAttribute('aria-required', 'true'); } else { input.removeAttribute('aria-required'); }
    });
  }

  function apply(id) {
    var f = form();
    if (!f) return;
    var tpl = TEMPLATES[id] || TEMPLATES.generic;
    if (!TEMPLATES[id]) id = 'generic';
    CURRENT = id;

    f.querySelectorAll('.cco-field[data-field]').forEach(function(el) {
      var name = el.getAttribute('data-field');
      if (Object.prototype.hasOwnProperty.call(tpl.fields, name)) {
        applyField(el, tpl.fields[name]);
      }
    });
    f.querySelectorAll('.accordion-item').forEach(function(item) {
      var fields = item.querySelectorAll('.cco-field[data-field]');
      if (!fields.length) return;
      var anyShown = Array.prototype.some.call(fields, function(el) { return el.style.display !== 'none'; });
      setShown(item, anyShown);
    });

    var input = f.querySelector('input[name="template"]');
    if (input) input.value = id;
    document.querySelectorAll('.template-option').forEach(function(o) {
      var on = o.getAttribute('data-template') === id;
      o.classList.toggle('active', on);
      o.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    var desc = document.getElementById('cco-template-description');
    if (desc) desc.textContent = tpl.description;
    var name = document.getElementById('cco-template-name');
    if (name) name.textContent = tpl.label;
    updateCompleteness();
  }

  function hasValue(el) {
    return Array.prototype.some.call(
      el.querySelectorAll('.field-input input:not([type="hidden"]), .field-input select, .field-input textarea'),
      function(i) { return i.value && i.value.trim() !== ''; }
    );
  }

  function updateCompleteness() {
    var f = form();
    if (!f) return;
    var tpl = TEMPLATES[CURRENT] || TEMPLATES.generic;
    var total = 0, filled = 0;
    f.querySelectorAll('.cco-field[data-field]').forEach(function(el) {
      var level = tpl.fields[el.getAttribute('data-field')];
      if (!level || level === 'hidden') return;
      total++;
      if (hasValue(el)) filled++;
    });
    var pct = total > 0 ? Math.round(filled / total * 100) : 0;
    var bar = document.getElementById('completeness-bar');
    var value = document.getElementById('completeness-value');
    if (bar && value) {
      bar.style.width = pct + '%';
      bar.setAttribute('aria-valuenow', pct);
      value.textContent = pct + '%';
      bar.className = 'progress-bar ' + (pct >= 80 ? 'bg-success' : (pct >= 50 ? 'bg-warning' : 'bg-danger'));
    }
  }

  document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.template-option').forEach(function(opt) {
      opt.addEventListener('click', function(e) {
        e.preventDefault();
        apply(this.getAttribute('data-template'));
      });
      opt.addEventListener('keydown', function(e) {
        if (e.key === ' ') { e.preventDefault(); apply(this.getAttribute('data-template')); }
      });
    });
    var f = form();
    if (f) {
      f.addEventListener('input', function() { setTimeout(updateCompleteness, 100); });
      f.addEventListener('change', function() { setTimeout(updateCompleteness, 100); });
    }
    apply(CURRENT);

    // A field whose input is built by a component (the creator picker) has a
    // label pointing at no element: name the input after the label instead.
    if (f) {
      f.querySelectorAll('.cco-field[data-field] .field-header label[for]').forEach(function(label) {
        if (document.getElementById(label.getAttribute('for'))) return;
        var input = label.closest('.cco-field').querySelector('.field-input input:not([type="hidden"]), .field-input select, .field-input textarea');
        if (!input) return;
        if (!label.id) label.id = 'label-' + label.getAttribute('for');
        input.setAttribute('aria-labelledby', label.id);
      });
    }

    // After a refused save, mark the empty required fields and open the first.
    INVALID.forEach(function(name, i) {
      var el = f && f.querySelector('.cco-field[data-field="' + name + '"]');
      if (!el) return;
      el.querySelectorAll('.field-input input:not([type="hidden"]), .field-input select, .field-input textarea').forEach(function(input) {
        input.classList.add('is-invalid');
        input.setAttribute('aria-invalid', 'true');
      });
      var pane = el.closest('.accordion-collapse');
      if (i === 0 && pane && !pane.classList.contains('show')) {
        pane.classList.add('show');
        var btn = document.querySelector('[data-bs-target="#' + pane.id + '"]');
        if (btn) { btn.classList.remove('collapsed'); btn.setAttribute('aria-expanded', 'true'); }
      }
    });
  });
})();
</script>
