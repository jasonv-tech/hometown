@extends('web.layouts.site')

@section('title', 'Copyright')
@section('description', 'Copyright notice for the Hometown Workforce website, apps and materials.')

@section('content')
<article class="site-doc">
    <p class="site-doc-eyebrow">Legal</p>
    <h1>Copyright Notice</h1>
    <p class="site-doc-lede">Copyright © {{ date('Y') }} Hometown Workforce LLC. All rights reserved.</p>

    <div class="site-doc-card">
        <p><strong>Hometown Workforce LLC</strong><br>296 Beauvoir Rd, Biloxi, MS 39531</p>
    </div>

    <p>This software and accompanying materials are protected by applicable copyright and intellectual property laws. Unauthorized copying, modification, distribution, or reverse engineering is prohibited.</p>

    <p>For licensing or permissions, contact <a href="mailto:legal@hometownworkforce.com">legal@hometownworkforce.com</a>.</p>
</article>
@endsection
