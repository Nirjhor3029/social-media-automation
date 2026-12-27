@extends('layouts.admin')

@section('content')
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-fw fa-book"></i> Dev Guide — Send OTP from your own app
                </div>
                <div class="card-body dev-guide-content">
                    {!! $html !!}
                </div>
            </div>
        </div>
    </div>

    <style>
        .dev-guide-content h1 { font-size: 1.6rem; margin-top: 0; }
        .dev-guide-content h2 { font-size: 1.3rem; margin-top: 1.6em; border-bottom: 1px solid #eee; padding-bottom: 0.3em; }
        .dev-guide-content h3 { font-size: 1.1rem; margin-top: 1.2em; }
        .dev-guide-content pre {
            background: #1e1e2e;
            color: #e6e6e6;
            padding: 14px 16px;
            border-radius: 6px;
            overflow-x: auto;
        }
        .dev-guide-content code {
            background: #f0f0f5;
            color: #d6336c;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 0.9em;
        }
        .dev-guide-content pre code {
            background: none;
            color: inherit;
            padding: 0;
        }
        .dev-guide-content table {
            width: 100%;
            border-collapse: collapse;
            margin: 1em 0;
        }
        .dev-guide-content table th,
        .dev-guide-content table td {
            border: 1px solid #ddd;
            padding: 8px 12px;
            text-align: left;
        }
        .dev-guide-content table th {
            background: #f5f5f5;
        }
        .dev-guide-content blockquote {
            border-left: 4px solid #f0ad4e;
            background: #fff8ec;
            padding: 10px 16px;
            margin: 1em 0;
            color: #8a6d3b;
        }
    </style>
@endsection
