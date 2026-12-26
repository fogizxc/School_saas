@extends('layouts.master')
@section('page_title', 'Staff & User Accounts')

@section('page_actions')
    <div class="d-flex align-items-center gap-2">
        <span class="badge badge-champagne mr-2 font-size-xs px-2 py-1">
            <i class="icon-users4 mr-1"></i> {{ $users->count() }} Registered Accounts
        </span>
        @if(Qs::userIsSuperAdmin())
        <a href="{{ route('pins.index') }}" class="btn btn-sm btn-outline-lumora">
            <i class="icon-key mr-1"></i> Security PINs
        </a>
        @endif
    </div>
@endsection

@section('content')

    <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white header-elements-inline py-3" style="border-bottom: 1px solid var(--lumora-grey);">
            <div class="d-flex align-items-center">
                <i class="icon-user-tie mr-2 text-primary font-size-lg"></i>
                <h6 class="card-title font-weight-bold mb-0 text-dark">Staff & System User Directory</h6>
            </div>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body p-3">
            <ul class="nav nav-tabs nav-tabs-highlight mb-3">
                <li class="nav-item">
                    <a href="#all-users" class="nav-link active" data-toggle="tab">
                        <i class="icon-users mr-1"></i> All Users ({{ $users->count() }})
                    </a>
                </li>
                @if($user_types->count() > 0)
                <li class="nav-item dropdown">
                    <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown">
                        <i class="icon-filter3 mr-1"></i> By Role
                    </a>
                    <div class="dropdown-menu dropdown-menu-right shadow-sm">
                        @foreach($user_types as $ut)
                            <a href="#ut-{{ Qs::hash($ut->id) }}" class="dropdown-item" data-toggle="tab">{{ $ut->name }}s</a>
                        @endforeach
                    </div>
                </li>
                @endif
                <li class="nav-item">
                    <a href="#new-user" class="nav-link" data-toggle="tab">
                        <i class="icon-plus2 mr-1"></i> Create New User
                    </a>
                </li>
            </ul>

            <div class="tab-content">
                <!-- All Users Unified Tab -->
                <div class="tab-pane fade show active" id="all-users">
                    @if($users->isEmpty())
                        <div class="lumora-empty-state">
                            <i class="icon-users4"></i>
                            <h5>No User Accounts Found</h5>
                            <p>No user accounts exist in the current institution.</p>
                        </div>
                    @else
                    <div class="table-responsive">
                        <table class="table datatable-button-html5-columns lumora-table table-hover">
                            <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th style="width: 60px;">Photo</th>
                                <th>Name</th>
                                <th>Role</th>
                                <th>Username</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th class="text-right" style="width: 130px;">Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($users as $u)
                                <tr>
                                    <td class="font-weight-semibold text-muted">{{ $loop->iteration }}</td>
                                    <td>
                                        <img class="rounded-circle shadow-sm" style="height: 38px; width: 38px; object-fit: cover; border: 1px solid var(--lumora-grey);" src="{{ $u->photo ?: asset('global_assets/images/user.png') }}" alt="photo">
                                    </td>
                                    <td>
                                        <div class="font-weight-bold text-dark font-size-sm">{{ $u->name }}</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-light border text-dark font-weight-bold px-2 py-1">
                                            {{ ucwords(str_replace('_', ' ', $u->user_type)) }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-light border text-dark font-weight-semibold px-2 py-1" style="font-family: monospace;">
                                            {{ $u->username }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="text-muted font-size-xs">{{ $u->phone ?: '—' }}</span>
                                    </td>
                                    <td>
                                        <span class="text-muted font-size-xs">{{ $u->email ?: '—' }}</span>
                                    </td>
                                    <td class="text-right">
                                        <div class="d-inline-flex align-items-center">
                                            <a href="{{ route('users.show', Qs::hash($u->id)) }}" class="btn btn-xs btn-outline-lumora mr-1" title="View Profile">
                                                <i class="icon-eye"></i>
                                            </a>
                                            <a href="{{ route('users.edit', Qs::hash($u->id)) }}" class="btn btn-xs btn-outline-lumora mr-1" title="Edit User">
                                                <i class="icon-pencil"></i>
                                            </a>
                                            @if(Qs::userIsSuperAdmin())
                                                <div class="dropdown">
                                                    <a href="#" class="btn btn-xs btn-light text-muted" data-toggle="dropdown">
                                                        <i class="icon-more2"></i>
                                                    </a>
                                                    <div class="dropdown-menu dropdown-menu-right shadow-sm">
                                                        <a href="{{ route('users.reset_pass', Qs::hash($u->id)) }}" class="dropdown-item">
                                                            <i class="icon-lock text-warning mr-2"></i> Reset Password
                                                        </a>
                                                        <div class="dropdown-divider"></div>
                                                        <a id="{{ Qs::hash($u->id) }}" onclick="confirmDelete(this.id)" href="#" class="dropdown-item text-danger">
                                                            <i class="icon-trash text-danger mr-2"></i> Delete User
                                                        </a>
                                                        <form method="post" id="item-delete-{{ Qs::hash($u->id) }}" action="{{ route('users.destroy', Qs::hash($u->id)) }}" class="hidden">@csrf @method('delete')</form>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
                <div class="tab-pane fade" id="new-user">
                    <form method="post" enctype="multipart/form-data" class="wizard-form steps-validation ajax-store" action="{{ route('users.store') }}" data-fouc>
                        @csrf
                    <h6>Personal Data</h6>
                        <fieldset>
                            <div class="row">
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label for="user_type"> Select User: <span class="text-danger">*</span></label>
                                        <select required data-placeholder="Select User" class="form-control select" name="user_type" id="user_type">
                                @foreach($user_types as $ut)
                                    <option value="{{ Qs::hash($ut->id) }}">{{ $ut->name }}</option>
                                @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Full Name: <span class="text-danger">*</span></label>
                                        <input value="{{ old('name') }}" required type="text" name="name" placeholder="Full Name" class="form-control">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Address: <span class="text-danger">*</span></label>
                                        <input value="{{ old('address') }}" class="form-control" placeholder="Address" name="address" type="text" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Email address: </label>
                                        <input value="{{ old('email') }}" type="email" name="email" class="form-control" placeholder="your@email.com">
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Username: </label>
                                        <input value="{{ old('username') }}" type="text" name="username" class="form-control" placeholder="Username">
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Phone:</label>
                                        <input value="{{ old('phone') }}" type="text" name="phone" class="form-control" placeholder="+91 98765 43210" >
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Telephone:</label>
                                        <input value="{{ old('phone2') }}" type="text" name="phone2" class="form-control" placeholder="+91 98765 43210" >
                                    </div>
                                </div>

                            </div>

                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Date of Employment:</label>
                                        <input autocomplete="off" name="emp_date" value="{{ old('emp_date') }}" type="text" class="form-control date-pick" placeholder="Select Date...">

                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="password">Password: </label>
                                        <input id="password" type="password" name="password" class="form-control"  >
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="gender">Gender: <span class="text-danger">*</span></label>
                                        <select class="select form-control" id="gender" name="gender" required data-fouc data-placeholder="Choose..">
                                            <option value=""></option>
                                            <option {{ (old('gender') == 'Male') ? 'selected' : '' }} value="Male">Male</option>
                                            <option {{ (old('gender') == 'Female') ? 'selected' : '' }} value="Female">Female</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="nal_id">Nationality: <span class="text-danger">*</span></label>
                                        @php
                                            $defaultNalId = old('nal_id', (optional($nationals->firstWhere('name', 'Indian'))->id ?? 1));
                                        @endphp
                                        <select data-placeholder="Choose..." required name="nal_id" id="nal_id" class="select-search form-control">
                                            <option value=""></option>
                                            @foreach($nationals as $nal)
                                                <option {{ ($defaultNalId == $nal->id ? 'selected' : '') }} value="{{ $nal->id }}">{{ $nal->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                {{--State--}}
                                <div class="col-md-4">
                                    <label for="state_id">State: <span class="text-danger">*</span></label>
                                    <select onchange="getLGA(this.value)" required data-placeholder="Select State" class="select-search form-control" name="state_id" id="state_id">
                                        <option value="">Select State</option>
                                        @foreach($states as $st)
                                            <option {{ (old('state_id') == $st->id ? 'selected' : '') }} value="{{ $st->id }}">{{ $st->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                {{--District--}}
                                <div class="col-md-4">
                                    <label for="lga_id">District: <span class="text-danger">*</span></label>
                                    <select required data-placeholder="Select State First" class="select-search form-control" name="lga_id" id="lga_id">
                                        <option value="">Select State First</option>
                                    </select>
                                </div>
                                {{--BLOOD GROUP--}}
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="bg_id">Blood Group: </label>
                                        <select class="select form-control" id="bg_id" name="bg_id" data-fouc data-placeholder="Choose..">
                                            <option value=""></option>
                                            @foreach($blood_groups as $bg)
                                                <option {{ (old('bg_id') == $bg->id ? 'selected' : '') }} value="{{ $bg->id }}">{{ $bg->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                            </div>

                            <div class="row">
                                {{--PASSPORT--}}
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="d-block">Upload Passport Photo:</label>
                                        <input value="{{ old('photo') }}" accept="image/*" type="file" name="photo" class="form-input-styled" data-fouc>
                                        <span class="form-text text-muted">Accepted Images: jpeg, png. Max file size 2Mb</span>
                                    </div>
                                </div>
                            </div>

                        </fieldset>



                    </form>
                </div>

                @foreach($user_types as $ut)
                    <div class="tab-pane fade" id="ut-{{Qs::hash($ut->id)}}">                         <table class="table datatable-button-html5-columns">
                            <thead>
                            <tr>
                                <th>S/N</th>
                                <th>Photo</th>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($users->where('user_type', $ut->title) as $u)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td><img class="rounded-circle" style="height: 40px; width: 40px;" src="{{ $u->photo }}" alt="photo"></td>
                                    <td>{{ $u->name }}</td>
                                    <td>{{ $u->username }}</td>
                                    <td>{{ $u->phone }}</td>
                                    <td>{{ $u->email }}</td>
                                    <td class="text-center">
                                        <div class="list-icons">
                                            <div class="dropdown">
                                                <a href="#" class="list-icons-item" data-toggle="dropdown">
                                                    <i class="icon-menu9"></i>
                                                </a>

                                                <div class="dropdown-menu dropdown-menu-left">
                                                    {{--View Profile--}}
                                                    <a href="{{ route('users.show', Qs::hash($u->id)) }}" class="dropdown-item"><i class="icon-eye"></i> View Profile</a>
                                                    {{--Edit--}}
                                                    <a href="{{ route('users.edit', Qs::hash($u->id)) }}" class="dropdown-item"><i class="icon-pencil"></i> Edit</a>
                                                @if(Qs::userIsSuperAdmin())

                                                        <a href="{{ route('users.reset_pass', Qs::hash($u->id)) }}" class="dropdown-item"><i class="icon-lock"></i> Reset password</a>
                                                        {{--Delete--}}
                                                        <a id="{{ Qs::hash($u->id) }}" onclick="confirmDelete(this.id)" href="#" class="dropdown-item"><i class="icon-trash"></i> Delete</a>
                                                        <form method="post" id="item-delete-{{ Qs::hash($u->id) }}" action="{{ route('users.destroy', Qs::hash($u->id)) }}" class="hidden">@csrf @method('delete')</form>
                                                @endif

                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach

            </div>
        </div>
    </div>

    {{--Student List Ends--}}

@endsection
