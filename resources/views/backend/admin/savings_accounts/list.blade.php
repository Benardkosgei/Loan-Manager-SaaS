@extends('layouts.app')
@section('content')
<div class="row">
	<div class="col-lg-12">
		<div class="card no-export">
		    <div class="card-header d-flex align-items-center">
				<span class="panel-title">{{ _lang('Member Accounts') }}</span>
				<a class="btn btn-primary btn-xs ml-auto ajax-modal" data-title="{{ _lang('Add New Account') }}" href="{{ route('savings_accounts.create') }}">
					<i class="ti-plus"></i>&nbsp;{{ _lang('Add New') }}
				</a>
			</div>
			<div class="card-body">
				<div class="mb-3">
					<label class="mb-2" style="font-size: 13px; font-weight: 500; display: block;">{{ _lang('Filter by Balance') }}:</label>
					<div class="d-flex flex-wrap" style="gap: 8px;">
						<button class="btn btn-xs filter-btn active" data-filter="all" style="background-color: #497abc; color: white; border: none; padding: 6px 14px; font-size: 12px;">{{ _lang('All') }}</button>
						<button class="btn btn-xs filter-btn" data-filter="positive" style="background-color: white; color: #28a745; border: 1px solid #28a745; padding: 6px 14px; font-size: 12px;">{{ _lang('(+ve)') }}</button>
						<button class="btn btn-xs filter-btn" data-filter="negative" style="background-color: white; color: #dc3545; border: 1px solid #dc3545; padding: 6px 14px; font-size: 12px;">{{ _lang('(-ve)') }}</button>
						<button class="btn btn-xs filter-btn" data-filter="zero" style="background-color: white; color: #6c757d; border: 1px solid #6c757d; padding: 6px 14px; font-size: 12px;">{{ _lang('Zero (0)') }}</button>
					</div>
				</div>
				<table id="savings_accounts_table" class="table table-bordered">
					<thead>
					    <tr>
						    <th>{{ _lang('Account Number') }}</th>
							<th>{{ _lang('Member') }}</th>
							<th>{{ _lang('Account Type') }}</th>
							<th>{{ _lang('Currency') }}</th>
							<th>{{ _lang('Balance') }}</th>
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
	
	var savings_accounts_table = $('#savings_accounts_table').DataTable({
		processing: true,
		serverSide: true,
		ajax: {
			url: _tenant_url + '/savings_accounts/get_table_data',
			data: function(d) {
				d.balance_filter = currentFilter;
			}
		},
		columns: [
			{ 
				data: 'account_number', 
				name: 'account_number',
				render: function(data, type, row) {
					return '<a href="' + _tenant_url + '/savings_accounts/' + row.id + '" style="color: #497abc; text-decoration: none; font-weight: 500;">' + data + '</a>';
				}
			},
			{ 
				data: 'member.first_name', 
				name: 'member.first_name', 
				defaultContent: '',
				render: function(data, type, row) {
					if(row.member) {
						var full_name = row.member.first_name;
						return '<a href="' + _tenant_url + '/members/' + row.member.id + '?tab=member_details" style="color: #497abc; text-decoration: none; font-weight: 500;">' + full_name + '</a>';
					}
					return '';
				}
			},
			{ data: 'savings_type.name', name: 'savings_type.name' },
			{ data: 'savings_type.currency.name', name: 'savings_type.currency.name', defaultContent: '' },
			{ 
				data: 'balance', 
				name: 'balance',
				orderable: false,
				searchable: false,
				render: function(data) {
					return new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(data);
				}
			},
			{ data: 'status', name: 'status' },
			{ data: 'action', name: 'action', orderable: false, searchable: false }
		],
		responsive: true,
		bStateSave: true,
		bAutoWidth: false,
		ordering: false,
		language: {
			   decimal: "",
			   emptyTable: "{{ _lang('No Data Found') }}",
			   info: "{{ _lang('Showing') }} _START {{ _lang('to') }} _END {{ _lang('of') }} _TOTAL {{ _lang('Entries') }}",
			   infoEmpty: "{{ _lang('Showing 0 To 0 Of 0 Entries') }}",
			   infoFiltered: "(filtered from MAX total entries)",
			   thousands: ",",
			   lengthMenu: "{{ _lang('Show') }} _MENU {{ _lang('Entries') }}",
			   loadingRecords: "{{ _lang('Loading...') }}",
			   processing: "{{ _lang('Processing...') }}",
			   search: "{{ _lang('Search') }}",
			   zeroRecords: "{{ _lang('No matching records found') }}",
			   paginate: {
			      first: "{{ _lang('First') }}",
			      last: "{{ _lang('Last') }}",
			      previous: "<i class='fas fa-angle-left'></i>",
			      next: "<i class='fas fa-angle-right'></i>",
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
		} else if(currentFilter === 'positive') {
			$(this).css({
				'background-color': '#28a745',
				'color': 'white',
				'border': '1px solid #28a745'
			}).addClass('active');
		} else if(currentFilter === 'negative') {
			$(this).css({
				'background-color': '#dc3545',
				'color': 'white',
				'border': '1px solid #dc3545'
			}).addClass('active');
		} else if(currentFilter === 'zero') {
			$(this).css({
				'background-color': '#6c757d',
				'color': 'white',
				'border': '1px solid #6c757d'
			}).addClass('active');
		}
		
		savings_accounts_table.draw();
	});
	
	$(document).on("ajax-submit", function () {
		savings_accounts_table.draw();
	});
})(jQuery);
</script>
@endsection