@extends('layouts.app')

@section('content')
<div class="row">
	<div class="col-lg-12">
		<div class="card no-export">
		    <div class="card-header d-flex align-items-center">
				<span class="panel-title">{{ _lang('Member Groups') }}</span>

				<div class="ml-auto">
					<a class="btn btn-primary btn-xs" href="{{ route('member_groups.create', request()->tenant->slug) }}">
						<i class="ti-plus mr-1"></i>{{ _lang('Add New Group') }}
					</a>
				</div>
			</div>
			<div class="card-body">
				<table id="member_groups_table" class="table table-bordered">
					<thead>
					    <tr>
							<th>{{ _lang('Group Code') }}</th>
						    <th>{{ _lang('Group Name') }}</th>
							<th>{{ _lang('Leader') }}</th>
							<th>{{ _lang('Members') }}</th>
							<th>{{ _lang('Branch') }}</th>
							<th>{{ _lang('Status') }}</th>
							<th class="text-center">{{ _lang('Action') }}</th>
					    </tr>
					</thead>
					<tbody>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>
@endsection

@section('js-script')
<script>
(function ($) {
	"use strict";

	$('#member_groups_table').DataTable({
		processing: true,
		serverSide: true,
		ajax: _tenant_url + '/member_groups/get_table_data',
		"columns" : [
			{ data : 'group_code', name : 'group_code' },
			{ data : 'name', name : 'name' },
			{ data : 'leader.name', name : 'leader.name' },
			{ data : 'members_count', name : 'members_count' },
			{ data : 'branch.name', name : 'branch.name' },
			{ data : 'status', name : 'status' },
			{ data : "action", name : "action" },
		],
		responsive: true,
		"bStateSave": true,
		"bAutoWidth":false,
		"ordering": false,
		"language": {
		   "decimal":        "",
		   "emptyTable":     "{{ _lang('No Data Found') }}",
		   "info":           "{{ _lang('Showing') }} _START_ {{ _lang('to') }} _END_ {{ _lang('of') }} _TOTAL_ {{ _lang('Entries') }}",
		   "infoEmpty":      "{{ _lang('Showing 0 To 0 Of 0 Entries') }}",
		   "infoFiltered":   "(filtered from _MAX_ total entries)",
		   "infoPostFix":    "",
		   "thousands":      ",",
		   "lengthMenu":     "{{ _lang('Show') }} _MENU_ {{ _lang('Entries') }}",
		   "loadingRecords": "{{ _lang('Loading...') }}",
		   "processing":     "{{ _lang('Processing...') }}",
		   "search":         "{{ _lang('Search') }}",
		   "zeroRecords":    "{{ _lang('No matching records found') }}",
		   "paginate": {
			  "first":      "{{ _lang('First') }}",
			  "last":       "{{ _lang('Last') }}",
			  "previous": 	"<i class='ti-angle-left'></i>",
        	  "next" : 		"<i class='ti-angle-right'></i>",
		  }
		},
		drawCallback: function () {
			$(".dataTables_paginate > .pagination").addClass("pagination-bordered");
		}
	});

})(jQuery);
</script>
@endsection
