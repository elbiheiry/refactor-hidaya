<?php

namespace App\Http\Controllers\Api;

use App\Models\{User, Group, GroupMember};
use Modules\Notification\Entities\Notification;
use App\Http\Controllers\ApiController;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Input, Validator, Auth};

class GroupController extends ApiController
{

    /**
     * Create a new group
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Group created successfully","data":{"id":1,"group_name":"Group Name","admin":1,"members":[]}}'])]
    #[QueryParameter(name: 'group_name', type: 'string', required: true), QueryParameter(name: 'image', type: 'file', required: false, description: 'Group image'), QueryParameter(name: 'members', type: 'string', required: false, description: 'Comma-separated user IDs')]
    public function create(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'group_name' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                $group_name = $input['group_name'];

                $group = new Group;
                $group->group_name = $group_name;
                $group->admin = $user_id;
                $group->save();
                $group_id = $group->id;
                //save group icon
                if (Input::file('image')) {
                    $paththum = base_path("storage/app/public/group/");
                    @\File::makeDirectory($paththum, 0775, true);
                    $paththum = base_path("storage/app/public/group/$group_id/");
                    @\File::makeDirectory($paththum, 0775, true);
                    $image = Input::file('image');
                    $extension = $image->getClientOriginalExtension();
                    $fileNameExt = time() . "-" . rand(1000, 9999);
                    $fileName = $fileNameExt . '.' . $extension;
                    $filePath = "storage/app/public/group/$group_id/" . $fileName;
                    $image->move($paththum, $fileName);
                    $group->image = $filePath;
                    $group->thumb_image = $filePath;
                    $group->save();
                }
                //add admin as group member
                $group_member = new GroupMember;
                $group_member->user_id = $user_id;
                $group_member->is_admin = 1;
                $group_member->group_id = $group_id;
                $group_member->save();
                //add group members if exists
                if (isset($input['members']) && !empty($input['members'])) {
                    $members = explode(",", $input['members']);
                    foreach ($members as $member) {
                        $group_member = new GroupMember;
                        $group_member->user_id = $member;
                        $group_member->group_id = $group_id;
                        $group_member->save();
                    }
                }
                //send PN
                //push notification
                $user_info = User::find($user_id);
                $user_name = $user_info['name'];
                $message = $user_name . " added you in group " . $group_name;
                $users = GroupMember::select('user_id')
                    ->where('group_id', $group_id)
                    ->whereNotIn('user_id', [$user_id])
                    ->orderBy("id", "DESC")
                    ->pluck('user_id')
                    ->toArray();
                $users = implode(",", $users);
                $type = "JOINGROUP";
                //push notification
                $json_data = json_encode(["group_id" => $group_id]);
                Notification::sendNotification($users, $user_id, $type, 'Join Group', $message, $json_data);
                //end of send notification
                $this->status = "true";
                $this->data = $this->getGroupDetail($group_id, $user_id);
                $this->message = "Group created successfully";
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Get group details with members
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Group details get successfully","data":{"id":1,"group_name":"Group Name","members":[]}}'])]
    #[QueryParameter(name: 'group_id', type: 'int', required: true)]
    function groupDetail(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'group_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                $group_id = $input['group_id'];
                $groups = $this->getGroupDetail($group_id, $user_id);
                if ($groups != '') {
                    $this->data = $groups;
                    $this->status = "true";
                    $this->message = "Group details get successfully";
                } else {
                    $this->status = "false";
                    $this->message = "No group found.";
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Get group detail by ID
     *
     * @param int $group_id
     * @param int $user_id
     * @return mixed
     */
    public function getGroupDetail($group_id, $user_id)
    {
        $groups = Group::where('id', '=', $group_id)
            ->with("members.user")
            ->withCount("members")
            ->first();
        if ($groups != '') {
            $group_member_ids = GroupMember::where('group_id', $group_id)->where('user_id', '!=', $user_id)->pluck('user_id')->toArray();
            $groups['group_member_ids'] = implode(",", $group_member_ids);
            return $groups;
        }
    }

