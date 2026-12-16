@extends('admin.layout')
@section('title', 'Accounts · Offcut')
@section('adminContent')
    <div class="d-flex align-items-end justify-content-between gap-3 flex-wrap mb-4">
        <h1 class="mb-0">Accounts</h1>
        <p class="text-body-secondary mb-0">{{ $users->total() }} {{ Str::plural('account', $users->total()) }}</p>
    </div>

    <div class="oc-table-panel mb-3">
        <table class="table align-middle oc-stack-table mb-0">
            <thead>
                <tr><th scope="col">User</th><th scope="col">Faculty</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Action</span></th></tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <th scope="row">
                            <a href="{{ route('profiles.show', $user) }}">{{ $user->name }}</a>
                            <span class="d-block text-body-secondary fw-normal small text-break">{{ $user->email }}</span>
                        </th>
                        <td data-label="Faculty">{{ $user->faculty->name }}</td>
                        <td data-label="Status">
                            <span class="badge rounded-pill oc-status {{ $user->is_blocked ? 'oc-status-cancelled' : 'oc-status-available' }}">{{ $user->is_blocked ? 'Blocked' : 'Active' }}</span>
                        </td>
                        <td class="text-lg-end">
                            @if (!$user->is_blocked && auth()->id() !== $user->id)
                                <form method="post" action="{{ route('admin.users.update', $user) }}"
                                      onsubmit="return confirm('Block this account from participating?')">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-outline-secondary oc-btn-danger-quiet" aria-label="Block {{ $user->name }}">Block account</button>
                                </form>
                            @elseif (auth()->id() === $user->id)
                                <span class="text-body-secondary small">Current account</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
@endsection
