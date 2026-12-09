{{-- Spam traps: people never see or fill the first, and cannot submit within seconds of opening the page. --}}
<div style="position:absolute;left:-9999px;top:-9999px;" aria-hidden="true">
    <label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
</div>
<input type="hidden" name="_loaded_at" value="{{ now()->timestamp }}">
