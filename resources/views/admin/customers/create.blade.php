@extends('layout.admin.layout')
@section('content')
@php
$isEdit = isset($customer);
@endphp
@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif


<div class="page-content h-100">
    <div class="container-fluid h-100 d-flex flex-column">
        <div class="row flex-grow-1">
            <div class="col-12">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
            </div>
        </div>
        <div class="row flex-grow-1">
            <div class="col-12">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">{{ $isEdit ? 'Edit Customer' : 'Add New Customer' }}</h5>

                    </div>
                    <div class="card-body d-flex flex-column agent-profile">
                        <form class="row gy-2 gx-4" action="{{ $isEdit ? route('admin.customers.update', $customer->id) : route('admin.customers.store') }}" method="post">
                            @csrf
                            @if($isEdit) @method('PUT') @endif
                            <div class="col-md-4 mb-2">
                                <label for="name" class="form-label h5">Name<span class="text-danger ms-1">*</span></label>
                                <input type="text" name="name" id="name"
                                    class="form-control @error('name') is-invalid @enderror"
                                    value="{{ old('name', $customer->name ?? '') }}">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-2">
                                <label for="business_name" class="form-label h5">Business Name<span class="text-danger ms-1">*</span></label>
                                <input type="text" name="business_name" id="business_name"
                                    class="form-control @error('business_name') is-invalid @enderror"
                                    value="{{ old('business_name', $customer->business_name ?? '') }}">
                                @error('business_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-2">
                                <label for="username" class="form-label h5">Username<span class="text-danger ms-1">*</span></label>
                                <input type="text" name="username" id="username" readonly
                                    class="form-control @error('username') is-invalid @enderror"
                                    value="{{ old('username', $customer->username ?? '') }}">
                                @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-2">
                                <label for="userphone" class="form-label h5">Userphone<span class="text-danger ms-1">*</span></label>
                                <input type="text" name="userphone" id="userphone"
                                    class="form-control @error('userphone') is-invalid @enderror"
                                    value="{{ old('userphone', $customer->userphone ?? '') }}"
                                    maxlength="10"
                                    pattern="\d{10}"
                                    oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0,10);"
                                    placeholder="Enter 10 digit number">
                                @error('userphone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>


                            <div class="col-md-4 mb-2">
                                <label for="password" class="form-label h5">
                                    Password
                                    @if(!$isEdit)
                                        <span class="text-danger">*</span>
                                    @endif
                                </label>

                                <input type="password" name="password" id="password"
                                    class="form-control @error('password') is-invalid @enderror">
                                    <small class="text-info">Keep empty for no change</small>
                                @error('password')<div class="invalid-
                                feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4 mb-2">
                                <label for="phone_number" class="form-label h5">Phone Number</label>
                                <input type="text" name="phone_number" id="phone_number"
                                    class="form-control @error('phone_number') is-invalid @enderror"
                                    value="{{ old('phone_number', $customer->phone_number ?? '') }}"
                                    maxlength="10"
                                    pattern="\d{10}"
                                    oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0,10);"
                                    placeholder="Enter 10 digit number">
                                @error('phone_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-2">
                                <label for="whatsapp_number" class="form-label h5">Whatsapp Number</label>
                                <input type="text" name="whatsapp_number" id="whatsapp_number"
                                    class="form-control @error('whatsapp_number') is-invalid @enderror"
                                    value="{{ old('whatsapp_number', $customer->whatsapp_number ?? '') }}"
                                    maxlength="10"
                                    pattern="\d{10}"
                                    oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0,10);"
                                    placeholder="Enter 10 digit number">
                                @error('whatsapp_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-2">
                                <label for="email" class="form-label h5">Email</label>
                                <input type="email" name="email" id="email"
                                    class="form-control @error('email') is-invalid @enderror"
                                    value="{{ old('email', $customer->email ?? '') }}">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-2">
                                <label for="business_tagline" class="form-label h5">Business Tagline</label>
                                <input type="text" name="business_tagline" id="business_tagline"
                                    class="form-control @error('business_tagline') is-invalid @enderror"
                                    value="{{ old('business_tagline', $customer->business_tagline ?? '') }}">
                                @error('business_tagline')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-2">
                                <label for="instagram_id" class="form-label h5">Instagram Id</label>
                                <input type="text" name="instagram_id" id="instagram_id"
                                    class="form-control @error('instagram_id') is-invalid @enderror"
                                    value="{{ old('instagram_id', $customer->instagram_id ?? '') }}">
                                @error('instagram_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-2">
                                <label for="google_map_url" class="form-label h5">Google Map Url</label>
                                <input type="text" name="google_map_url" id="google_map_url"
                                    class="form-control @error('google_map_url') is-invalid @enderror"
                                    value="{{ old('google_map_url', $customer->google_map_url ?? '') }}">
                                @error('google_map_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-2">
                                <label for="youtube_url" class="form-label h5">Youtube Url</label>
                                <input type="text" name="youtube_url" id="youtube_url"
                                    class="form-control @error('youtube_url') is-invalid @enderror"
                                    value="{{ old('youtube_url', $customer->youtube_url ?? '') }}">
                                @error('youtube_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>


                            {{-- inside your form grid --}}

                            @php
                            $curDisposition = old('disposition', $status->disposition ?? '');
                            $curRemark      = old('remark',      $status->remark ?? '');
                            @endphp

                            <div class="col-12">
                            <div class="row g-2 align-items-end">

                                <div class="col-md-3">
                                <label class="form-label h6 mb-1">
                                    Disposition <span class="text-danger">*</span>
                                </label>
                                <select name="disposition" class="form-select form-select-sm @error('disposition') is-invalid @enderror">
                                    <option value="">Select Disposition</option>
                                    @foreach(($dispositionOptions ?? []) as $opt)
                                    @php
                                        $bg = $dispositionColors[$opt] ?? '#f1f1f1';
                                        $sel = $curDisposition === $opt ? 'selected' : '';
                                    @endphp
                                    <option value="{{ $opt }}" {{ $sel }} style="background: {{ $bg }}; color:#000;">
                                        {{ $opt }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('disposition')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                <label class="form-label h6 mb-1">Remark</label>
                                <input type="text"
                                        name="remark"
                                        class="form-control form-control-sm @error('remark') is-invalid @enderror"
                                        value="{{ $curRemark }}"
                                        placeholder="Short note…">
                                @error('remark')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                            </div>
                            </div>


                            <div class="form-group text-end">
                                <button type="submit" class="btn btn-primary"> {{ $isEdit ? 'Update' : 'Submit' }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.getElementById('business_name').addEventListener('input', function() {
        let username = slugify(this.value);
        document.getElementById('username').value = username;
    });

    function slugify(text) {
        return text
            .toString()                // convert to string
            .normalize('NFD')          // normalize accented characters
            .replace(/[\u0300-\u036f]/g, '') // remove diacritics
            .toLowerCase()             // lowercase
            .trim()                    // remove spaces around
            .replace(/[^a-z0-9\s-]/g, '') // remove invalid chars
            .replace(/\s+/g, '-')      // replace spaces with -
            .replace(/-+/g, '-');      // collapse multiple -
    }

</script>
@endpush
@endsection
