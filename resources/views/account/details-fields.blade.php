<div class="form-grid">
    <x-field name="name" label="Full name" :value="$customer?->name" autocomplete="name" maxlength="120" required />
    <x-field name="email" label="Email address" type="email" :value="$customer?->email" autocomplete="email" maxlength="254" required />
    <x-field name="phone" label="Phone number" type="tel" :value="$customer?->phone" autocomplete="tel" maxlength="32" required />
    <x-field name="region" label="Region or state" :value="$customer?->region" autocomplete="address-level1" maxlength="100" required />
    <x-field name="township" label="Township" :value="$customer?->township" autocomplete="address-level2" maxlength="100" required />
    <x-field name="address" label="Address (optional)" :value="$customer?->address" autocomplete="street-address" maxlength="500" />
</div>
