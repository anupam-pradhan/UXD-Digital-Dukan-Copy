@extends('layout.admin.layout')

@section('content')
    <div class="container py-4">
        <h1 class="h4 mb-3">{{ $pageTitle ?? 'R2 Upload Test' }}</h1>

        <div class="mb-3 d-flex gap-2">
            <a href="{{ $routes['upload'] }}" class="btn btn-primary btn-sm">Upload</a>
            <a href="{{ $routes['replace'] }}" class="btn btn-warning btn-sm">Replace</a>
            <a href="{{ $routes['check'] }}" class="btn btn-info btn-sm text-white">Check</a>
            <a href="{{ $routes['delete'] }}" class="btn btn-danger btn-sm">Delete</a>
        </div>

        @if (!empty($result['messages']))
            <div class="mb-3">
                @foreach ($result['messages'] as $m)
                    <div class="alert alert-secondary py-2 px-3">{{ $m }}</div>
                @endforeach
            </div>
        @endif

        @if (!empty($result['files']))
            <div class="card mb-3">
                <div class="card-header"><strong>Keys</strong></div>
                <div class="card-body">
                    <pre class="mb-0">{{ json_encode($result['files'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                </div>
            </div>
        @endif

        @if (!empty($result['exists']))
            <div class="card mb-3">
                <div class="card-header"><strong>Exists</strong></div>
                <div class="card-body">
                    <pre class="mb-0">{{ json_encode($result['exists'], JSON_PRETTY_PRINT) }}</pre>
                </div>
            </div>
        @endif

        @if (!empty($result['urls']))
            <div class="card mb-3">
                <div class="card-header"><strong>URLs</strong></div>
                <div class="card-body">
                    <ul class="list-unstyled">
                        @foreach ($result['urls'] as $label => $url)
                            <li class="mb-2">
                                <strong>{{ $label }}:</strong>
                                <a href="{{ $url }}" target="_blank" rel="noopener">{{ $url }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="row g-3">
                @if (isset($result['urls']['original']))
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header"><strong>Original</strong></div>
                            <div class="card-body text-center">
                                <img src="{{ $result['urls']['original'] }}" alt="original" class="img-fluid" />
                            </div>
                        </div>
                    </div>
                @endif
                @if (isset($result['urls']['thumb']))
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-header"><strong>Thumb</strong></div>
                            <div class="card-body text-center">
                                <img src="{{ $result['urls']['thumb'] }}" alt="thumb" class="img-fluid" />
                            </div>
                        </div>
                    </div>
                @endif
                @if (isset($result['urls']['blur']))
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-header"><strong>Blur</strong></div>
                            <div class="card-body text-center">
                                <img src="{{ $result['urls']['blur'] }}" alt="blur" class="img-fluid" />
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <div class="mt-4 small text-muted">
            <div>Folder: <code>{{ $result['folder'] ?? '-' }}</code></div>
            <div>Last public_id: <code>{{ $result['lastPublicId'] ?? '-' }}</code></div>
        </div>
    </div>
@endsection
