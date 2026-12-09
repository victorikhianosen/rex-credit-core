<div class="multi_file_uploader">
    <input type="text" hidden id="uploaded_files" name="{{$name}}" value="">
    <div id="my-dropzone" class="dropzone">
        <div class="dz-message clickable">
            <button class="btn btn-primary" type="button">{{isset($description) ? $description: "Select files to upload"}}</button>
        </div>
    </div>
</div>