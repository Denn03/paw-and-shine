@push('head')
    <script src="{{ asset('js/admin-editor.js') }}" defer></script>
@endpush
<dialog class="admin-editor-dialog" aria-labelledby="admin-editor-title" data-admin-dialog>
    <header>
        <h2 class="h4 mb-0" id="admin-editor-title">Edit details</h2>
        <button class="btn-close" type="button" aria-label="Close editor" data-editor-close autofocus></button>
    </header>
    <div class="editor-content">
        <p class="form-text editor-feedback" role="status" data-editor-message></p>
        <div data-editor-content></div>
    </div>
</dialog>
