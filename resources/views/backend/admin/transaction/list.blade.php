@extends('layouts.app')
@section('content')
<div class="row">
	<div class="col-lg-12">
		<div class="card no-export">
		    <div class="card-header d-flex align-items-center">
				<span class="panel-title">{{ _lang('Transaction History') }}</span>
				<a class="btn btn-primary btn-xs ml-auto" href="{{ route('transactions.create') }}"><i class="ti-plus"></i>&nbsp;{{ _lang('Add New') }}</a>
			</div>
			<div class="card-body">
				<div class="mb-3">
					<label class="mb-2" style="font-size: 13px; font-weight: 500; display: block;">{{ _lang('Filter by Status') }}:</label>
					<div class="d-flex flex-wrap" style="gap: 8px;">
						<button class="btn btn-xs filter-btn active" data-filter="all" style="background-color: #497abc; color: white; border: none; padding: 6px 14px; font-size: 12px;">{{ _lang('All') }}</button>
						<button class="btn btn-xs filter-btn" data-filter="pending" style="background-color: white; color: #ffc107; border: 1px solid #ffc107; padding: 6px 14px; font-size: 12px;">{{ _lang('Pending') }}</button>
						<button class="btn btn-xs filter-btn" data-filter="approved" style="background-color: white; color: #28a745; border: 1px solid #28a745; padding: 6px 14px; font-size: 12px;">{{ _lang('Approved') }}</button>
						<button class="btn btn-xs filter-btn" data-filter="rejected" style="background-color: white; color: #dc3545; border: 1px solid #dc3545; padding: 6px 14px; font-size: 12px;">{{ _lang('Rejected') }}</button>
					</div>
				</div>
				<table id="transactions_table" class="table table-bordered">
					<thead>
					    <tr>
						    <th>{{ _lang('Date') }}</th>
							<th>{{ _lang('Member') }}</th>
							<th>{{ _lang('Account Number') }}</th>
							<th>{{ _lang('Amount') }}</th>
							<th>{{ _lang('Debit/Credit') }}</th>
							<th>{{ _lang('Type') }}</th>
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
	var currentFilter = 'all';
	
	var transactions_table = $('#transactions_table').DataTable({
		processing: true,
		serverSide: true,
		ajax: {
			url: _tenant_url + '/transactions/get_table_data',
			data: function(d) {
				d.status_filter = currentFilter;
			}
		},
		"columns" : [
			{ data : 'trans_date', name : 'trans_date' },
			{ 
				data : 'member.first_name', 
				name : 'member.first_name',
				render: function(data, type, row) {
					if(row.member) {
						var full_name = row.member.first_name + ' ' + row.member.last_name;
						return '<a href="' + _tenant_url + '/members/' + row.member.id + '?tab=member_details" style="color: #497abc; text-decoration: none; font-weight: 500;">' + full_name + '</a>';
					}
					return '';
				}
			},
			{ 
				data : 'account.account_number', 
				name : 'account.account_number', 
				defaultContent: '',
				render: function(data, type, row) {
					if(row.account) {
						return '<a href="' + _tenant_url + '/savings_accounts/' + row.account.id + '" style="color: #497abc; text-decoration: none; font-weight: 500;">' + data + '</a>';
					}
					return data || '';
				}
			},
			{ data : 'amount', name : 'amount' },
			{ data : 'dr_cr', name : 'dr_cr' },
			{ data : 'type', name : 'type' },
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
			  "previous": 	"<i class='fas fa-angle-left'></i>",
        	  "next" : 		"<i class='fas fa-angle-right'></i>",
		  }
		},
		drawCallback: function () {
			$(".dataTables_paginate > .pagination").addClass("pagination-bordered");
		}
	});
	
	// Filter button click handler
	$('.filter-btn').on('click', function() {
		currentFilter = $(this).data('filter');
		
		// Remove active styling from all buttons
		$('.filter-btn').css({
			'background-color': 'white',
			'color': '#6c757d',
			'border': '1px solid #6c757d'
		}).removeClass('active');
		
		// Add active styling to clicked button
		if(currentFilter === 'all') {
			$(this).css({
				'background-color': '#497abc',
				'color': 'white',
				'border': '1px solid #497abc'
			}).addClass('active');
		} else if(currentFilter === 'pending') {
			$(this).css({
				'background-color': '#ffc107',
				'color': 'white',
				'border': '1px solid #ffc107'
			}).addClass('active');
		} else if(currentFilter === 'approved') {
			$(this).css({
				'background-color': '#28a745',
				'color': 'white',
				'border': '1px solid #28a745'
			}).addClass('active');
		} else if(currentFilter === 'rejected') {
			$(this).css({
				'background-color': '#dc3545',
				'color': 'white',
				'border': '1px solid #dc3545'
			}).addClass('active');
		}
		
		transactions_table.draw();
	});
	
})(jQuery);
</script>
@endsection