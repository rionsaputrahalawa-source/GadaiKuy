@extends('layouts.app')
@section('title',$account->exists ? 'Kelola pengguna' : 'Tambah pengguna')
@section('content')
<a href="{{ route('users.index') }}">Daftar pengguna</a><h1 class="my-4">{{ $account->exists ? 'Kelola pengguna' : 'Tambah pengguna' }}</h1>
<form class="card p-4" style="max-width:42rem" method="post" action="{{ $account->exists ? route('users.update', $account) : route('users.store') }}">@csrf
@if($account->exists) @method('put') @endif
<label class="form-label" for="name">Nama lengkap</label><input required class="form-control mb-3" id="name" name="name" value="{{ old('name', $account->name) }}" maxlength="100">
<label class="form-label" for="email">Alamat email</label><input required class="form-control mb-3" type="email" id="email" name="email" value="{{ old('email', $account->email) }}" maxlength="254" @readonly($account->exists)>
@if($account->exists)
<label for="role" class="form-label">Peran</label><input id="role" class="form-control mb-3" readonly value="{{ ucfirst($account->role) }}">
<label for="status" class="form-label">Status akun</label><select name="is_active" id="status" class="form-select"><option value="1" @selected(old('is_active',$account->is_active) == 1)>Aktif</option><option value="0" @selected(old('is_active',$account->is_active) == 0)>Nonaktif</option></select>
@else
<label class="form-label" for="role">Peran akun</label><select class="form-select mb-3" id="role" name="role">@foreach(['petugas'=>'Petugas','nasabah'=>'Nasabah'] as $value => $label)<option value="{{ $value }}" @selected(old('role') === $value)>{{ $label }}</option>@endforeach</select>
<div id="employee-area"><label class="form-label" for="employee">ID pegawai</label><input class="form-control mb-3" id="employee" name="employee_id" value="{{ old('employee_id') }}" maxlength="32" placeholder="Contoh PTG-002"></div>
<label class="form-label" for="password">Kata sandi awal</label><input class="form-control" type="password" id="password" name="password" required minlength="10" maxlength="72" autocomplete="new-password"><div class="form-text mb-3">Minimal 10 karakter, gunakan huruf dan angka.</div>
<label class="form-label" for="confirm">Konfirmasi kata sandi awal</label><input class="form-control" type="password" id="confirm" name="password_confirmation" required autocomplete="new-password">
@endif
<div class="mt-4"><button class="btn btn-primary">{{ $account->exists ? 'Simpan perubahan' : 'Buat akun' }}</button></div></form>
@endsection
@push('scripts')
@if(!$account->exists)
<script>
const role = document.getElementById('role');
const employee = document.getElementById('employee');
function showEmployeeField() {
    const isStaff = role.value === 'petugas';
    document.getElementById('employee-area').hidden = !isStaff;
    employee.disabled = !isStaff;
    employee.required = isStaff;
}
role.addEventListener('change', showEmployeeField);
showEmployeeField();
</script>
@endif
@endpush
