<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Activities;
use Redirect;

class FrontendController extends Controller {

    public function index() {
       return Redirect::to('login');
    }

    public function activityDetails(Request $request) {

        if (isset($request->activityid) && isset($request->ismedia)) {
            if ($request->ismedia == 0) {
                $activity = Activities::where('id', $request->activityid)->first();
            } else {
                $activity = \App\Models\MediaActivities::where('id', $request->activityid)->first();
            }
            if ($activity) {
                $data['activity'] = $activity;
                return view('frontend.activity_details', compact('data'));
            }
        }

        return view('errors.500');
    }

}
