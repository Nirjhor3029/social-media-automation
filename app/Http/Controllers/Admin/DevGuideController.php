<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use League\CommonMark\GithubFlavoredMarkdownConverter;

class DevGuideController extends Controller
{
    public function index()
    {
        $markdown = file_get_contents(base_path('docs/SEND-OTP-GUIDE.md'));
        $html = (string) (new GithubFlavoredMarkdownConverter())->convert($markdown);

        return view('admin.devGuide.index', ['html' => $html]);
    }
}
