@extends('layouts.app')

@section('title', 'Roles')
@section('subtitle', 'Group permissions into roles you can give to people.')

@section('actions')
    @can('roles.create')
        <a href="{{ route('admin.roles.create') }}" class="btn btn-primary"><i class="ri-add-line"></i> New role</a>
    @endcan
@endsection

@section('content')
    <section class="panel">
        @if ($roles->isEmpty())
            <div class="empty empty--lg">
                <i class="ri-shield-user-line"></i>
                <strong>No roles yet</strong>
                <span>Create a role and choose what it can do.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Role</th>
                            <th scope="col">Permissions</th>
                            <th scope="col" class="num">Users</th>
                            <th scope="col">Updated</th>
                            <th scope="col" class="actions"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($roles as $role)
                            @php $locked = $role->name === $superAdmin; @endphp
                            <tr>
                                <td>
                                    <span class="cell-title">
                                        {{ $role->name }}
                                        @if ($locked) <span class="chip chip--primary ms-1"><i class="ri-lock-line"></i> Built in</span> @endif
                                    </span>
                                </td>
                                <td>
                                    @if ($locked)
                                        <span class="chip chip--ok">All permissions</span>
                                    @else
                                        <span class="cell-title">{{ $role->permissions_count }} <span class="text-muted fw-normal">of {{ $totalPermissions }}</span></span>
                                    @endif
                                </td>
                                <td class="num">{{ $role->users_count }}</td>
                                <td><span class="cell-sub">{{ $role->updated_at?->diffForHumans() }}</span></td>
                                <td class="actions">
                                    @unless ($locked)
                                        @can('roles.update')
                                            <a href="{{ route('admin.roles.edit', $role) }}" class="icon-btn-sm" title="Edit" aria-label="Edit {{ $role->name }}"><i class="ri-pencil-line"></i></a>
                                        @endcan
                                        @can('roles.delete')
                                            <form method="POST" action="{{ route('admin.roles.destroy', $role) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="icon-btn-sm icon-btn-sm--danger" title="Delete" aria-label="Delete {{ $role->name }}"
                                                    data-confirm="Delete role {{ $role->name }}?"><i class="ri-delete-bin-line"></i></button>
                                            </form>
                                        @endcan
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
