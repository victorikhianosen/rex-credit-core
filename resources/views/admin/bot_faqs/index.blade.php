@extends('layouts.admin')

@section('page-title')
Bot FAQ Library
@endsection

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <h2>Bot FAQ Library <small>Approved informational answers for WhatsApp and In-App Bot</small></h2>
    </section>

    <section class="content">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('success') }}
            </div>
        @endif

        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-search"></i> Search FAQs</h3>
                <div class="box-tools pull-right">
                    <a href="{{ route('admin.bot-faqs.create') }}" class="btn btn-primary btn-sm">
                        <i class="fa fa-plus"></i> Add FAQ
                    </a>
                </div>
            </div>
            <div class="box-body">
                <form method="GET" action="{{ route('admin.bot-faqs.index') }}">
                    <div class="row">
                        <div class="col-md-4">
                            <input type="text" name="q" class="form-control" placeholder="Search question, answer, category"
                                   value="{{ request('q') }}">
                        </div>
                        <div class="col-md-2">
                            <select name="status" class="form-control">
                                <option value="">All statuses</option>
                                <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
                                <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="channel" class="form-control">
                                <option value="">All channels</option>
                                <option value="both" {{ request('channel') === 'both' ? 'selected' : '' }}>Both</option>
                                <option value="whatsapp" {{ request('channel') === 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
                                <option value="in_app" {{ request('channel') === 'in_app' ? 'selected' : '' }}>In-App</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="category" class="form-control">
                                <option value="">All categories</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category }}" {{ request('category') === $category ? 'selected' : '' }}>
                                        {{ $category }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-default btn-block" type="submit">
                                <i class="fa fa-filter"></i> Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-comments-o"></i> Preview Matching</h3>
            </div>
            <div class="box-body">
                <form method="POST" action="{{ route('admin.bot-faqs.preview') }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-7">
                            <input type="text" name="question" class="form-control"
                                   value="{{ old('question') }}"
                                   placeholder="Try: where is your office located?">
                        </div>
                        <div class="col-md-2">
                            <select name="channel" class="form-control">
                                <option value="whatsapp" {{ old('channel') === 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
                                <option value="in_app" {{ old('channel') === 'in_app' ? 'selected' : '' }}>In-App</option>
                                <option value="both" {{ old('channel') === 'both' ? 'selected' : '' }}>Both</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-info btn-block">
                                <i class="fa fa-magic"></i> Test Match
                            </button>
                        </div>
                    </div>
                </form>

                @if(session('preview_result'))
                    @php($preview = session('preview_result'))
                    <div class="well" style="margin-top:15px;white-space:pre-wrap;">{{ $preview['handled'] ? $preview['reply'] : 'No library match found.' }}</div>
                    <p class="text-muted">
                        Source: {{ $preview['source'] ?? 'none' }};
                        Confidence: {{ isset($preview['confidence']) ? number_format((float) $preview['confidence'], 2) : 'n/a' }}
                    </p>
                @endif
            </div>
        </div>

        <div class="box box-success">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-list"></i> FAQ Entries</h3>
                <div class="box-tools pull-right">
                    <span class="badge bg-green">{{ $faqs->total() }} total</span>
                </div>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover table-bordered">
                    <thead>
                        <tr>
                            <th>Question</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Channel</th>
                            <th>Priority</th>
                            <th>Updated</th>
                            <th style="width:150px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($faqs as $faq)
                            <tr>
                                <td>
                                    <strong>{{ $faq->question }}</strong>
                                    <div class="text-muted" style="margin-top:4px;">
                                        {{ \Illuminate\Support\Str::limit(strip_tags($faq->answer), 120) }}
                                    </div>
                                </td>
                                <td>{{ $faq->category ?? '-' }}</td>
                                <td>
                                    <span class="label label-{{ $faq->status === 'published' ? 'success' : 'default' }}">
                                        {{ ucfirst($faq->status) }}
                                    </span>
                                </td>
                                <td>{{ str_replace('_', '-', ucfirst($faq->channel)) }}</td>
                                <td>{{ $faq->priority }}</td>
                                <td>{{ $faq->updated_at ? $faq->updated_at->diffForHumans() : '-' }}</td>
                                <td>
                                    <a href="{{ route('admin.bot-faqs.edit', $faq) }}" class="btn btn-xs btn-primary">
                                        <i class="fa fa-edit"></i> Edit
                                    </a>
                                    @canDelete <form method="POST" action="{{ route('admin.bot-faqs.destroy', $faq) }}"
                                          style="display:inline;"
                                          onsubmit="return confirm('Delete this FAQ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-danger">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </form> @endcanDelete
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">No FAQs have been added yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($faqs->hasPages())
                <div class="box-footer">{{ $faqs->links() }}</div>
            @endif
        </div>

        <div class="box box-warning">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-exclamation-circle"></i> Recent Unanswered Questions</h3>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Question</th>
                            <th>Channel</th>
                            <th>Asked</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentUnanswered as $item)
                            <tr>
                                <td>{{ $item->question }}</td>
                                <td>{{ $item->channel }}</td>
                                <td>{{ $item->created_at ? $item->created_at->diffForHumans() : '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted">No unanswered FAQ questions logged yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
@endsection
