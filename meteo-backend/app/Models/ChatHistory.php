<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatHistory extends Model
{
    public $timestamps = false;

    protected $table = 'chat_history';

    protected $fillable = ['user_id', 'question', 'response'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
