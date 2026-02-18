<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Models\Message;

class MessageController   extends \Illuminate\Routing\Controller
{
    public function index()
    {
        return Message::all();
    }

    public function indexByMatch($matchId)
    {
        return Message::where('match_id', $matchId)->get();
    }

    public function store(Request $request)
    {
        $request->validate([
            'match_id' => 'required|exists:matches,id',
            'content' => 'required|string',
        ]);

        return Message::create([
            'match_id' => $request->match_id,
            'sender_id' => $request->user()->id,
            'content' => $request->content,
        ]);
    }

    public function show($id)
    {
        return Message::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $message = Message::findOrFail($id);
        $message->update($request->all());

        return $message;
    }

    public function destroy($id)
    {
        Message::findOrFail($id)->delete();

        return response()->json(['message' => 'Message deleted']);
    }
}