@extends('admin.layout')
@section('title', 'Item Reports · Offcut')
@section('adminContent')
    <h1 class="mb-4">Item Reports</h1>

    <div class="vstack gap-3 mb-4">
        @forelse ($reports as $report)
            <article class="card">
                <div class="card-body">
                    <p class="text-body-secondary small mb-1">
                        {{ $report->reviewed_at ? 'Reviewed' : 'Pending' }} · {{ $report->created_at->format('j M Y, H:i') }}
                    </p>
                    <h2 class="h5">
                        @if ($report->item && !$report->item->hidden_at)
                            <a href="{{ route('items.show', $report->item) }}">{{ $report->item_title }}</a>
                        @else
                            {{ $report->item_title }} <span class="badge text-bg-secondary">{{ $report->item ? 'Hidden' : 'Removed' }}</span>
                        @endif
                    </h2>
                    <p class="mb-1">{{ $report->reason->label() }} · Reported by {{ $report->reporter->name }}</p>
                    @if ($report->description)
                        <p class="mb-0 text-break" style="white-space: pre-line">{{ $report->description }}</p>
                    @endif
                    @if (!$report->reviewed_at || ($report->item && !$report->item->hidden_at))
                        <form action="{{ route('admin.reports.update', $report) }}" method="post" class="d-flex flex-wrap gap-2 mt-3">
                            @csrf
                            @method('PATCH')
                            @unless ($report->reviewed_at)
                                <button class="btn btn-outline-secondary" name="action" value="review">Mark reviewed</button>
                            @endunless
                            @if ($report->item && !$report->item->hidden_at)
                                <button class="btn btn-outline-danger" name="action" value="hide">Hide item</button>
                            @endif
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <p>There are no Item Reports.</p>
        @endforelse
    </div>
    {{ $reports->links() }}
@endsection
