@props(['customer' => null, 'label' => 'Profile picture (optional)', 'required' => false])

<div class="profile-photo-fields">
    <x-profile-avatar :customer="$customer" class="profile-avatar-large" />
    <x-field name="image" :label="$label" type="file" accept="image/jpeg,image/png,image/webp"
        help="JPG, PNG or WebP, up to 4 MB." :required="$required" />
</div>
