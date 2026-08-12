<?php

namespace App\Http\Controllers;

use App\Services\ProjectService;
use Illuminate\Http\Response;

/**
 * XML sitemap built straight from the cached project list — no Blade view, no
 * generator package, and it invalidates together with the rest of the public cache.
 */
class SitemapController extends Controller
{
    public function __invoke(ProjectService $projects): Response
    {
        $urls = [
            [
                'loc' => route('home'),
                'lastmod' => now()->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '1.0',
            ],
            [
                'loc' => route('contact.show'),
                'lastmod' => now()->toAtomString(),
                'changefreq' => 'yearly',
                'priority' => '0.4',
            ],
        ];

        foreach ($projects->sitemapEntries() as $entry) {
            $urls[] = [
                'loc' => route('projects.show', $entry['slug']),
                'lastmod' => $entry['updated_at'] ?? $entry['published_at'],
                'changefreq' => 'monthly',
                'priority' => '0.8',
            ];
        }

        $xml = new \SimpleXMLElement(
            '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"/>'
        );

        foreach ($urls as $url) {
            $node = $xml->addChild('url');

            foreach (array_filter($url) as $key => $value) {
                $node->addChild($key, htmlspecialchars((string) $value, ENT_XML1));
            }
        }

        return response((string) $xml->asXML(), 200, [
            'Content-Type' => 'application/xml',
        ]);
    }
}
