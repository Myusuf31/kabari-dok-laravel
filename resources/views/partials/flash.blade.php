@if (session('flash'))
@php
    [$ft, $fp] = session('flash');
@endphp
<div class="kb-alert {{ $ft === 'ok' ? 'ok' : 'err' }} mb-3" role="status"><i class="bi {{ $ft === 'ok' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' }}"></i><div>{{ $fp }}</div></div>
@endif
