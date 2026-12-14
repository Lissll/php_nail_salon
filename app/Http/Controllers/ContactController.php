<?php

namespace App\Http\Controllers;

use App\Services\AppointmentScheduleService;
use App\Services\ContactService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function __construct(
        private readonly ContactService $contacts,
        private readonly AppointmentScheduleService $schedule
    ) {
    }

    public function index(): View
    {
        $contacts = $this->contacts->get();
        $workingHours = $this->schedule->workingHoursDescription();

        return view('contacts.index', compact('contacts', 'workingHours'));
    }

    public function edit(): View
    {
        abort_unless(auth()->user()->isAdmin() || auth()->user()->isManager(), 403);

        $contacts = $this->contacts->get();
        $workingHours = $this->schedule->workingHoursDescription();

        return view('contacts.edit', compact('contacts', 'workingHours'));
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isManager(), 403);

        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'map_url' => ['nullable', 'url', 'max:1000'],
        ]);

        $this->contacts->update($data);

        return redirect()->route('contacts.index')->with('success', 'Контактная информация обновлена.');
    }
}