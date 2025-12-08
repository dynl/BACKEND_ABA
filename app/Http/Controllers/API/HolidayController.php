<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Appointment;
use App\Models\Holiday;
use App\Models\User;
use App\Notifications\AppointmentStatusChanged;
use Carbon\Carbon;

class HolidayController extends Controller
{
    /**
     * GET /api/holidays
     */
    public function index()
    {
        $holidays = Holiday::all();
        return response()->json(['data' => $holidays], 200);
    }

    /**
     * POST /api/holidays
     * Declares a holiday and moves appointments to the NEXT WORKING DAY.
     */
    public function declareHoliday(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'name' => 'required|string'
        ]);

        $holidayDate = $request->date;
        $holidayName = $request->name; // Capture name for the notification

        // 1. Save the new Holiday
        Holiday::firstOrCreate(
            ['date' => $holidayDate],
            ['name' => $holidayName]
        );

        // 2. Find appointments affected by THIS holiday
        $appointments = Appointment::where('date', $holidayDate)
            ->where('status', '!=', 'cancelled')
            ->get();

        // 3. Find the next valid WORKING day (Skip Holidays AND Weekends)
        $allHolidays = Holiday::pluck('date')->toArray();

        $nextDate = Carbon::parse($holidayDate);

        do {
            $nextDate->addDay();

            // The Loop Condition:
            // Keep adding a day IF:
            // 1. It is a Weekend (Sat/Sun)
            // OR
            // 2. It is already in the Holiday list
        } while ($nextDate->isWeekend() || in_array($nextDate->format('Y-m-d'), $allHolidays));

        $finalDateString = $nextDate->format('Y-m-d');
        $count = 0;

        // 4. Move all appointments
        foreach ($appointments as $app) {
            $app->date = $finalDateString;
            $app->save();

            // Send Notification
            $user = User::find($app->user_id);
            if ($user) {
                // FIXED: Message now includes the specific Holiday Name
                $message = "Your appointment has been rescheduled to $finalDateString due to $holidayName Holiday.";

                $user->notify(new AppointmentStatusChanged(
                    $message,
                    $app->id
                ));
            }
            $count++;
        }

        return response()->json([
            'message' => "Holiday set. $count appointments moved to $finalDateString."
        ]);
    }
}
