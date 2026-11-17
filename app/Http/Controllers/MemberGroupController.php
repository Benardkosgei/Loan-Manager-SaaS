<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\MemberGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class MemberGroupController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function __construct()
{
    date_default_timezone_set(get_timezone());

    // Middleware to check limits or permissions
    // $this->middleware(function ($request, $next) {
    //     $route_name = request()->route()->getName();

    //     // Example: limit on creating member groups
    //     if ($route_name == 'member_groups.store') {
    //         if (has_limit('member_groups', 'group_limit') <= 0) {
    //             if ($request->ajax()) {
    //                 return response()->json([
    //                     'result' => 'error',
    //                     'message' => _lang('Sorry, you have reached your group limit! Upgrade your subscription to add more groups.')
    //                 ]);
    //             }
    //             return back()->with('error', _lang('Sorry, you have reached your group limit! Upgrade your subscription to add more groups.'));
    //         }
    //     }

    //     return $next($request);
    // });
}

    public function index()
{
    $assets = ['datatable']; // add more if needed
    return view('backend.admin.member_group.list', compact('assets'));
}


    /**
     * Get data for DataTables
     */
    public function get_table_data()
    {
        $groups = MemberGroup::with(['leader', 'branch'])
            ->withCount('members')
            ->select('member_groups.*');

        return DataTables::eloquent($groups)
            ->editColumn('leader.name', function ($group) {
                return $group->leader->name ?? '-';
            })
            ->editColumn('branch.name', function ($group) {
                return $group->branch->name ?? '-';
            })
            ->editColumn('members_count', function ($group) {
            return $group->members_count; // <-- use withCount key
        })
            ->editColumn('status', function ($group) {
                return status($group->status);
            })
            ->addColumn('action', function ($group) {
                $tenant = request()->tenant->slug;
                return '<div class="dropdown text-center">
                    <button class="btn btn-primary btn-xs dropdown-toggle" type="button" data-toggle="dropdown">
                        ' . _lang('Action') . '
                    </button>
                    <div class="dropdown-menu">
                        <a class="dropdown-item" href="' . route('member_groups.show', [$tenant, $group->id]) . '">
                            <i class="ti-eye"></i> ' . _lang('View') . '
                        </a>
                        <a class="dropdown-item" href="' . route('member_groups.edit', [$tenant, $group->id]) . '">
                            <i class="ti-pencil-alt"></i> ' . _lang('Edit') . '
                        </a>
                        <form action="' . route('member_groups.destroy', [$tenant, $group->id]) . '" method="post">
                            ' . csrf_field() . '
                            ' . method_field('DELETE') . '
                            <button type="submit" class="dropdown-item btn-remove">
                                <i class="ti-trash"></i> ' . _lang('Delete') . '
                            </button>
                        </form>
                    </div>
                </div>';
            })
            ->setRowId('id')
            ->rawColumns(['status', 'action'])
            ->make(true);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('backend.admin.member_group.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|max:100',
            'group_code' => 'nullable|max:50',
            'leader_id' => 'nullable|exists:members,id',
            'formation_date' => 'nullable|date',
            'meeting_frequency' => 'nullable|max:50',
            'meeting_day' => 'nullable|max:20',
            'meeting_time' => 'nullable',
            'status' => 'required|in:0,1',
        ]);

        if ($validator->fails()) {
            if ($request->ajax()) {
                return response()->json(['result' => 'error', 'message' => $validator->errors()->all()]);
            } else {
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput();
            }
        }

        $group = new MemberGroup();
        $group->name = $request->name;
        $group->group_code = $request->group_code;
        $group->leader_id = $request->leader_id;
        $group->description = $request->description;
        $group->formation_date = $request->formation_date;
        $group->meeting_frequency = $request->meeting_frequency;
        $group->meeting_day = $request->meeting_day;
        $group->meeting_time = $request->meeting_time;
        $group->meeting_location = $request->meeting_location;
        $group->status = $request->status;
        $group->branch_id = $request->branch_id;
        $group->save();

        if (! $request->ajax()) {
            return redirect()->route('member_groups.index', request()->tenant->slug)
                ->with('success', _lang('Group created successfully'));
        } else {
            return response()->json(['result' => 'success', 'action' => 'store', 'message' => _lang('Group created successfully'), 'data' => $group]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($tenant, $id)
    {
        $group = MemberGroup::with(['leader', 'branch', 'members'])
            ->withCount('members')
            ->findOrFail($id);
        
        return view('backend.admin.member_group.view', compact('group'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($tenant, $id)
    {
        $group = MemberGroup::findOrFail($id);
        return view('backend.admin.member_group.edit', compact('group'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $tenant, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|max:100',
            'group_code' => 'nullable|max:50',
            'leader_id' => 'nullable|exists:members,id',
            'formation_date' => 'nullable|date',
            'meeting_frequency' => 'nullable|max:50',
            'meeting_day' => 'nullable|max:20',
            'meeting_time' => 'nullable',
            'status' => 'required|in:0,1',
        ]);

        if ($validator->fails()) {
            if ($request->ajax()) {
                return response()->json(['result' => 'error', 'message' => $validator->errors()->all()]);
            } else {
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput();
            }
        }

        $group = MemberGroup::findOrFail($id);
        $group->name = $request->name;
        $group->group_code = $request->group_code;
        $group->leader_id = $request->leader_id;
        $group->description = $request->description;
        $group->formation_date = $request->formation_date;
        $group->meeting_frequency = $request->meeting_frequency;
        $group->meeting_day = $request->meeting_day;
        $group->meeting_time = $request->meeting_time;
        $group->meeting_location = $request->meeting_location;
        $group->status = $request->status;
        $group->branch_id = $request->branch_id;
        $group->save();

        if (! $request->ajax()) {
            return redirect()->route('member_groups.index', request()->tenant->slug)
                ->with('success', _lang('Group updated successfully'));
        } else {
            return response()->json(['result' => 'success', 'action' => 'update', 'message' => _lang('Group updated successfully'), 'data' => $group]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($tenant, $id)
    {
        $group = MemberGroup::findOrFail($id);
        
        // Check if group has members
        if ($group->members()->count() > 0) {
            return back()->with('error', _lang('Cannot delete group with members. Please remove all members first.'));
        }

        $group->delete();

        return redirect()->route('member_groups.index', request()->tenant->slug)
            ->with('success', _lang('Group deleted successfully'));
    }

    /**
     * Add member to group
     */
    public function addMember(Request $request, $tenant, $id)
    {
        $validator = Validator::make($request->all(), [
            'member_id' => 'required|exists:members,id',
            'group_join_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 'error', 'message' => $validator->errors()->all()]);
        }

        $member = Member::findOrFail($request->member_id);
        $member->group_id = $id;
        $member->group_join_date = $request->group_join_date ?? now();
        $member->save();

        return response()->json([
            'result' => 'success',
            'message' => _lang('Member added to group successfully')
        ]);
    }

    /**
     * Remove member from group
     */
    public function removeMember(Request $request, $tenant, $id, $memberId)
    {
        $member = Member::findOrFail($memberId);
        $member->group_id = null;
        $member->group_join_date = null;
        $member->save();

        return response()->json([
            'result' => 'success',
            'message' => _lang('Member removed from group successfully')
        ]);
    }
}
