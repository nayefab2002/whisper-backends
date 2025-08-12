<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transcription extends Model
{
    protected $fillable = ['audio_file', 'status', 'transcription_text'];
}
