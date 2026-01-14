@extends('merchant.layouts.app')
@section('title','News Feed')
@section('page-title','News Feed')
@section('content')
<div class="container p-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5>Create Posts</h5>
    <a href="{{ route('merchant.announcements.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
  </div>
  <form method="POST" action="{{ route('merchant.announcements.store') }}" enctype="multipart/form-data">
    @csrf

    <div class="mb-2">
      <label>Title</label>
      <input name="title" class="form-control" value="{{ old('title') }}">
    </div>

    <div class="mb-2">
  <label>Image</label>

  <!-- file input -->
  <input type="file" name="image" id="announcementImage" accept="image/*" class="form-control">

  <!-- preview area (hidden until a file is chosen) -->
  <div id="announcementPreviewWrapper" class="mt-2" style="display:none;">
    <div class="small text-muted mb-1">Preview:</div>
    <img id="announcementPreview" src="#" alt="Image preview" style="width:100%; max-width:420px; height:220px; object-fit:cover; border-radius:8px; display:block;">
    <div class="mt-2">
      <button id="removePreviewBtn" type="button" class="btn btn-sm btn-outline-secondary">Remove</button>
    </div>
  </div>

  @error('image') <div class="text-danger small">{{ $message }}</div> @enderror
</div>


    <div class="mb-2">
      <label>Action</label>
      <select name="action_type" id="action_type" class="form-select mb-1">
        <option value="popup">Popup (show text)</option>
        <option value="internal">Internal path</option>
        <option value="external">External link</option>
      </select>
      <input name="action_value" id="action_value" class="form-control" placeholder="For internal: /customer/rewards  OR external: https://example.com" value="{{ old('action_value') }}">
      <div class="form-text" id="actionHelp">For popup you can leave action_value empty and fill the Body below.</div>
    </div>

    <div class="mb-2">
      <label>Body (popup content)</label>
      <textarea name="body" class="form-control" rows="4">{{ old('body') }}</textarea>
    </div>

    <input type="hidden" name="is_active" value="0">

<div class="form-check mb-3">
  <!-- changed id to is_active_chk to avoid possible conflicts -->
  <input type="checkbox"
         class="form-check-input"
         id="is_active_chk"
         name="is_active"
         value="1"
         {{ old('is_active', true) ? 'checked' : '' }}>
  <label class="form-check-label" for="is_active_chk">Active</label>
</div>

    <div class="mb-2">
      <label>Publish at (optional)</label>
      <input type="datetime-local" name="published_at" class="form-control" value="{{ old('published_at') }}">
    </div>

    <button type="submit" class="btn btn-primary">Save</button>
  </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){
  const type = document.getElementById('action_type');
  const help = document.getElementById('actionHelp');

  function updateLabel() {
    const v = type.value;
    if (v === 'popup') {
      help.textContent = 'When clicked the announcement will show the popup with title+body.';
    } else if (v === 'internal') {
      help.textContent = 'Enter an internal path starting with /. Example: /customer/rewards';
    } else {
      help.textContent = 'Enter a full external URL. Example: https://example.com';
    }
  }
  type.addEventListener('change', updateLabel);
  updateLabel();
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const input = document.getElementById('announcementImage');
  const previewWrapper = document.getElementById('announcementPreviewWrapper');
  const previewImg = document.getElementById('announcementPreview');
  const removeBtn = document.getElementById('removePreviewBtn');

  function showPreview(file) {
    if (!file) {
      previewWrapper.style.display = 'none';
      previewImg.src = '#';
      return;
    }
    const url = URL.createObjectURL(file);
    previewImg.src = url;
    previewWrapper.style.display = 'block';
  }

  // on file select
  input?.addEventListener('change', function(e) {
    const f = this.files && this.files[0];
    if (f) {
      // optional: quick client-side validation
      if (!f.type.startsWith('image/')) {
        alert('Please select an image file.');
        this.value = '';
        showPreview(null);
        return;
      }
      showPreview(f);
    } else {
      showPreview(null);
    }
  });

  // remove preview (clear file input)
  removeBtn?.addEventListener('click', function() {
    input.value = '';               // clears the file input
    showPreview(null);              // hide preview
  });

  // if you want to show server-side image when editing, you can set previewSrc from server
  // e.g. if window.announcementImageUrl is set, show it:
  if (typeof window.announcementImageUrl !== 'undefined' && window.announcementImageUrl) {
    previewImg.src = window.announcementImageUrl;
    previewWrapper.style.display = 'block';
  }
});
</script>
@endpush
@endsection
