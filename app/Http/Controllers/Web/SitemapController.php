<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\SitemapService;
use App\Support\SiteHost;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __construct(private readonly SitemapService $sitemap) {}

    public function index(Request $request): ResponseFactory|Response
    {
        return response($this->sitemap->generateIndex(SiteHost::root($request)), 200, [
            'Content-Type' => 'application/xml',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function marketing(Request $request): ResponseFactory|Response
    {
        return response($this->sitemap->generateMarketingSitemap(SiteHost::root($request)), 200, [
            'Content-Type' => 'application/xml',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function state(Request $request, string $state): ResponseFactory|Response
    {
        $xml = $this->sitemap->generateStateSitemap($state, SiteHost::root($request));

        return response($xml, 200, [
            'Content-Type' => 'application/xml',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /** robots.txt names the sitemap of the address it is asked on: the old address keeps pointing at its own. */
    public function robots(Request $request): Response
    {
        return response(view('seo.robots', ['sitemap' => SiteHost::root($request).'/sitemap.xml'])->render(), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
