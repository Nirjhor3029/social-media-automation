<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use League\CommonMark\GithubFlavoredMarkdownConverter;

class DevGuideController extends Controller
{
    public function index()
    {
        $markdown = file_get_contents(base_path('docs/SEND-OTP-GUIDE.md'));

        if (Auth::user()->is_admin ?? false) {
            // CommonMark escapes raw HTML comments as literal text, so an
            // admin would otherwise see the marker tags themselves.
            $markdown = str_replace(['<!--ADMIN-ONLY-->', '<!--END-ADMIN-ONLY-->'], '', $markdown);
        } else {
            // Internal architecture/ops details (engine address, log
            // paths) are only useful to an admin and only risky to show
            // anyone who can self-register — strip them for everyone else.
            $markdown = preg_replace('/<!--ADMIN-ONLY-->.*?<!--END-ADMIN-ONLY-->/s', '', $markdown);
        }

        $html = (string) (new GithubFlavoredMarkdownConverter())->convert($markdown);

        return view('admin.devGuide.index', ['html' => $html]);
    }
}
