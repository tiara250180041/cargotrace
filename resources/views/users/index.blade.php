@extends('layouts.app')
@section('title', 'Users')
@section('heading', 'Users')

@section('content')
<div class="card">
    <table class="min-w-full divide-y divide-slate-100">
        <thead class="bg-slate-50"><tr><th class="th">Name</th><th class="th">Email</th><th class="th">Role</th><th class="th">Active</th><th class="th"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($users as $u)
                <tr>
                    <td class="td font-medium">
                        {{-- inputs in this row reference this form with the `form` attribute (a <form> cannot wrap <td> cells) --}}
                        <form id="user-form-{{ $u->id }}" method="POST" action="{{ route('users.update', $u) }}">@csrf @method('PATCH')</form>
                        {{ $u->name }}
                    </td>
                    <td class="td">{{ $u->email }}</td>
                    <td class="td"><select form="user-form-{{ $u->id }}" name="role" class="input !py-1">@foreach ($roles as $r)<option value="{{ $r->value }}" @selected($u->role === $r)>{{ $r->label() }}</option>@endforeach</select></td>
                    <td class="td"><select form="user-form-{{ $u->id }}" name="is_active" class="input !py-1"><option value="1" @selected($u->is_active)>Active</option><option value="0" @selected(! $u->is_active)>Disabled</option></select></td>
                    <td class="td text-right"><button form="user-form-{{ $u->id }}" class="btn-secondary !py-1">Save</button></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <x-pagination-info :paginator="$users" />
</div>
@endsection
