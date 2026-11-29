@php($employee = $employee ?? null)
@php($isEditing = $isEditing ?? $employee !== null)
@php($roleOptions = $roleOptions ?? ($isEditing ? $roles : ($assignableRoles ?? $roles)))
@php($formErrors = $formErrors ?? $errors)
@php($fieldPrefix = $fieldPrefix ?? 'employee')
@php($useOldInput = $useOldInput ?? true)

@if($formErrors->any())
    <div class="employee-form-errors" role="alert" tabindex="-1" aria-labelledby="{{ $fieldPrefix }}-error-title">
        <h2 id="{{ $fieldPrefix }}-error-title"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> Periksa kembali isian berikut</h2>
        <ul>@foreach($formErrors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="employee-form-layout">
    <section class="employee-form-card employee-profile-card" aria-labelledby="{{ $fieldPrefix }}-profile-title">
        <div class="employee-form-section-heading">
            <span class="employee-form-icon" aria-hidden="true"><i class="fas fa-id-card"></i></span>
            <div>
                <h2 id="{{ $fieldPrefix }}-profile-title">Profil pegawai</h2>
                <p>Informasi yang digunakan untuk mengenali akun.</p>
            </div>
        </div>

        <div class="employee-photo-row">
            <div class="employee-photo-wrap">
                <span class="employee-photo" aria-hidden="true">
                    <img id="{{ $fieldPrefix }}-photo-preview" data-employee-photo-preview src="{{ $employee->avatar ?? '' }}" alt="" @if(!$employee?->avatar) hidden @endif>
                    <span id="{{ $fieldPrefix }}-photo-fallback" data-employee-photo-fallback @if($employee?->avatar) hidden @endif>{{ mb_strtoupper(mb_substr($useOldInput ? old('name', $employee->name ?? 'P') : ($employee->name ?? 'P'), 0, 1)) }}</span>
                </span>
                <label class="employee-photo-action" title="Pilih foto profil">
                    <i class="fas fa-camera" aria-hidden="true"></i>
                    <span class="employee-sr-only">Pilih foto profil</span>
                    <input id="{{ $fieldPrefix }}-photo-input" type="file" name="profile_photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-label="Pilih foto profil, JPG, PNG, atau WebP, maksimal 2 MB" aria-describedby="{{ $fieldPrefix }}-photo-help" data-crop-input data-preview="{{ $fieldPrefix }}-photo-preview" data-fallback="{{ $fieldPrefix }}-photo-fallback" data-remove="{{ $fieldPrefix }}-remove-photo">
                </label>
                <label class="employee-photo-action employee-photo-remove" title="Hapus foto profil" data-remove-photo-control @if(!$employee?->avatar) hidden @endif>
                    <i class="fas fa-trash-can" aria-hidden="true"></i>
                    <span class="employee-sr-only">Hapus foto profil</span>
                    <input type="checkbox" name="remove_profile_photo" value="1" id="{{ $fieldPrefix }}-remove-photo" aria-label="Hapus foto profil saat ini">
                </label>
            </div>
            <div class="employee-photo-copy">
                <strong>Foto profil</strong>
                <p id="{{ $fieldPrefix }}-photo-help">JPG, PNG, atau WebP. Maksimal 2 MB. Anda dapat mengatur potongan sebelum menyimpan.</p>
                @if($formErrors->has('profile_photo'))<span class="employee-field-error">{{ $formErrors->first('profile_photo') }}</span>@endif
            </div>
        </div>

        <div class="employee-form-fields">
            <div class="employee-field">
                <label for="{{ $fieldPrefix }}-name">Nama lengkap <b aria-hidden="true">*</b></label>
                <div class="employee-input-wrap"><i class="fas fa-user" aria-hidden="true"></i><input id="{{ $fieldPrefix }}-name" type="text" name="name" value="{{ $useOldInput ? old('name', $employee->name ?? '') : ($employee->name ?? '') }}" maxlength="100" autocomplete="name" placeholder="Nama pegawai" required @class(['is-invalid' => $formErrors->has('name')]) @if($formErrors->has('name'))aria-describedby="{{ $fieldPrefix }}-name-error"@endif></div>
                @if($formErrors->has('name'))<span class="employee-field-error" id="{{ $fieldPrefix }}-name-error">{{ $formErrors->first('name') }}</span>@endif
            </div>

            <div class="employee-field">
                <label for="{{ $fieldPrefix }}-email">Alamat email <b aria-hidden="true">*</b></label>
                <div class="employee-input-wrap"><i class="fas fa-envelope" aria-hidden="true"></i><input id="{{ $fieldPrefix }}-email" type="email" name="email" value="{{ $useOldInput ? old('email', $employee->email ?? '') : ($employee->email ?? '') }}" autocomplete="email" placeholder="nama@contoh.com" required @class(['is-invalid' => $formErrors->has('email')]) @if($formErrors->has('email'))aria-describedby="{{ $fieldPrefix }}-email-error"@endif></div>
                @if($formErrors->has('email'))<span class="employee-field-error" id="{{ $fieldPrefix }}-email-error">{{ $formErrors->first('email') }}</span>@endif
            </div>

            <div class="employee-field employee-field-wide">
                <label for="{{ $fieldPrefix }}-role">Role akses <b aria-hidden="true">*</b></label>
                <div class="employee-input-wrap"><i class="fas fa-user-shield" aria-hidden="true"></i><select id="{{ $fieldPrefix }}-role" name="role_id" required @class(['is-invalid' => $formErrors->has('role_id')]) aria-describedby="{{ $fieldPrefix }}-role-help{{ $formErrors->has('role_id') ? ' ' . $fieldPrefix . '-role-error' : '' }}"><option value="">Pilih role untuk pegawai</option>@foreach($roleOptions as $role)<option value="{{ $role->id }}" @selected((string) ($useOldInput ? old('role_id', $employee->role_id ?? '') : ($employee->role_id ?? '')) === (string) $role->id)>{{ $role->name }}</option>@endforeach</select></div>
                <small id="{{ $fieldPrefix }}-role-help">Role menentukan menu dan tindakan yang dapat diakses pegawai.</small>
                @if($formErrors->has('role_id'))<span class="employee-field-error" id="{{ $fieldPrefix }}-role-error">{{ $formErrors->first('role_id') }}</span>@endif
            </div>
        </div>
    </section>

    <section class="employee-form-card employee-security-card" aria-labelledby="{{ $fieldPrefix }}-security-title">
        <div class="employee-form-section-heading">
            <span class="employee-form-icon employee-form-icon-security" aria-hidden="true"><i class="fas fa-shield-halved"></i></span>
            <div>
                <h2 id="{{ $fieldPrefix }}-security-title">Keamanan akun</h2>
                <p>{{ $isEditing ? 'Ganti kata sandi hanya jika diperlukan.' : 'Buat kata sandi awal untuk akun pegawai.' }}</p>
            </div>
        </div>

        <div class="employee-form-fields employee-security-fields">
            <div class="employee-field">
                <label for="{{ $fieldPrefix }}-password">{{ $isEditing ? 'Kata sandi baru' : 'Kata sandi' }} @unless($isEditing)<b aria-hidden="true">*</b>@endunless</label>
                <div class="employee-input-wrap employee-password-wrap"><i class="fas fa-key" aria-hidden="true"></i><input id="{{ $fieldPrefix }}-password" type="password" name="password" minlength="6" autocomplete="new-password" placeholder="{{ $isEditing ? 'Kosongkan jika tidak diubah' : 'Minimal 6 karakter' }}" @required(!$isEditing) @class(['is-invalid' => $formErrors->has('password')]) aria-describedby="{{ $fieldPrefix }}-password-help{{ $formErrors->has('password') ? ' ' . $fieldPrefix . '-password-error' : '' }}"><button type="button" class="employee-password-toggle" data-password-toggle="{{ $fieldPrefix }}-password" aria-label="Tampilkan kata sandi" aria-pressed="false"><i class="fas fa-eye" aria-hidden="true"></i></button></div>
                <small id="{{ $fieldPrefix }}-password-help">{{ $isEditing ? 'Biarkan kosong untuk mempertahankan kata sandi saat ini.' : 'Gunakan minimal 6 karakter.' }}</small>
                @if($formErrors->has('password'))<span class="employee-field-error" id="{{ $fieldPrefix }}-password-error">{{ $formErrors->first('password') }}</span>@endif
            </div>

            <div class="employee-field">
                <label for="{{ $fieldPrefix }}-password-confirmation">Konfirmasi kata sandi @unless($isEditing)<b aria-hidden="true">*</b>@endunless</label>
                <div class="employee-input-wrap employee-password-wrap"><i class="fas fa-lock" aria-hidden="true"></i><input id="{{ $fieldPrefix }}-password-confirmation" type="password" name="password_confirmation" minlength="6" autocomplete="new-password" placeholder="Ulangi kata sandi" @required(!$isEditing) @if($formErrors->has('password_confirmation'))aria-describedby="{{ $fieldPrefix }}-password-confirmation-error"@endif><button type="button" class="employee-password-toggle" data-password-toggle="{{ $fieldPrefix }}-password-confirmation" aria-label="Tampilkan konfirmasi kata sandi" aria-pressed="false"><i class="fas fa-eye" aria-hidden="true"></i></button></div>
                @if($formErrors->has('password_confirmation'))<span class="employee-field-error" id="{{ $fieldPrefix }}-password-confirmation-error">{{ $formErrors->first('password_confirmation') }}</span>@endif
            </div>
        </div>

        @unless($isEditing)
            <div class="employee-security-note"><i class="fas fa-circle-info" aria-hidden="true"></i><p>Foto dan informasi pegawai tersimpan pada usaha ini. Pegawai dapat memperbarui foto profilnya sendiri setelah masuk.</p></div>
        @endunless
    </section>
</div>
