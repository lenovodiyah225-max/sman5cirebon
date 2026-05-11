<?php

namespace App\Http\Controllers;

use App\Models\AcademicCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AcademicCalendarController extends Controller
{
    public function index()
    {
        $events = AcademicCalendar::with('creator')->orderBy('start_date', 'asc')->get();
        
        if (Auth::user()->role === 'Guru_BK') {
            return antigravity('Guru/CalendarManager', [
                'events' => $events
            ]);
        } else {
            return antigravity('Siswa/CalendarIndex', [
                'events' => $events
            ]);
        }
    }

    public function store(Request $request)
    {
        if (Auth::user()->role !== 'Guru_BK') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'start_date' => 'required|date',
            'type' => 'required|string',
            'color' => 'required|string',
        ]);

        AcademicCalendar::create([
            'title' => $request->title,
            'description' => $request->description,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'type' => $request->type,
            'color' => $request->color,
            'reminder_at' => $request->reminder_at,
            'created_by' => Auth::id(),
        ]);

        return redirect()->back()->with('status', 'Agenda berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        if (Auth::user()->role !== 'Guru_BK') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $event = AcademicCalendar::findOrFail($id);
        
        $request->validate([
            'title' => 'required|string|max:255',
            'start_date' => 'required|date',
        ]);

        $event->update($request->all());

        return redirect()->back()->with('status', 'Agenda berhasil diperbarui!');
    }

    public function destroy($id)
    {
        if (Auth::user()->role !== 'Guru_BK') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $event = AcademicCalendar::findOrFail($id);
        $event->delete();

        return redirect()->back()->with('status', 'Agenda berhasil dihapus!');
    }
}
