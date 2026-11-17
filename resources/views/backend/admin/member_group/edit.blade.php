@extends('layouts.app')

@section('content')
<form method="post" class="validate" autocomplete="off" action="{{ route('member_groups.update', [request()->tenant->slug, $group->id]) }}">
	@csrf
	@method('PUT')
	<div class="row">
		<div class="col-lg-8">
			<div class="card">
				<div class="card-header">
					<span class="header-title">{{ _lang('Edit Group') }}</span>
				</div>
				<div class="card-body">
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Group Name') }}</label>
								<input type="text" class="form-control" name="name" value="{{ old('name', $group->name) }}" required>
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Group Code') }}</label>
								<input type="text" class="form-control" name="group_code" value="{{ old('group_code', $group->group_code) }}">
							</div>
						</div>

						@if(auth()->user()->user_type == 'admin')
						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Branch') }}</label>
								<select class="form-control select2 auto-select" data-selected="{{ $group->branch_id }}" name="branch_id">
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
								<select class="form-control select2 auto-select" data-selected="{{ $group->leader_id }}" name="leader_id">
									<option value="">{{ _lang('Select Leader') }}</option>
									@foreach(\App\Models\Member::all() as $member)
									<option value="{{ $member->id }}">
										{{ $member->name }} ({{ $member->member_no }})
									</option>
									@endforeach
                                </select>
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Formation Date') }}</label>
								<input type="text" class="form-control datepicker" name="formation_date" value="{{ old('formation_date', $group->formation_date) }}">
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Meeting Frequency') }}</label>
								<select class="form-control auto-select" data-selected="{{ $group->meeting_frequency }}" name="meeting_frequency">
									<option value="">{{ _lang('Select Frequency') }}</option>
									<option value="Weekly">{{ _lang('Weekly') }}</option>
									<option value="Bi-Weekly">{{ _lang('Bi-Weekly') }}</option>
									<option value="Monthly">{{ _lang('Monthly') }}</option>
									<option value="Quarterly">{{ _lang('Quarterly') }}</option>
								</select>
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Meeting Day') }}</label>
								<select class="form-control auto-select" data-selected="{{ $group->meeting_day }}" name="meeting_day">
									<option value="">{{ _lang('Select Day') }}</option>
									<option value="Monday">{{ _lang('Monday') }}</option>
									<option value="Tuesday">{{ _lang('Tuesday') }}</option>
									<option value="Wednesday">{{ _lang('Wednesday') }}</option>
									<option value="Thursday">{{ _lang('Thursday') }}</option>
									<option value="Friday">{{ _lang('Friday') }}</option>
									<option value="Saturday">{{ _lang('Saturday') }}</option>
									<option value="Sunday">{{ _lang('Sunday') }}</option>
								</select>
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Meeting Time') }}</label>
								<input type="time" class="form-control" name="meeting_time" value="{{ old('meeting_time', $group->meeting_time) }}">
							</div>
						</div>

						<div class="col-md-12">
							<div class="form-group">
								<label class="control-label">{{ _lang('Meeting Location') }}</label>
								<input type="text" class="form-control" name="meeting_location" value="{{ old('meeting_location', $group->meeting_location) }}">
							</div>
						</div>

						<div class="col-md-12">
							<div class="form-group">
								<label class="control-label">{{ _lang('Description') }}</label>
								<textarea class="form-control" name="description" rows="4">{{ old('description', $group->description) }}</textarea>
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label class="control-label">{{ _lang('Status') }}</label>
								<select class="form-control auto-select" data-selected="{{ $group->status }}" name="status" required>
									<option value="1">{{ _lang('Active') }}</option>
									<option value="0">{{ _lang('Inactive') }}</option>
								</select>
							</div>
						</div>

						<div class="col-md-12">
							<div class="form-group">
								<button type="submit" class="btn btn-primary">{{ _lang('Update Group') }}</button>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</form>
@endsection
