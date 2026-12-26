<?php

namespace App\Http\Controllers;

use App\Models\SchoolTrialRequest;
use App\Models\State;
use Illuminate\Http\Request;

class PublicTrialController extends Controller
{
    public function show()
    {
        $states = State::orderBy('name')->get();
        return view('public.request_trial', compact('states'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'school_name'      => 'required|string|max:180',
            'city'             => 'nullable|string|max:100',
            'state'            => 'nullable|string|max:100',
            'contact_name'     => 'required|string|max:150',
            'email'            => 'required|email|max:160',
            'phone'            => 'required|string|min:10|max:40',
            'student_strength' => 'nullable|integer|min:10|max:50000',
            'board'            => 'nullable|string|in:CBSE,ICSE,State Board,IB / IGCSE,Montessori / Nursery,Other',
            'notes'            => 'nullable|string|max:800',
        ]);

        SchoolTrialRequest::create([
            'school_name'      => $validated['school_name'],
            'city'             => $validated['city'] ?? null,
            'state'            => $validated['state'] ?? null,
            'contact_name'     => $validated['contact_name'],
            'email'            => strtolower($validated['email']),
            'phone'            => $validated['phone'],
            'student_strength' => $validated['student_strength'] ?? null,
            'board'            => $validated['board'] ?? 'CBSE',
            'status'           => 'pending',
            'notes'            => $validated['notes'] ?? null,
        ]);

        return redirect()->route('public.trial.show')
            ->with('trial_success', 'Thank you! Your institutional trial request for "' . $validated['school_name'] . '" has been submitted. Our onboarding team will provision your sandbox and credentials shortly.');
    }
}
