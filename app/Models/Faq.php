<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $fillable = [
        'question_fr', 'question_en', 'answer_fr', 'answer_en'
    ];
}
