@php
    $tags = old('tags', implode(', ', $faq->tags ?? []));
    $alternatives = old('alternative_questions', implode("\n", $faq->alternative_questions ?? []));
@endphp

@if($errors->any())
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        Please fix the highlighted fields.
    </div>
@endif

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-question-circle"></i> FAQ Details</h3>
        <div class="box-tools pull-right">
            <a href="{{ route('admin.bot-faqs.index') }}" class="btn btn-default btn-sm">
                <i class="fa fa-arrow-left"></i> Back
            </a>
        </div>
    </div>
    <form method="POST" action="{{ $action }}">
        @csrf
        @if($method !== 'POST')
            @method($method)
        @endif

        <div class="box-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group {{ $errors->has('status') ? 'has-error' : '' }}">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="published" {{ old('status', $faq->status) === 'published' ? 'selected' : '' }}>Published</option>
                            <option value="draft" {{ old('status', $faq->status) === 'draft' ? 'selected' : '' }}>Draft</option>
                        </select>
                        @error('status')<span class="help-block">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group {{ $errors->has('channel') ? 'has-error' : '' }}">
                        <label>Channel</label>
                        <select name="channel" class="form-control">
                            <option value="both" {{ old('channel', $faq->channel) === 'both' ? 'selected' : '' }}>Both</option>
                            <option value="whatsapp" {{ old('channel', $faq->channel) === 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
                            <option value="in_app" {{ old('channel', $faq->channel) === 'in_app' ? 'selected' : '' }}>In-App</option>
                        </select>
                        @error('channel')<span class="help-block">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group {{ $errors->has('priority') ? 'has-error' : '' }}">
                        <label>Priority</label>
                        <input type="number" min="0" max="1000" name="priority" class="form-control"
                               value="{{ old('priority', $faq->priority ?? 0) }}">
                        @error('priority')<span class="help-block">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>

            <div class="form-group {{ $errors->has('question') ? 'has-error' : '' }}">
                <label>Main Question</label>
                <input type="text" name="question" class="form-control"
                       value="{{ old('question', $faq->question) }}"
                       placeholder="How do I reset my PIN?">
                @error('question')<span class="help-block">{{ $message }}</span>@enderror
            </div>

            <div class="form-group {{ $errors->has('answer') ? 'has-error' : '' }}">
                <label>Approved Answer</label>
                <textarea name="answer" rows="8" class="form-control"
                          placeholder="Write the exact answer the bot should send.">{{ old('answer', $faq->answer) }}</textarea>
                @error('answer')<span class="help-block">{{ $message }}</span>@enderror
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="form-group {{ $errors->has('category') ? 'has-error' : '' }}">
                        <label>Category</label>
                        <input type="text" name="category" class="form-control"
                               value="{{ old('category', $faq->category) }}"
                               placeholder="Support">
                        @error('category')<span class="help-block">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group {{ $errors->has('tags') ? 'has-error' : '' }}">
                        <label>Tags <span class="text-muted">(comma separated)</span></label>
                        <input type="text" name="tags" class="form-control"
                               value="{{ $tags }}"
                               placeholder="pin, password, security">
                        @error('tags')<span class="help-block">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group {{ $errors->has('source_url') ? 'has-error' : '' }}">
                        <label>Source URL</label>
                        <input type="url" name="source_url" class="form-control"
                               value="{{ old('source_url', $faq->source_url) }}"
                               placeholder="https://example.com/support">
                        @error('source_url')<span class="help-block">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>

            <div class="form-group {{ $errors->has('alternative_questions') ? 'has-error' : '' }}">
                <label>Alternative Questions <span class="text-muted">(one per line)</span></label>
                <textarea name="alternative_questions" rows="5" class="form-control"
                          placeholder="I forgot my PIN&#10;How can I change my PIN?">{{ $alternatives }}</textarea>
                @error('alternative_questions')<span class="help-block">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="box-footer">
            <button type="submit" class="btn btn-primary">
                <i class="fa fa-save"></i> {{ $buttonText }}
            </button>
            <a href="{{ route('admin.bot-faqs.index') }}" class="btn btn-default">Cancel</a>
        </div>
    </form>
</div>
