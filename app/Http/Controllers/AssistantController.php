<?php

namespace App\Http\Controllers;

use App\Contracts\KingsAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    public function message(Request $request, KingsAssistant $assistant): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:500'],
        ]);

        return response()->json($assistant->respond($data['message']));
    }
}
