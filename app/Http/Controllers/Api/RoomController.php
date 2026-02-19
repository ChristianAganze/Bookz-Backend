<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Room::query();
        if ($request->has('hotel_id')) {
            $query->where('hotel_id', $request->hotel_id);
        }
        return response()->json($query->get());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'hotel_id' => 'required|exists:hotels,id',
            'name' => 'required|string',
            'price_total' => 'required|numeric',
            'capacity' => 'required|integer',
        ]);

        $room = Room::create($validated);
        return response()->json($room, 201);
    }

    public function show(string $id)
    {
        return response()->json(Room::findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $room = Room::findOrFail($id);
        $validated = $request->validate([
            'name' => 'string',
            'price_total' => 'numeric',
            'capacity' => 'integer',
            'status' => 'string',
        ]);

        $room->update($validated);
        return response()->json($room);
    }

    public function destroy(string $id)
    {
        $room = Room::findOrFail($id);
        $room->delete();
        return response()->json(['message' => 'Room deleted successfully']);
    }
}
