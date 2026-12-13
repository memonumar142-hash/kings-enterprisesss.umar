<?php

namespace App\Console\Commands;

use App\Support\CollectionMedia;
use Illuminate\Console\Command;

class BrandingStatus extends Command
{
    protected $signature = 'branding:status';

    protected $description = 'Show whether the Kings logo file is in place and where the pages use it';

    public function handle(): int
    {
        $path = public_path(CollectionMedia::LOGO);
        $logo = CollectionMedia::logo();

        $this->line('Logo file : '.$path);

        if (! $logo) {
            $this->warn('State     : MISSING. The site shows the KE text monogram.');

            return self::FAILURE;
        }

        $this->info('State     : FOUND');
        $this->line('Size      : '.number_format($logo['bytes'] / 1024, 1).' KB');
        $this->line('Pixels    : '.($logo['width'] ?: '?').' x '.($logo['height'] ?: '?'));
        $this->line('Changed   : '.date('d M Y H:i', $logo['version']));
        $this->line('Used url  : '.$logo['url']);
        $this->newLine();

        $this->line('Used on these pages:');
        $this->line('  '.route('home').'  (navbar, homepage emblem, footer)');

        foreach (array_keys(config('fuel_companies.companies')) as $company) {
            $this->line('  '.route('fuel.show', $company).'  (navbar, footer)');
        }

        $this->line('  every other public page  (navbar, mobile menu, footer)');
        $this->newLine();
        $this->comment('If the pages still show an old picture, reload the page once.');

        return self::SUCCESS;
    }
}
