<section class="mt-5">
    <h2 class="h4 mb-3">{{ __('Items offered by :name', ['name' => $user->name]) }}</h2>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xxl-4 g-4 mb-4">
        @forelse ($profileItems as $item)
            <div class="col">@include('items.card')</div>
        @empty
            <p>{{ __('No items offered yet.') }}</p>
        @endforelse
    </div>
    {{ $profileItems->links() }}
</section>
