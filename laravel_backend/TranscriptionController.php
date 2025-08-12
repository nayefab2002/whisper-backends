<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transcription;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
class TranscriptionController extends Controller
{
    //Storing transcriptions
   public function store(Request $request)
{
     $request->validate([
            'audio_file' => 'required|file|mimes:mp3,wav,ogg',
        ]);

        //Store the audio file
        $path = $request->file('audio_file')->store('audio_files');
        $fullPath = Storage::path($path); // Get the absolute path using Laravel's Storage facade
        Log::info($fullPath);
        //print_r($fullPath);
        $transcription = Transcription::create([
            'audio_file' => $fullPath,
            'transcription_text' => "",
            'status' =>'pending',
        ]);
        try {
            //Send audio file to transcription service
            Log::info($transcription->id);
            Http::asMultipart()
            ->attach('file', file_get_contents($fullPath), basename($fullPath))
            ->post('http://127.0.0.1:9000/transcribe', data: [
                'job_id' => $transcription->id, // send job_id as a form field
            ]);

         } catch (\Exception $e) {
            //Handle any errors during processing
            return response()->json([
                'message' => 'Error processing transcription',
                'error' => $e->getMessage(),
            ], 500);    
        }

}

public function handleCallback(Request $request)
{
    $validated = $request->validate([
        'job_id' => 'required|exists:transcriptions,id',
        'status' => 'required|in:completed,failed',
        'transcription' => 'required',
        'error' => 'required_if:status,failed',
    ]);

    try {
        $transcription = Transcription::findOrFail($validated['job_id']);
        if ($validated['status'] === 'completed') {
            $transcription->update([
                'status' => 'completed',
                'transcription_text' => $validated['transcription'],
            ]);
        } else {
            $transcription->update([
                'status' => 'failed',
            ]);
        }

        return response()->json(['success' => true]);

    } catch (\Exception $e) {
        // \Log::error("Callback handling failed: " . $e->getMessage());
        return response()->json(['error' => $e->getMessage()], 500);
    }
}

public function status($jobId)
{
    $transcription = Transcription::find($jobId);
    return response()->json([
        'status' => $transcription->status,
        'data' => [
            'id' => $transcription->id,
            'original_filename' => $transcription->audio_file,
            'status' => $transcription->status,
            'transcription_text' => $transcription->transcription_text,
            'created_at' => $transcription->created_at,
            'updated_at' => $transcription->updated_at
        ]
    ]);
}
}
