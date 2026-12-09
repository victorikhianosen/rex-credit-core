<div id="gallery_6717cdf9c2bb4f395c32c8333ba6715f">
    <div class="box box-success">
        <div class="box-body table-responsive no-padding">
            <table class="table table-bordered table-condensed table-hover">
                <tbody>
                    <tr style="background-color: #F2F8FF">
                        <th>
                            <h4 class="text-bold text-blue">Repayment Settings</h4>
                        </th>
                    </tr>
                    <!-- @foreach($files as $file)
                    <tr>
                        <td class="margin">
                            <div class="content_files">
                                <div id="printGallery6709641">
                                    <div class="row" style="margin:0"></div>
                                </div>
                            </div>
                            <h4 class="text-bold"><i class="fa fa-fw  fa-file-text-o"></i> Documents:</h4>

                            <div class="content_files">
                                <ul>
                                    <li id="list_6332656">
                        
                                        <a href="{{$file->file}}" target="_blank">{{str_replace("/uploads/", "", $file->file) }}</a> -  
                                        @canDelete <a type="button" class="btn text-danger bg-white btn-xs text-bold confirm_action" href="/loans/loan_files/delete/{{$file->id}}" actionconfirm="Delete">Delete file</a> @endcanDelete
                                        <div class="fileDescription">
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                    @endforeach -->
                </tbody>
            </table>
        </div>
    <!-- </div><a type="button" class="btn btn-block btn-primary" href="/loans/upload_files?loan_id={{$loan->id}}">Click here to Upload Loan Files</a> -->
    <br>

</div>


<script>
    $(document).ready(function() {
        initialise_confirm_action();
    });
</script>