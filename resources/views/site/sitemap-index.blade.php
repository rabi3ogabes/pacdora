{!! "<"."?xml version=\"1.0\" encoding=\"UTF-8\"?".">" !!}
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <sitemap><loc>{{ url('/sitemap-pages.xml') }}</loc></sitemap>
@for ($i = 1; $i <= $chunks; $i++)
    <sitemap><loc>{{ url("/sitemap-mockups-{$i}.xml") }}</loc>@if ($latest)<lastmod>{{ \Illuminate\Support\Carbon::parse($latest)->toAtomString() }}</lastmod>@endif</sitemap>
@endfor
</sitemapindex>
