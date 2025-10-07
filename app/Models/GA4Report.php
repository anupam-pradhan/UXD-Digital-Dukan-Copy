<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GA4Report extends Model
{
    protected $table = 'ga4_reports';
    protected $fillable = [
        'date',
        'customer_slug',
        'event_names',
        'event_count',
        'page_views',
        'sessions',
        'scroll_count',
        'click_count'
    ];
    public $timestamps = true;
}
