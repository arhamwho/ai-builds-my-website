<?php

namespace App\Http\Controllers;

use App\Models\Project;

class PublicSiteController extends Controller
{
    public function show(string $slug)
    {
        $project = Project::where('slug', $slug)->where('status', 'published')->firstOrFail();

        return view('site.page', $project->siteData());
    }
}
