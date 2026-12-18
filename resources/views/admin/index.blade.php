@extends('admin.layout')
@section('title', __('Item Reports').' · Offcut')
@section('adminContent')
    <h1 class="mb-4">{{ __('Item Reports') }}</h1>

    <div class="vstack gap-3 mb-4">
        @forelse ($reports as $report)
            <article class="card">
                <div class="card-body">
                    <p class="text-body-secondary small mb-1">
                        {{ $report->reviewed_at ? __('Reviewed') : __('Pending') }} · {{ $report->created_at->translatedFormat('j M Y, H:i') }}
                    </p>
                    <h2 class="h5">
                        @if ($report->item && !$report->item->hidden_at)
                            <a href="{{ route('items.show', $report->item) }}">{{ $report->item_title }}</a>
                        @else
                            {{ $report->item_title }} <span class="badge text-bg-secondary">{{ $report->item ? __('Hidden') : __('Removed') }}</span>
                        @endif
                    </h2>
                    <p class="mb-1">{{ $report->reason->label() }} · {{ __('Reported by :name', ['name' => $report->reporter->name]) }}</p>
                    @if ($report->description)
                        <p class="mb-0 text-break" style="white-space: pre-line">{{ $report->description }}</p>
                    @endif
                    @if (!$report->reviewed_at || ($report->item && !$report->item->hidden_at))
                        <form action="{{ route('admin.reports.update', $report) }}" method="post" class="d-flex flex-wrap gap-2 mt-3">
                            @csrf
                            @method('PATCH')
                            @unless ($report->reviewed_at)
                                <button class="btn btn-outline-secondary" name="action" value="review">{{ __('Mark reviewed') }}</button>
                            @endunless
                            @if ($report->item && !$report->item->hidden_at)
                                <button class="btn btn-outline-danger" name="action" value="hide">{{ __('Hide item') }}</button>
                            @endif
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <p>{{ __('There are no Item Reports.') }}</p>
        @endforelse
    </div>
    {{ $reports->links() }}
@endsection
