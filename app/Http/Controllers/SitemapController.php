<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [
            ['loc' => route('home'), 'priority' => '1.0'],
            ['loc' => route('about'), 'priority' => '0.8'],
            ['loc' => route('services.index'), 'priority' => '0.9'],
            ['loc' => route('gallery'), 'priority' => '0.7'],
            ['loc' => route('appointments.create'), 'priority' => '0.9'],
            ['loc' => route('quotes.create'), 'priority' => '0.9'],
            ['loc' => route('enquiry.create'), 'priority' => '0.9'],
            ['loc' => route('contact'), 'priority' => '0.8'],
            ['loc' => route('legal.privacy'), 'priority' => '0.3'],
            ['loc' => route('legal.terms'), 'priority' => '0.3'],
            ['loc' => route('legal.appointments'), 'priority' => '0.3'],
        ];

        $urls[] = ['loc' => route('fuel.index'), 'priority' => '0.8'];
        $urls[] = ['loc' => route('fuel.winter'), 'priority' => '0.8'];

        foreach (config('fuel_companies.companies') as $slug => $company) {
            $urls[] = ['loc' => route('fuel.show', $slug), 'priority' => '0.7'];
        }

        foreach (config('kings.service_lines') as $line) {
            $urls[] = ['loc' => route('services.show', $line['slug']), 'priority' => '0.85'];
        }

        foreach (Service::active()->get() as $service) {
            $urls[] = ['loc' => route('services.show', $service), 'priority' => '0.8'];
        }

        $xml = view('sitemap', ['urls' => $urls])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
