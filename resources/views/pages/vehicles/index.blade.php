<x-layouts.app title="Vehicles for Rent & Sale" description="Browse SUVs, sedans, pickups and commercial vehicles for rent in Addis Ababa. Check availability for your dates and book in under a minute.">
    <x-page-hero
        eyebrow="Our fleet"
        title="Find the right vehicle"
        subtitle="Choose your dates to see what's available. Prices are per day in ETB — weekly and monthly discounts apply automatically."
        :crumbs="['Vehicles' => null]"
    />

    <section id="fleet" class="pb-20 sm:pb-28">
        <div class="container-x">
            <livewire:vehicle-browser />
        </div>
    </section>
</x-layouts.app>