    /**
     * Get list of user's groups
     *
     * @param Request $request
     * @return void
     */
    /**
     * Get list of user's groups
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Group list get successfully","data":{"current_page":1,"data":[{"id":1,"group_name":"Group Name","members_count":5,"last_message":{}}]}}'])]
    function myGroup(Request $request)
    {
        try {
            $user_id = Auth::user()->id;
            $groups = Group::select('groups.*')->leftJoin('group_members', 'groups.id', '=', 'group_members.group_id')
                ->where('group_members.user_id', '=', $user_id)->withCount("members")->with('members', 'members.user', 'lastMessages')->paginate(10);/*->map(function ($group) {
                $groupmembers = GroupMember::where("group_id", $group->group_id)
                ->with("user")
                ->get();
                
                $groupmembers->map(function($qa) {
                    $other_id = $qa['user_id'];
                    $qa->is_block_byme = \App\Models\UserBlock::is_block_byme(Auth::user()->id, $other_id);
                    $qa->is_block = \App\Models\UserBlock::is_block(Auth::user()->id, $other_id);
                });
                $group->members = $groupmembers;
                return $group;
                });*/
            if (!empty($groups)) {
                foreach ($groups as $i => $members) {
                    foreach ($groups[$i]->members as $j => $member) {
                        $other_id = $groups[$i]->members[$j]->user_id;
                        $groups[$i]->members[$j]->is_block_byme = \App\Models\UserBlock::is_block_byme(Auth::user()->id, $other_id);
                        $groups[$i]->members[$j]->is_block = \App\Models\UserBlock::is_block(Auth::user()->id, $other_id);
                    }
                    if (empty($members->lastMessages)) {
                        $groups[$i]->last_message = new \stdClass();
                    } else {
                        $groups[$i]->last_message = $members->lastMessages;
                    }
                    unset($groups[$i]->lastMessages);
                }
            }
            if (isset($groups[0])) {
                $this->data = $groups;
                $this->status = "true";
                $this->message = "Group list get successfully";
            } else {
                $this->status = "false";
                $this->message = "No group found.";
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    /**
     * Delete a group and all its members
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Group deleted successfully","data":[]}'])]
    #[QueryParameter(name: 'group_id', type: 'int', required: true)]
    function delete(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'group_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                $group_id = $input['group_id'];
                GroupMember::where("group_id", $group_id)->delete();
                Group::where("id", $group_id)->delete();
                $this->status = "true";
                $this->message = "Group deleted successfully";
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Edit group name and image
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Group updated successfully","data":{"id":1,"group_name":"Updated Name"}}'])]
    #[QueryParameter(name: 'group_id', type: 'int', required: true), QueryParameter(name: 'group_name', type: 'string', required: false), QueryParameter(name: 'image', type: 'file', required: false)]
    function editGroup(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'group_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                $group_id = $input['group_id'];
                $group = Group::find($group_id);
                if (Input::file('image')) {
                    $paththum = base_path("storage/app/public/group/");
                    @\File::makeDirectory($paththum, 0775, true);
                    $paththum = base_path("storage/app/public/group/" . $group_id . "/");
                    @\File::makeDirectory($paththum, 0775, true);
                    $image = Input::file('image');
                    $extension = $image->getClientOriginalExtension();
                    $fileNameExt = time() . "-" . rand(1000, 9999);
                    $fileName = $fileNameExt . '.' . $extension;
                    $filePath = "storage/app/public/group/$group_id/" . $fileName;
                    $image->move($paththum, $fileName);
                    $group->image = $filePath;
                    $group->thumb_image = $filePath;
                }
                if (isset($input['group_name']) && $input['group_name'] != '') {
                    $group->group_name = $input['group_name'];
                }
                $group->save();
                $this->status = "true";
                $this->message = "Group updated successfully";
                $this->data = $this->getGroupDetail($group_id, $user_id);
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Add members to a group
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Group member(s) added successfully","data":{"id":1,"members":[]}}'])]
    #[QueryParameter(name: 'group_id', type: 'int', required: true), QueryParameter(name: 'members', type: 'string', required: true, description: 'Comma-separated user IDs')]
    function addMembers(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'group_id' => 'required',
            'members' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                $group_id = $input['group_id'];
                $members = $input['members'];
                $groups = Group::where('id', '=', $group_id)->first();
                if ($groups != '') {
                    $members = explode(",", $members);
                    foreach ($members as $user) {
                        $member = GroupMember::where('group_id', '=', $group_id)
                            ->where('user_id', '=', $user)
                            ->get();
                        if (count($member) == 0) {
                            $group_member = new GroupMember;
                            $group_member->user_id = $user;
                            $group_member->group_id = $group_id;
                            $group_member->save();

                            $admin_info = User::find($user_id);
                            $admin_name = $admin_info['name'];

                            //push notification to other members
                            $user_info = User::find($user);
                            $user_name = $user_info['name'];
                            $message = $admin_name . " added " . $user_name . " in group " . $groups->group_name;
                            $users = GroupMember::select('user_id')
                                ->where('group_id', $group_id)
                                ->whereNotIn('user_id', [$user_id, $user])
                                ->orderBy("id", "DESC")
                                ->pluck('user_id')
                                ->toArray();
                            $users = implode(",", $users);
                            $type = "JOINGROUP";
                            //push notification
                            $json_data = json_encode(["group_id" => $groups->id]);
                            Notification::sendNotification($users, $user_id, $type, 'Join Group', $message, $json_data);

                            //send to adding user
                            $message = $admin_name . " added you in group " . $groups->group_name;
                            Notification::sendNotification($user, $user_id, $type, 'Join Group', $message, $json_data);
                            //end of send notification
                        }
                    }
                    $this->data = $this->getGroupDetail($group_id, $user_id);
                    $this->status = "true";
                    $this->message = "Group member(s) added successfully";
                } else {
                    $this->status = "false";
                    $this->message = "No group found.";
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Remove a member from group
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Group member deleted successfully","data":{"id":1,"members":[]}}'])]
    #[QueryParameter(name: 'group_id', type: 'int', required: true), QueryParameter(name: 'members', type: 'int', required: true, description: 'User ID to remove')]
    function deleteMember(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'group_id' => 'required',
            'members' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                $group_id = $input['group_id'];
                $members = $input['members'];
                $groups = Group::where('id', '=', $group_id)->first();
                $group = GroupMember::where("group_id", $group_id)
                    ->where("user_id", '=', $members)
                    ->delete();
                $admin_info = User::find($user_id);
                $admin_name = $admin_info['name'];
                //push notification to other members
                $user_info = User::find($members);
                $user_name = $user_info['name'];
                $message = $admin_name . " removed " . $user_name . " from group " . $groups->group_name;
                $users = GroupMember::select('user_id')
                    ->where('group_id', $group_id)
                    ->whereNotIn('user_id', [$user_id])
                    ->orderBy("id", "DESC")
                    ->pluck('user_id')
                    ->toArray();
                $users = implode(",", $users);
                $type = "LEFTGROUP";
                $json_data = json_encode(["group_id" => $group_id]);
                //push notification
                Notification::sendNotification($users, $user_id, $type, 'Removed Group', $message, $json_data);
                //end of send notification

                //send to removed user
                $message = $admin_name . " removed you from group " . $groups->group_name;
                Notification::sendNotification($members, $user_id, $type, 'Removed Group', $message, $json_data);
                //end of send notification
                $this->status = "true";
                $this->data = $this->getGroupDetail($group_id, $user_id);
                $this->message = "Group member deleted successfully";
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Search groups by keyword
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Group get successfully","data":[{"id":1,"group_name":"Group Name","is_member":true,"members":[]}]}'])]
    #[QueryParameter(name: 'keyword', type: 'string', required: true)]
    function searchGroup(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'keyword' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                $keyword = $input['keyword'];
                $groups = Group::where('group_name', 'like', '%' . $keyword . '%')
                    ->join('group_members', function ($join) use ($user_id) {
                        $join->on('groups.id', '=', 'group_members.group_id');
                    })
                    ->groupBy('group_id')
                    ->get()->map(function ($group) {
                        $group_id = $group->id;
                        $is_member = \App\Models\GroupMember::isMember(Auth::user()->id, $group_id);
                        $group->is_member = $is_member;
                        $groupmembers = GroupMember::where("group_id", $group->group_id)
                            ->with("user")
                            ->get();
                        $groupmembers->map(function ($qa) {
                            $other_id = $qa['user_id'];
                            $qa->is_block_byme = \App\Models\UserBlock::is_block_byme(Auth::user()->id, $other_id);
                            $qa->is_block = \App\Models\UserBlock::is_block(Auth::user()->id, $other_id);
                        });
                        $group->members = $groupmembers;
                        return $group;
                    });
                if (count($groups) > 0) {
                    $this->status = "true";
                    $this->message = "Success";
                    $this->data = $groups;
                    $this->message = "Group get successfully";
                } else {
                    $this->message = "Group not found";
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * @author Rakesh Yadav
     * @param Request $request
     * @function used for respond group request
     *
     */
    /**
     * Accept or decline group join request
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Request processed successfully","data":[]}'])]
    #[QueryParameter(name: 'group_id', type: 'int', required: true), QueryParameter(name: 'status', type: 'int', required: true, description: '1=Accept, 2=Block, 3=Decline')]
    public function groupRequestAcceptDecline(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'group_id' => 'required',
            'status' => 'required'
        ]);
        if ($this->validate($validator)) {
            $user_id  = Auth::user()->id;
            $group_id = $input['group_id'];
            try {
                $is_group = Group::where('id', $group_id)->first();
                if (!empty($is_group)) {
                    $is_member = GroupMember::where('user_id', $user_id)->where('group_id', $group_id)->first();
                    if (!empty($is_member)) {
                        if ($input['status'] == 1) {
                            $is_member->status = 1;
                            $is_member->save();
                            $this->status = "true";
                            $this->message = trans('api_common.chat.group_join_success');
                        } elseif ($input['status'] == 2) {
                            $is_member->status = 2;
                            $this->status = "true";
                            $this->message = trans('api_common.chat.group_block_success');
                        } elseif ($input['status'] == 3) {
                            $is_member->delete();
                            $this->status = "true";
                            $this->message = trans('api_common.chat.group_decline_success');
                        }
                    } else {
                        $this->status = "false";
                        $this->message = trans('api_common.chat.request_not_found');
                        $this->data = [];
                    }
                } else {
                    $this->status = "false";
                    $this->message = trans('api_common.chat.group_not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.resturant.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * @author Rakesh Yadav
     * @param Request $request
     * @function used for get image by url with id
     *
     */
    /**
     * Get group image by ID
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Image fetched successfully","data":{"image":"url"}}'])]
    #[QueryParameter(name: 'group_id', type: 'int', required: true)]
    public function getImage(Request $request)
    {
        $input = $request->all();
        $group_id = $input['group_id'];
        $ctype = "image/jpeg";
        try {
            $group_info = Group::select('image')->where('id', $group_id)->first();
            if (!empty($group_info)) {
                $images = $group_info['image'];
            } else {
                $images = url('public/img/avatar.jpg');
            }
            $file_extension = strtolower(substr(strrchr($images, "."), 1));
            switch ($file_extension) {
                case "gif":
                    $ctype = "image/gif";
                    break;
                case "png":
                    $ctype = "image/png";
                    break;
                case "jpeg":
                    $ctype = "image/jpeg";
                    break;
                case "jpg":
                    $ctype = "image/jpeg";
                    break;
                default:
                    $ctype = "application/force-download";
            }
            header("Content-type:  $ctype");
            readfile($images);
            return;
            //print '<img src=' . $images . ' />';
        } catch (\Exception $ex) {
            header("Content-type:  image/jpeg");
            readfile(url('public/img/avatar.jpg'));
            return;
            //print '<img src=' . $images . ' />';
        }
    }
}
