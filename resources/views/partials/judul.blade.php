
  <div class="page-title kb-title">
    <div class="heading">
      <div class="container">
        <div class="row d-flex justify-content-center text-center">
          <div class="col-lg-8">
            <h1 class="heading-title">{{ $judul }}</h1>
            @if ($sub)<p class="mb-0">{{ $sub }}</p>@endif
          </div>
        </div>
      </div>
    </div>
    <nav class="breadcrumbs">
      <div class="container">
        <ol>
          <li><a href="{{ url('') }}">Beranda</a></li>
          @foreach ($crumbs as $label => $href)
            <li><a href="{{ url($href) }}">{{ $label }}</a></li>
          @endforeach
          <li class="current">{{ $judul }}</li>
        </ol>
      </div>
    </nav>
  </div>
