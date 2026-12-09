<div class="tab_content">
    <div class="row">
        <div class="col-sm-3">

            <div class="btn-group-horizontal">
                <a type="button" class="btn bg-gray margin"
                    href="/loans/loan_comments/add_comments?loan_id={{ $loan->id }}&tab=tab_comments">Add
                    Comments</a>
            </div>
        </div>
        <div class="col-sm-9">

            <div class="input-group-btn">
                <!-- <button type="button" class="btn btn-info dropdown-toggle margin" data-toggle="dropdown">Print Comments
                    <span class="fa fa-caret-down"></span>
                </button> -->
                <ul class="dropdown-menu" role="menu">


                    <li><a href="/loans/downloads/download_loan_comments?loan_id={{ $loan->id }}&type=print"
                            target="_blank">Print Comments</a></li>

                    <li><a href="/loans/downloads/download_loan_comments?loan_id={{ $loan->id }}&type=pdf"
                            target="_blank">Download in PDF</a></li>

                    <li><a href="/admin/format_borrower_reports" target="_blank">Format Report</a></li>

                    <li><a href="/admin/rename_borrower_reports" target="_blank">Rename Report Headings</a></li>
                </ul>
            </div>
        </div>
    </div>


    <div class="box-footer box-comments">

        @if ($loan->application && $loan->application->feedback != '')
            <div class="box-comment">
                <div class="comment-text">
                    <span class="username">
                        Approval Remarks
                    </span>
                    <div style="max-height: 220px; overflow-y: auto;">
                        {!! str_replace('_', ' ', $loan->application->feedback) !!}
                    </div>
                </div>
            </div>
        @endif

        @forelse($comments as $comment)
            <div class="box-comment">
                <!-- User image -->
                <img src="/images/face_image_placeholder.png" class="img-circle" alt="User Image">
                <div class="comment-text">
                    <span class="username">
                        {{ $comment->staff->first_name }} {{ $comment->staff->last_name }}

                        <span class="text-muted pull-right">
                            {{ renderDateTime($comment->created_at) }}
                        </span>
                    </span><!-- /.username -->
                    {{ $comment->comments }}<br>
                    @if ($comment->file != '')
                        <div class="content_files">
                            <a href="{{ url($comment->file) }}" target="_blank">view file</a>
                        </div>
                    @endif
                    <span class="text-muted pull-right">
                        <div class="btn-group-horizontal">
                            <a type="button" class="btn bg-white btn-xs text-bold"
                                href="/loans/loan_comments/add_comments?edit_comments=1&comments_id={{ $comment->id }}&tab=tab_comments&loan_id={{ $loan->id }}">Edit</a>
                            @canDelete <a type="button" class="btn bg-white btn-xs text-bold confirm_action"
                                href="/loans/loan_comments/delete_comment/{{ $comment->id }}"
                                actionconfirm="Delete">Delete</a> @endcanDelete
                        </div>
                    </span>
                </div>
                <!-- /.comment-text -->
            </div>
        @empty
            <p><br><br>No Comments found.<br><br><br><br></p>
        @endforelse
    </div>
</div>

<script>
    $(document).ready(function() {
        initialise_confirm_action();
    });
</script>
