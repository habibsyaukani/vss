@extends('admin.layouts.app')

@section('title', isset($user) ? 'Edit User' : 'Create User')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <h3><i class="fas fa-user"></i> {{ isset($user) ? 'Edit User' : 'Create User' }}</h3>

            <div class="card mt-3">
                <div class="card-body">
                    <form action="{{ isset($user) ? route('admin.user.update', $user) : route('admin.user.store') }}" method="POST">
                        @csrf
                        @if(isset($user))
                            @method('PUT')
                        @endif

                        <div class="mb-3">
                            <label class="form-label">Name *</label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" 
                                   value="{{ old('name', $user->name ?? '') }}" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Username *</label>
                            <input type="text" name="username" class="form-control @error('username') is-invalid @enderror" 
                                   value="{{ old('username', $user->username ?? '') }}" required>
                            @error('username') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password {{ isset($user) ? '(leave blank to keep current)' : '*' }}</label>
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" 
                                   {{ !isset($user) ? 'required' : '' }}>
                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Confirm Password {{ !isset($user) ? '*' : '' }}</label>
                            <input type="password" name="password_confirmation" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Role *</label>
                            <select name="role" id="userRoleSelect" class="form-control @error('role') is-invalid @enderror" required>
                                <option value="">-- Select Role --</option>
                                <option value="admin" {{ old('role', $user->role ?? '') === 'admin' ? 'selected' : '' }}>Admin</option>
                                <option value="fleet_manager" {{ old('role', $user->role ?? '') === 'fleet_manager' ? 'selected' : '' }}>Fleet Manager</option>
                                <option value="mcc" {{ old('role', $user->role ?? '') === 'mcc' ? 'selected' : '' }}>Tim MCC (Per Area Pit)</option>
                            </select>
                            @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3" id="mccAreaFieldGroup" style="{{ old('role', $user->role ?? '') === 'mcc' ? '' : 'display:none;' }}">
                            <label class="form-label">Area Pit MCC *</label>
                            <select name="mcc_area" id="userMccAreaSelect" class="form-control @error('mcc_area') is-invalid @enderror">
                                <option value="">-- Pilih Area MCC --</option>
                                <option value="UTARA" {{ old('mcc_area', $user->mcc_area ?? '') === 'UTARA' ? 'selected' : '' }}>MCC Utara</option>
                                <option value="SELATAN" {{ old('mcc_area', $user->mcc_area ?? '') === 'SELATAN' ? 'selected' : '' }}>MCC Selatan</option>
                                <option value="JO SELATAN" {{ old('mcc_area', $user->mcc_area ?? '') === 'JO SELATAN' ? 'selected' : '' }}>MCC JO Selatan</option>
                            </select>
                            <small class="text-muted">Akun Tim MCC hanya bisa melihat &amp; mengelola Settingan Fleet (Per PC) pada area pit miliknya.</small>
                            @error('mcc_area') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Status *</label>
                            <select name="status" class="form-control @error('status') is-invalid @enderror" required>
                                <option value="">-- Select Status --</option>
                                <option value="active" {{ old('status', $user->status ?? '') === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $user->status ?? '') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                            @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="{{ route('admin.user.index') }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">{{ isset($user) ? 'Update' : 'Create' }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const roleSel = document.getElementById('userRoleSelect');
    const mccGroup = document.getElementById('mccAreaFieldGroup');
    const mccSel = document.getElementById('userMccAreaSelect');

    function syncMccVisibility() {
        if (!roleSel || !mccGroup || !mccSel) return;
        const isMcc = roleSel.value === 'mcc';
        mccGroup.style.display = isMcc ? '' : 'none';
        mccSel.required = isMcc;
        if (!isMcc) {
            mccSel.value = '';
        }
    }

    if (roleSel) {
        roleSel.addEventListener('change', syncMccVisibility);
        syncMccVisibility();
    }
});
</script>
@endpush
