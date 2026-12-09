<div class="single_file_uploader">
    <input type="text" hidden id="uploaded_file" name="{{$name}}" value="">
    <div id="my-dropzonesingle" class="dropzone">
        <div class="dz-message clickable">
            <button class="btn btn-primary" type="button">{{isset($description) ? $description: "Select image to upload"}}</button>
        </div>
    </div>
</div>