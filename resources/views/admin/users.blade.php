@extends('admin.layout')
@section('title', 'Accounts · Offcut')
@section('adminContent')
    <h1 class="mb-4">Accounts</h1>

    <div class="table-responsive mb-3">
        <table class="table align-middle">
            <thead>
                <tr><th scope="col">User</th><th scope="col">Faculty</th><th scope="col">Status</th><th scope="col">Action</th></tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <th scope="row">
                            <a href="{{ route('profiles.show', $user) }}">{{ $user->name }}</a>
                            <span class="d-block text-body-secondary fw-normal">{{ $user->email }}</span>
                        </th>
                        <td>{{ $user->faculty->name }}</td>
                        <td>{{ $user->is_blocked ? 'Blocked' : 'Active' }}</td>
                        <td>
                            @if (!$user->is_blocked && auth()->id() !== $user->id)
                                <form method="post" action="{{ route('admin.users.update', $user) }}"
                                      onsubmit="return confirm('Block this account from participating?')">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-outline-danger" aria-label="Block {{ $user->name }}">Block account</button>
                                </form>
                            @elseif (auth()->id() === $user->id)
                                Current account
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
@endsection
