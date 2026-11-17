@extends('layouts.app')

@section('content')
<div class="row">
	<div class="col-lg-8">
		<div class="card">
			<div class="card-header d-flex align-items-center">
				<span class="panel-title">{{ _lang('Group Details') }}</span>
				<div class="ml-auto">
					<a class="btn btn-warning btn-xs"
						href="{{ route('member_groups.edit', [request()->tenant->slug, $group->id]) }}">
						<i class="ti-pencil-alt"></i> {{ _lang('Edit') }}
					</a>
				</div>
			</div>
			<div class="card-body">
				<table class="table table-bordered">
					<tr>
						<td>{{ _lang('Group Name') }}</td>
						<td>{{ $group->name }}</td>
					</tr>
					<tr>
						<td>{{ _lang('Group Code') }}</td>
						<td>{{ $group->group_code ?? '-' }}</td>
					</tr>
					<tr>
						<td>{{ _lang('Leader') }}</td>
						<td>
							@if($group->leader_id)
							<a href="{{ route('members.show', [request()->tenant->slug, $group->leader_id]) }}">
								{{ $group->leader->name }} ({{ $group->leader->member_no }})
							</a>
							@else
							-
							@endif
						</td>
					</tr>
					<tr>
						<td>{{ _lang('Branch') }}</td>
						<td>{{ $group->branch->name ?? get_tenant_option('default_branch_name', 'Main Branch') }}</td>
					</tr>
					<tr>
						<td>{{ _lang('Formation Date') }}</td>
						<td>{{ $group->formation_date ?? '-' }}</td>
					</tr>
					<tr>
						<td>{{ _lang('Meeting Schedule') }}</td>
						<td>
							@if($group->meeting_frequency)
							{{ $group->meeting_frequency }}
							@if($group->meeting_day)
							on {{ $group->meeting_day }}
							@endif
							@if($group->meeting_time)
							at {{ date('h:i A', strtotime($group->meeting_time)) }}
							@endif
							@else
							-
							@endif
						</td>
					</tr>
					<tr>
						<td>{{ _lang('Meeting Location') }}</td>
						<td>{{ $group->meeting_location ?? '-' }}</td>
					</tr>
					<tr>
						<td>{{ _lang('Description') }}</td>
						<td>{{ $group->description ?? '-' }}</td>
					</tr>
					<tr>
						<td>{{ _lang('Total Members') }}</td>
						<td><strong>{{ $group->members_count }}</strong> &nbsp;&nbsp;
						<a class="btn btn-primary btn-xs" href="{{ route('members.create') }}"><i class="ti-plus mr-1"></i>{{ _lang('Add New Member') }}</a></td>
					</tr>
					<tr>
						<td>{{ _lang('Status') }}</td>
						<td>{!! status($group->status) !!}</td>
					</tr>
					<tr>
						<td>{{ _lang('Created At') }}</td>
						<td>{{ $group->created_at }}</td>
					</tr>
				</table>
			</div>
		</div>
	</div>
</div>

<div class="row mt-4">
	<div class="col-lg-12">
		<div class="card">
			<div class="card-header">
				<span class="panel-title">{{ _lang('Group Members') }}</span>
			</div>
			<div class="card-body">
				@if($group->members->count() > 0)
				<table class="table table-bordered">
					<thead>
						<tr>
							<th>{{ _lang('Member No') }} </th>
							<th>{{ _lang('Name') }}</th>
							<th>{{ _lang('Email') }}</th>
							<th>{{ _lang('Mobile') }}</th>
							<th>{{ _lang('Join Date') }}</th>
							<th class="text-center">{{ _lang('Action') }}</th>
						</tr>
					</thead>
					<tbody>
						@foreach($group->members as $member)
						<tr>
							<td>{{ $member->member_no }}</td>
							<td>
								<a href="{{ route('members.show', [request()->tenant->slug, $member->id]) }}">
									{{ $member->name }}
								</a>
							</td>
							<td>{{ $member->email ?? '-' }}</td>
							<td>{{ $member->mobile ?? '-' }}</td>
							<td>{{ $member->group_join_date ?? '-' }}</td>
							<td class="text-center">
								{{-- <a href="{{ route('members.show', [request()->tenant->slug, $member->id]) }}"
									class="btn btn-primary btn-xs">
									<i class="ti-eye"></i> {{ _lang('View') }}
								</a> --}}

								<div class="dropdown text-center">
									<button class="btn btn-primary btn-xs dropdown-toggle" type="button"
										data-toggle="dropdown">{{ _lang('Action')}}
										&nbsp;</button>
									<div class="dropdown-menu">
										<a class="dropdown-item" href="{{ route('members.edit', $member->id) }}"><i
												class="ti-pencil-alt"></i> {{ _lang('Edit') }}</a>
										<a class="dropdown-item" href="{{ route('members.show', $member->id) }}"><i
												class="ti-eye"></i> {{ _lang('View') }}</a>
										<a class="dropdown-item"
											href="{{ route('member_documents.index', $member->id) }}"><i
												class="ti-files"></i> {{ _lang('Documents') }}</a>
										<form action="{{ route('members.destroy', $member->id) }}" method="post">
											{{ csrf_field()}}
											<input name="_method" type="hidden" value="DELETE">
											<button class="dropdown-item btn-remove" type="submit"><i
													class="ti-trash"></i>{{ _lang('Delete') }}</button>
										</form>
									</div>
								</div>
							</td>
						</tr>
						@endforeach
					</tbody>
				</table>
				@else
				<div class="alert alert-info">
					{{ _lang('No members in this group yet.') }}
				</div>
				@endif
			</div>
		</div>
	</div>
</div>
@endsection