<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Franchise;
use App\Models\Genre;
use App\Models\Series;
use App\Models\Video;

class DashboardController extends Controller
{
    public function index()
    {
        return view('Admin.dashboard', [
            'totalFranchise' => Franchise::count(),
            'totalGenre' => Genre::count(),
            'totalSeries' => Series::count(),
            'totalVideo' => Video::count(),
        ]);
    }
}
