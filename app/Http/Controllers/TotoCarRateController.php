<?php

namespace App\Http\Controllers;

use App\Models\TotoCarRate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TotoCarRateController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $all_rates = TotoCarRate::all();
        // dd($all_rates);
        return view('app-admin.settings.index', compact('all_rates'));
    }

    public function create()
    {
        return view('app-admin.settings.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'start_time'    => 'required',
            'end_time'      => 'required',
            'rate'          => 'required | numeric'
        ]);

        $toto_car_rate = new TotoCarRate();
        $toto_car_rate->start_time = $request->start_time;
        $toto_car_rate->end_time = $request->end_time;
        $toto_car_rate->rate = $request->rate;

        if($toto_car_rate->save())
        {
            return redirect()->route('show-all-data')->with('success', 'Toto car rate created successfully.');
        } else {
            Session()->flash('error', 'Data not successfully added');
            return redirect()->back();
        }
    }

    public function delete($id)
    {
        $deleted = TotoCarRate::where('id', $id)->delete();

        if($deleted)
        {
            Session()->flash('delete', 'This record deleted successfully ');
            return redirect()->back();
        } else {
            Session()->flash('error', 'Error in record delete');
            return redirect()->back();
        }
    }
}
