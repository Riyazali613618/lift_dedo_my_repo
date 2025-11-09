<?php

namespace App\Http\Controllers;

use App\Models\ZoneMaster;
use Illuminate\Http\Request;

class ZoneMasterController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $all_data = ZoneMaster::all();
        return view('app-admin.customers.zone-masters.index', compact('all_data'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('app-admin.customers.zone-masters.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
           'address'    => 'required',
           'latitude'   => 'required',
           'longitude'  => 'required'
        ]);

        //dd($request->all());

        $zone_master = new ZoneMaster();
        $zone_master->address = $request->address;
        $zone_master->lat = $request->latitude;
        $zone_master->lng = $request->longitude;

        if($zone_master->save())
        {

            return redirect()->route('customer-zone-master')->with('success', 'Zone created successfully.');

        } else {

            Session()->flash('error', 'Data not successfully added');
            return redirect()->back();
        }

    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\ZoneMaster  $zoneMaster
     * @return \Illuminate\Http\Response
     */
    public function show(ZoneMaster $zoneMaster)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\ZoneMaster  $zoneMaster
     * @return \Illuminate\Http\Response
     */
    public function edit(ZoneMaster $zoneMaster)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\ZoneMaster  $zoneMaster
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, ZoneMaster $zoneMaster)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\ZoneMaster  $zoneMaster
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $deleted = ZoneMaster::where('id', $id)->delete();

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
