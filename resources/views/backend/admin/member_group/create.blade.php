@extends('layouts.app')

@section('content')
<form method="post" class="validate" autocomplete="off" action="{{ route('member_groups.store', request()->tenant->slug) }}">
	@csrf
	<div class="row">
		<div class="col-lg-8">
			<div class="card">
				<div class="card-header">
					<span class="header-title">{{ _lang('Add New Group') }}</span>
				</div>
				<div class="card-body">
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Group Name') }}</label>
								<input type="text" class="form-control" name="name" value="{{ old('name') }}" required>
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Group Code') }}</label>
								<input type="text" class="form-control" name="group_code" value="{{ old('group_code') }}">
							</div>
						</div>

						@if(auth()->user()->user_type == 'admin')
						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Branch') }}</label>
								<select class="form-control select2 auto-select" data-selected="{{ auth()->user()->branch_id }}" name="branch_id">
									<option value="">{{ get_tenant_option('default_branch_name', 'Main Branch') }}</option>
									@foreach(\App\Models\Branch::all() as $branch)
									<option value="{{ $branch->id }}">{{ $branch->name }}</option>
									@endforeach
                                </select>
							</div>
						</div>
						@endif

						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Group Leader') }}</label>
								<select class="form-control select2" name="leader_id">
									<option value="">{{ _lang('Select Leader') }}</option>
									@foreach(\App\Models\Member::all() as $member)
									<option value="{{ $member->id }}" {{ old('leader_id') == $member->id ? 'selected' : '' }}>
										{{ $member->name }} ({{ $member->member_no }})
									</option>
									@endforeach
                                </select>
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Formation Date') }}</label>
								<input type="text" class="form-control datepicker" name="formation_date" value="{{ old('formation_date') }}">
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Meeting Frequency') }}</label>
								<select class="form-control" name="meeting_frequency">
									<option value="">{{ _lang('Select Frequency') }}</option>
									<option value="Weekly" {{ old('meeting_frequency') == 'Weekly' ? 'selected' : '' }}>{{ _lang('Weekly') }}</option>
									<option value="Bi-Weekly" {{ old('meeting_frequency') == 'Bi-Weekly' ? 'selected' : '' }}>{{ _lang('Bi-Weekly') }}</option>
									<option value="Monthly" {{ old('meeting_frequency') == 'Monthly' ? 'selected' : '' }}>{{ _lang('Monthly') }}</option>
									<option value="Quarterly" {{ old('meeting_frequency') == 'Quarterly' ? 'selected' : '' }}>{{ _lang('Quarterly') }}</option>
								</select>
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Meeting Day') }}</label>
								<select class="form-control" name="meeting_day">
									<option value="">{{ _lang('Select Day') }}</option>
									<option value="Monday" {{ old('meeting_day') == 'Monday' ? 'selected' : '' }}>{{ _lang('Monday') }}</option>
									<option value="Tuesday" {{ old('meeting_day') == 'Tuesday' ? 'selected' : '' }}>{{ _lang('Tuesday') }}</option>
									<option value="Wednesday" {{ old('meeting_day') == 'Wednesday' ? 'selected' : '' }}>{{ _lang('Wednesday') }}</option>
									<option value="Thursday" {{ old('meeting_day') == 'Thursday' ? 'selected' : '' }}>{{ _lang('Thursday') }}</option>
									<option value="Friday" {{ old('meeting_day') == 'Friday' ? 'selected' : '' }}>{{ _lang('Friday') }}</option>
									<option value="Saturday" {{ old('meeting_day') == 'Saturday' ? 'selected' : '' }}>{{ _lang('Saturday') }}</option>
									<option value="Sunday" {{ old('meeting_day') == 'Sunday' ? 'selected' : '' }}>{{ _lang('Sunday') }}</option>
								</select>
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Meeting Time') }}</label>
								<input type="time" class="form-control" name="meeting_time" value="{{ old('meeting_time') }}">
							</div>
						</div>

						<div class="col-md-12">
							<div class="form-group">
								<label class="control-label">{{ _lang('Meeting Location') }}</label>
								<input type="text" class="form-control" name="meeting_location" value="{{ old('meeting_location') }}">
							</div>
						</div>

						<div class="col-md-12">
							<div class="form-group">
								<label class="control-label">{{ _lang('Description') }}</label>
								<textarea class="form-control" name="description" rows="4">{{ old('description') }}</textarea>
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Status') }}</label>
								<select class="form-control" name="status" required>
									<option value="1" {{ old('status', 1) == 1 ? 'selected' : '' }}>{{ _lang('Active') }}</option>
									<option value="0" {{ old('status') == 0 ? 'selected' : '' }}>{{ _lang('Inactive') }}</option>
								</select>
							</div>
						</div>

						<div class="col-md-12">
							<div class="form-group">
								<button type="submit" class="btn btn-primary">{{ _lang('Save Group') }}</button>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</form>
@endsection
