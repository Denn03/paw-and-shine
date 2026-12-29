<aside class="admin-sidebar">
    <div class="admin-sidebar-header">
        <a class="brand admin-brand" href="{{ route('admin.dashboard') }}" aria-label="Paw and Shine admin dashboard">
            <x-brand-mark />
            <span>Paw <span class="brand-amp">&amp;</span> Shine<small>STUDIO ADMIN</small></span>
        </a>
        <button class="menu-toggle admin-menu-toggle" type="button" aria-expanded="false" aria-controls="admin-nav" aria-label="Toggle admin navigation" hidden>
            <x-icon name="list" />
        </button>
    </div>
    <div id="admin-nav" class="admin-sidebar-links">
        <nav class="admin-navigation" aria-label="Admin navigation">
            <x-nav-link route="admin.dashboard"><x-icon name="grid" /> Dashboard</x-nav-link>
            <x-nav-link route="admin.appointments.index" match="admin.appointments.*"><x-icon name="calendar3" /> Appointments</x-nav-link>
            <x-nav-link route="admin.services.index" match="admin.services.*"><x-icon name="scissors" /> Services</x-nav-link>
            <x-nav-link route="admin.customers.index" match="admin.customers.*"><x-icon name="people" /> Customers</x-nav-link>
            <x-nav-link route="admin.pets.index" match="admin.pets.*"><x-icon name="paw" /> Pets</x-nav-link>
        </nav>
        <div class="admin-session">
            <div class="admin-account"><x-icon name="person-circle" /><span>{{ auth()->user()->name }}</span></div>
            <a class="nav-link" href="{{ route('home') }}"><x-icon name="box-arrow-up-right" /> View website</a>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="nav-link" type="submit"><x-icon name="box-arrow-right" /> Log out</button>
            </form>
        </div>
    </div>
</aside>
