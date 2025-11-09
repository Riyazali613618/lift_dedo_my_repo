<?php

namespace App\Http\Controllers;

use App\Models\CancelReason;
use Illuminate\Http\Request;

class CancelReasonController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $reasons = CancelReason::latest()->paginate(10);
        return view('app-admin.cancelReasons.index', compact('reasons'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('app-admin.cancelReasons.create');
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
            'reason'    => 'required|string|max:255',
            'user_type' => 'required|string',
        ]);

        CancelReason::create($request->all());

        return redirect()->route('cancellation.index')->with('success', 'Cancellation reason created successfully.');
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\CancelReason  $cancelReason
     * @return \Illuminate\Http\Response
     */
    public function show(CancelReason $cancelReason, $id)
    {
        $cancelReason = CancelReason::findOrFail($id);
        return view('app-admin.cancelReasons.show', compact('cancelReason'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\CancelReason  $cancelReason
     * @return \Illuminate\Http\Response
     */
    public function edit(CancelReason $cancelReason, $id)
    {
        $cancelReason = CancelReason::findOrFail($id);
        return view('app-admin.cancelReasons.edit', compact('cancelReason'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\CancelReason  $cancelReason
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, CancelReason $cancelReason, $id)
    {
        $request->validate([
            'reason'    => 'required|string|max:255',
            'user_type' => 'required|string',
        ]);

        $cancelReason = CancelReason::findOrFail($id);

        $cancelReason->update([
            'reason' => $request->reason,
            'user_type' => $request->user_type,
        ]);

        return redirect()->route('cancellation.index')->with('success', 'Cancellation reason updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\CancelReason  $cancelReason
     * @return \Illuminate\Http\Response
     */
    public function destroy(CancelReason $cancelReason, $id)
    {
        $cancelReason = CancelReason::findOrFail($id);

        $cancelReason->delete();

        return redirect()->route('cancellation.index')->with('success', 'Cancellation reason deleted successfully.');
    }
}
