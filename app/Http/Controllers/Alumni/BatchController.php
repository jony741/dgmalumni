<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BatchController extends Controller
{
    /**
     * Read-only list of the logged-in alumnus's own batch. There is no batch
     * parameter: the batch always comes from the logged-in registration.
     */
    public function index(Request $request): View
    {
        $me = $request->user('alumni');

        $batch = Registration::query()->where('batch', $me->batch);

        return view('alumni.batch', [
            'me' => $me,
            'members' => (clone $batch)->paid()->orderBy('name')->get(),
            'pending' => (clone $batch)->unpaid()->notAbandoned()->orderBy('name')->pluck('name'),
        ]);
    }
}
