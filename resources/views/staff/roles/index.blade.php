@extends('layouts.app')

@section('title', 'Staff Roles')

@section('styles')
<style>
  .roles-page .roles-mobile-bar,
  .roles-page .roles-mobile-list { display: none; }

  @media (max-width: 991.98px) {
    .roles-page { overflow-x: hidden; max-width: 100%; }
    .roles-page .app-title { display: none !important; }
    .roles-page .tile {
      background: transparent;
      box-shadow: none;
      border: 0;
      padding: 0;
    }
    .roles-page .roles-desktop-table { display: none !important; }
    .roles-page .roles-mobile-bar,
    .roles-page .roles-mobile-list { display: block; }
    .roles-page .roles-mobile-bar {
      display: flex;
      margin-bottom: 12px;
    }
    .roles-page .roles-mobile-bar .btn {
      flex: 1;
      min-height: 42px;
      border-radius: 10px;
      font-weight: 700;
    }
    .roles-page .role-card {
      background: #fff;
      border: 1px solid #e9ecef;
      border-radius: 12px;
      padding: 12px;
      margin-bottom: 10px;
      box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .roles-page .role-card-top {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 8px;
      margin-bottom: 6px;
    }
    .roles-page .role-card-name { font-weight: 700; }
    .roles-page .role-card-meta { font-size: 0.82rem; color: #6c757d; }
    .roles-page .role-card-actions {
      display: flex;
      gap: 8px;
      margin-top: 10px;
      padding-top: 8px;
      border-top: 1px solid #f0f0f0;
    }
    .roles-page .role-card-actions .btn,
    .roles-page .role-card-actions form { flex: 1; }
    .roles-page .role-card-actions .btn { min-height: 36px; width: 100%; }
  }
</style>
@endsection

@section('content')
<div class="roles-page">
<div class="app-title">
  <div>
    <h1><i class="fa fa-shield"></i> Staff Roles</h1>
    <p>Define roles and permissions for your employees</p>
  </div>
  <a href="{{ route('roles.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i> Create Role</a>
</div>

<div class="roles-mobile-bar d-print-none">
  <a href="{{ route('roles.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i> Create Role</a>
</div>

<div class="row">
  <div class="col-md-12">
    <div class="tile">
      <div class="tile-body">
        <div class="roles-mobile-list">
          @forelse($roles as $role)
            @php $permCount = is_array($role->permissions) ? count($role->permissions) : 0; @endphp
            <div class="role-card">
              <div class="role-card-top">
                <div class="role-card-name">{{ $role->name }}</div>
                <span class="badge badge-info">{{ $permCount }} permissions</span>
              </div>
              <div class="role-card-meta">{{ $role->created_at->format('M d, Y') }}</div>
              <div class="role-card-actions">
                <a href="{{ route('roles.edit', $role->id) }}" class="btn btn-sm btn-info"><i class="fa fa-edit"></i> Edit</a>
                <form action="{{ route('roles.destroy', $role->id) }}" method="POST">
                  @csrf @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">
                    <i class="fa fa-trash"></i> Remove
                  </button>
                </form>
              </div>
            </div>
          @empty
            <p class="text-center text-muted py-4 mb-0">No roles yet.</p>
          @endforelse
        </div>
        <div class="table-responsive roles-desktop-table">
        <table class="table table-hover table-bordered" id="sampleTable">
          <thead>
            <tr>
              <th>Role Name</th>
              <th>Permissions</th>
              <th>Created At</th>
              <th>{{ __('tables.columns.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            @foreach($roles as $role)
                <tr>
                    <td><strong>{{ $role->name }}</strong></td>
                    <td>
                        @if($role->permissions)
                            @php
                                $permissionLabels = collect(config('permissions.groups', []))->flatMap(fn ($group) => $group);
                            @endphp
                            @foreach($role->permissions as $perm)
                                <span class="badge badge-info">{{ $permissionLabels[$perm] ?? ucwords(str_replace('_', ' ', $perm)) }}</span>
                            @endforeach
                        @else
                            <span class="text-muted">No specific permissions</span>
                        @endif
                    </td>
                    <td>{{ $role->created_at->format('M d, Y') }}</td>
                    <td>
                        <a href="{{ route('roles.edit', $role->id) }}" class="btn btn-sm btn-info"><i class="fa fa-edit"></i></a>
                        <form action="{{ route('roles.destroy', $role->id) }}" method="POST" style="display:inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')"><i class="fa fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @endforeach
          </tbody>
        </table>
        </div>
      </div>
    </div>
  </div>
</div>
</div>
@endsection
