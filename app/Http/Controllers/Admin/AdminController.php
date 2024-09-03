<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdminController extends Controller
{
    public function  __construct(){
        $this->middleware('auth:sanctum');
        $this->middleware('verified');
        // $this->middleware('admin');

    }

    public function index(){
    
        return Inertia::render('Dashboard');
    }
}
