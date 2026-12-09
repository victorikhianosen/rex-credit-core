<div id="gallery_6717cdf9c2bb4f395c32c8333ba6715f">
    @php
        $resolveUrl = function ($path) {
            if (!$path) {
                return null;
            }
            if (str_starts_with($path, '/uploads/')) {
                return $path;
            }
            if (str_starts_with($path, 'uploads/')) {
                return '/' . $path;
            }
            return \Illuminate\Support\Facades\Storage::url($path);
        };

        $fileLabel = function ($path) {
            if (!$path) {
                return 'Document';
            }
            return basename($path);
        };
    @endphp
    <div class="box box-success">
        <div class="box-body table-responsive no-padding">
            <table class="table table-bordered table-condensed table-hover">
                <tbody>
                    <tr style="background-color: #F2F8FF">
                        <th>
                            <h4 class="text-bold text-blue">Loan Application Files</h4>
                        </th>
                    </tr>
                    @forelse($applicationFiles as $file)
                        <tr>
                            <td class="margin">
                                <div class="content_files">
                                    <div id="printGallery6709641">
                                        <div class="row" style="margin:0"></div>
                                    </div>
                                </div>


                                <div class="content_files">
                                    <ul>
                                        <li id="list_6332656">
                                            @php
                                                $fileUrl = $resolveUrl($file->file);
                                            @endphp
                                            @if ($fileUrl)
                                                <a href="{{ $fileUrl }}"
                                                    target="_blank">{{ $file->field_key ?: $fileLabel($file->file) }}</a>
                                            @else
                                                {{ $file->field_key ?: 'Document' }}
                                            @endif
                                            @if (!empty($file->id))
                                                -
                                                <a type="button"
                                                    class="btn text-danger bg-white btn-xs text-bold confirm_action"
                                                    href="/loans/loan_files/delete/{{ $file->id }}"
                                                    actionconfirm="Delete">Delete file
                                                </a>
                                            @endif
                                            <div class="fileDescription">
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-muted">No loan application files found.</td>
                        </tr>
                    @endforelse
                    <tr style="background-color: #F2F8FF">
                        <th>
                            <h4 class="text-bold text-blue">Loan Files</h4>
                        </th>
                    </tr>
                    @forelse($loanFiles as $file)
                        <tr>
                            <td class="margin">
                                <div class="content_files">
                                    <div id="printGallery6709641">
                                        <div class="row" style="margin:0"></div>
                                    </div>
                                </div>


                                <div class="content_files">
                                    <ul>
                                        <li id="list_6332656">
                                            @php
                                                $fileUrl = $resolveUrl($file->file);
                                            @endphp
                                            @if ($fileUrl)
                                                <a href="{{ $fileUrl }}"
                                                    target="_blank">{{ $file->field_key ?: $fileLabel($file->file) }}</a>
                                            @else
                                                {{ $file->field_key ?: 'Document' }}
                                            @endif
                                            -
                                            @if (!empty($file->id))
                                                <a type="button"
                                                    class="btn text-danger bg-white btn-xs text-bold confirm_action"
                                                    href="/loans/loan_files/delete/{{ $file->id }}"
                                                    actionconfirm="Delete">Delete file</a>
                                            @endif
                                            <div class="fileDescription">
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-muted">No loan files found.</td>
                        </tr>
                    @endforelse
                    <tr style="background-color: #F2F8FF">
                        <th>
                            <h4 class="text-bold text-blue">Borrower Files</h4>
                        </th>
                    </tr>
                    @forelse($borrowerFiles as $file)
                        <tr>
                            <td>
                                <ul>
                                    <li>
                                        @php
                                            $fileUrl = $resolveUrl($file->file_path);
                                        @endphp
                                        @if ($fileUrl)
                                            <a href="{{ $fileUrl }}" target="_blank">{{ $file->document_type }}</a>
                                        @else
                                            {{ $file->document_type }}
                                        @endif
                                    </li>
                                </ul>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-muted">No borrower files found.</td>
                        </tr>
                    @endforelse
                    <tr style="background-color: #F2F8FF">
                        <th>
                            <h4 class="text-bold text-blue">Business Files</h4>
                        </th>
                    </tr>
                    @forelse($businessFiles as $file)
                        <tr>
                            <td>
                                <ul>
                                    <li>
                                        @php
                                            $fileUrl = $resolveUrl($file->file_path);
                                        @endphp
                                        @if ($fileUrl)
                                            <a href="{{ $fileUrl }}"
                                                target="_blank">{{ $file->document_type }}</a>
                                        @else
                                            {{ $file->document_type }}
                                        @endif
                                    </li>
                                </ul>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-muted">No business files found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div><a type="button" class="btn btn-block btn-primary"
        href="/loans/upload_files?loan_id={{ $loan->id }}">Click here to Upload Loan Files</a>
    <br>

</div>


<script>
    $(document).ready(function() {
        initialise_confirm_action();
    });
</script>
