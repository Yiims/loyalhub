@extends('merchant.layouts.app')
@section('title','News Feed')
@section('page-title','News Feed')
@section('content')
<div class="container p-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5>Edit Posts</h5>
    <a href="{{ route('merchant.announcements.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
  </div>

  <form method="POST" action="{{ route('merchant.announcements.update', $announcement->id) }}" enctype="multipart/form-data">
    @csrf

    <div class="mb-3">
      <label class="form-label">Title</label>
      <input name="title" class="form-control" value="{{ old('title', $announcement->title) }}">
      @error('title') <div class="text-danger small">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
      <label class="form-label">Current Image</label>
      <div class="mb-2">
        @if($announcement->image_url)
          <img id="currentImage" src="{{ asset($announcement->image_url) }}" alt="current" style="width:200px;height:105px;object-fit:cover;border-radius:6px;display:block;">
        @else
          <div class="text-muted small">No image uploaded</div>
        @endif
      </div>

      <div class="mb-2">
        <label class="form-label">Replace image</label>
        <input type="file" name="image" id="imageInput" accept="image/*" class="form-control">
        @error('image') <div class="text-danger small">{{ $message }}</div> @enderror
        <div class="form-text">Upload a new image to replace the current one (optional).</div>
      </div>

      <div class="form-check mt-2">
        <input class="form-check-input" type="checkbox" value="1" id="remove_image" name="remove_image">
        <label class="form-check-label" for="remove_image">
          Remove existing image
        </label>
      </div>

      <div id="previewWrapper" class="mt-2" style="display:none;">
        <div class="mb-1 small text-muted">Preview:</div>
        <img id="previewImage" src="#" alt="preview" style="width:200px;height:110px;object-fit:cover;border-radius:6px;display:block;">
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label">Action</label>
      <select name="action_type" id="action_type" class="form-select mb-1">
        <option value="popup" {{ old('action_type', $announcement->action_type) === 'popup' ? 'selected' : '' }}>Popup (show text)</option>
        <option value="internal" {{ old('action_type', $announcement->action_type) === 'internal' ? 'selected' : '' }}>Internal path</option>
        <option value="external" {{ old('action_type', $announcement->action_type) === 'external' ? 'selected' : '' }}>External link</option>
      </select>

      <input name="action_value" id="action_value" class="form-control" placeholder="For internal: /customer/rewards  OR external: https://example.com" 
             value="{{ old('action_value', $announcement->action_value) }}">
      <div class="form-text" id="actionHelp">For popup you can leave action_value empty and fill the Body below.</div>
      @error('action_value') <div class="text-danger small">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
      <label class="form-label">Body (popup content)</label>
      <textarea name="body" class="form-control" rows="5">{{ old('body', $announcement->body) }}</textarea>
      @error('body') <div class="text-danger small">{{ $message }}</div> @enderror
    </div>

    <div class="row g-2 mb-3">
      <div class="col-6">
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
      </div>

      <div class="col-6">
        <label class="form-label">Publish at (optional)</label>
        <input type="datetime-local" name="published_at" class="form-control"
               value="{{ old('published_at', $announcement->published_at ? $announcement->published_at->format('Y-m-d\TH:i') : '') }}">
        @error('published_at') <div class="text-danger small">{{ $message }}</div> @enderror
      </div>
    </div>

    <div class="d-flex gap-2">
      <button class="btn btn-primary">Save changes</button>
      <a href="{{ route('merchant.announcements.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
  </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){
  // update action help text
  const type = document.getElementById('action_type');
  const help = document.getElementById('actionHelp');

  function updateHelp() {
    const v = type.value;
    if (v === 'popup') {
      help.textContent = 'When clicked the announcement will show the popup with title+body.';
    } else if (v === 'internal') {
      help.textContent = 'Enter an internal path starting with /. Example: /customer/rewards';
    } else {
      help.textContent = 'Enter a full external URL. Example: https://example.com';
    }
  }
  type.addEventListener('change', updateHelp);
  updateHelp();

  // image preview
  const imageInput = document.getElementById('imageInput');
  const previewWrapper = document.getElementById('previewWrapper');
  const previewImage = document.getElementById('previewImage');
  const removeCheckbox = document.getElementById('remove_image');
  const currentImage = document.getElementById('currentImage');

  imageInput?.addEventListener('change', function(e){
    const file = this.files && this.files[0];
    if (!file) {
      previewWrapper.style.display = 'none';
      return;
    }
    const url = URL.createObjectURL(file);
    previewImage.src = url;
    previewWrapper.style.display = 'block';
    // if choosing a new file, uncheck remove image
    if (removeCheckbox) removeCheckbox.checked = false;
  });

  // when remove_image checked, hide current image preview
  removeCheckbox?.addEventListener('change', function() {
    if (this.checked) {
      if (currentImage) currentImage.style.opacity = '0.35';
    } else {
      if (currentImage) currentImage.style.opacity = '1';
    }
  });
});
</script>
@endpush
@endsection
