<?php

namespace App\Http\Controllers\Web\Admin\Industry;

use App\Models\Industry;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class IndustryController extends Controller
{
    public function index()
    {
        $industries = Industry::all();
        return view('admin.industry.index', compact('industries'));
    }

}