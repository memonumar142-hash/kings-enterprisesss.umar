<?php

namespace Tests\Feature;

use App\Support\CollectionMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandAndHpclPresentationTest extends TestCase
{
    use RefreshDatabase;

    /** A 1x1 PNG used as a stand-in file for the brand and model pictures. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private array $temporary = [];

    /** Live folders and files set aside while a test runs. */
    private array $setAside = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // The shop owner's own pictures must not change the test result, and
        // the tests must never delete them. Move them aside for the test.
        $this->setAside(public_path(CollectionMedia::LOGO));

        foreach (['hpcl', 'bpcl', 'indianoil'] as $company) {
            foreach (['model', 'winter'] as $set) {
                $this->setAside(public_path('assets/collections/'.strtoupper($company).'/'.$set));
            }
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->temporary as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }

        $this->temporary = [];

        // Put the owner's own files back exactly as they were.
        foreach (array_reverse($this->setAside) as [$original, $backup]) {
            if (is_dir($original)) {
                foreach (glob($original.'/*') ?: [] as $left) {
                    is_dir($left) ? @rmdir($left) : @unlink($left);
                }
                @rmdir($original);
            } elseif (is_file($original)) {
                @unlink($original);
            }

            if (is_dir($backup)) {
                @rename($backup, $original);
            } elseif (is_file($backup)) {
                @mkdir(dirname($original), 0755, true);
                @rename($backup, $original);
            }
        }

        $this->setAside = [];

        parent::tearDown();
    }

    /** Move a real file or folder out of the way and leave an empty folder behind. */
    private function setAside(string $path): void
    {
        $backup = $path.'__set_aside';

        if (is_dir($path)) {
            @rename($path, $backup);
            @mkdir($path, 0755, true);
            $this->setAside[] = [$path, $backup];
        } elseif (is_file($path)) {
            @mkdir(dirname($path), 0755, true);
            @rename($path, $backup);
            $this->setAside[] = [$path, $backup];
        }
    }

    private function makeFile(string $relative): string
    {
        $path = public_path($relative);
        @mkdir(dirname($path), 0755, true);
        file_put_contents($path, base64_decode(self::PNG));
        $this->temporary[] = $path;

        return $path;
    }

    public function test_hpcl_page_shows_the_collection_description_above_the_catalogue(): void
    {
        $response = $this->get(route('fuel.show', 'hpcl'));

        $response->assertOk();
        $response->assertSee('HPCL Corporate Uniform Collection by Kings Enterprises');

        $html = $response->getContent();
        $introPosition = strpos($html, 'HPCL Corporate Uniform Collection');
        $cataloguePosition = strpos($html, 'fuel-toolbar');

        $this->assertNotFalse($introPosition);
        $this->assertNotFalse($cataloguePosition);
        $this->assertLessThan($cataloguePosition, $introPosition, 'The description must sit above the product gallery.');
    }

    public function test_other_company_pages_do_not_show_the_hpcl_description(): void
    {
        foreach (['bpcl', 'indianoil'] as $slug) {
            $this->get(route('fuel.show', $slug))
                ->assertOk()
                ->assertDontSee('HPCL Corporate Uniform Collection');
        }
    }

    public function test_the_description_does_not_claim_an_official_hpcl_endorsement(): void
    {
        $html = $this->get(route('fuel.show', 'hpcl'))->getContent();

        foreach (['authorised supplier', 'authorized supplier', 'approved by HPCL', 'official uniform partner'] as $claim) {
            $this->assertStringNotContainsStringIgnoringCase($claim, $html);
        }
    }

    public function test_no_model_photograph_file_means_no_photograph_is_shown(): void
    {
        $this->assertSame([], CollectionMedia::modelPhotos('hpcl'));

        $this->get(route('fuel.show', 'hpcl'))
            ->assertOk()
            ->assertDontSee('model-showcase__main', false);
    }

    public function test_a_model_photograph_in_the_hpcl_folder_is_shown_with_a_larger_preview(): void
    {
        $this->makeFile('assets/collections/HPCL/model/model-01.png');

        $photos = CollectionMedia::modelPhotos('hpcl');
        $this->assertCount(1, $photos);
        $this->assertSame(asset('assets/collections/HPCL/model/model-01.png'), $photos[0]['url']);

        $response = $this->get(route('fuel.show', 'hpcl'));

        $response->assertOk();
        $response->assertSee('assets/collections/HPCL/model/model-01.png', false);
        $response->assertSee('data-lightbox', false);
        $response->assertSee('View larger image');
        $response->assertSee('id="lightbox"', false);
    }

    public function test_the_photograph_folder_is_kept_per_company(): void
    {
        $this->makeFile('assets/collections/HPCL/model/model-01.png');
        $this->makeFile('assets/collections/BPCL/model/model-01.png');

        $this->assertCount(1, CollectionMedia::modelPhotos('hpcl'));
        $this->assertCount(1, CollectionMedia::modelPhotos('bpcl'));
        $this->assertCount(0, CollectionMedia::modelPhotos('indianoil'));

        $this->get(route('fuel.show', 'bpcl'))
            ->assertOk()
            ->assertDontSee('assets/collections/HPCL', false);
    }

    public function test_hpcl_winter_photographs_appear_in_their_own_section(): void
    {
        $this->makeFile('assets/collections/HPCL/winter/winter-01.png');

        $response = $this->get(route('fuel.show', 'hpcl'));

        $response->assertOk();
        $response->assertSee('id="winter-collection"', false);
        $response->assertSee('assets/collections/HPCL/winter/winter-01.png', false);
        $response->assertSee('Winter wear for HPCL teams');
        $response->assertSee('View larger');
    }

    public function test_the_winter_section_is_hidden_when_the_folder_is_empty(): void
    {
        $this->get(route('fuel.show', 'hpcl'))
            ->assertOk()
            ->assertDontSee('id="winter-collection"', false);
    }

    public function test_winter_photographs_never_show_under_another_company(): void
    {
        $this->makeFile('assets/collections/HPCL/winter/winter-01.png');

        $this->get(route('fuel.show', 'bpcl'))
            ->assertOk()
            ->assertDontSee('assets/collections/HPCL', false);

        $this->get(route('fuel.show', 'indianoil'))
            ->assertOk()
            ->assertDontSee('assets/collections/HPCL', false);
    }

    public function test_the_logo_file_replaces_the_monogram_in_the_header_and_footer(): void
    {
        $this->makeFile(CollectionMedia::LOGO);

        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertSee('assets/branding/kings-logo.png', false);
        $response->assertSee('brand__logo', false);
        $response->assertSee('home-emblem', false);

        $this->get(route('fuel.show', 'hpcl'))
            ->assertOk()
            ->assertSee('assets/branding/kings-logo.png', false);
    }

    public function test_the_logo_keeps_its_own_proportions_and_gets_a_version_stamp(): void
    {
        $path = $this->makeFile(CollectionMedia::LOGO);

        $logo = CollectionMedia::logo();

        $this->assertNotNull($logo);
        $this->assertSame(1, $logo['width']);
        $this->assertSame(1, $logo['height']);
        $this->assertStringContainsString('?v='.(int) filemtime($path), $logo['url']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('width="1" height="1"', false);
    }

    public function test_the_branding_command_reports_the_logo(): void
    {
        $this->artisan('branding:status')->assertFailed();

        $this->makeFile(CollectionMedia::LOGO);

        $this->artisan('branding:status')
            ->expectsOutputToContain('FOUND')
            ->assertSuccessful();
    }

    public function test_without_the_logo_file_the_text_monogram_is_used(): void
    {
        $this->assertNull(CollectionMedia::logoUrl());

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('brand__monogram', false)
            ->assertDontSee('brand__logo', false);
    }
}
