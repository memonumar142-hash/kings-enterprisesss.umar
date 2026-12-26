<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocialPreviewTest extends TestCase
{
    use RefreshDatabase;

    private const TITLE = 'Kings Enterprises | Specialist Customized Tailoring';
    private const DESCRIPTION = 'Kings Enterprises – Professional uniform manufacturing and customized tailoring since 2010. Specializing in petrol pump uniforms, hotel uniforms, school uniforms, corporate uniforms and customized ethnic wear.';
    private const OG_DESCRIPTION = 'Professional uniform manufacturing and customized tailoring since 2010.';
    private const TWITTER_DESCRIPTION = 'Professional uniform manufacturing and customized tailoring.';
    private const IMAGE = 'https://kings-enterprisesss.vercel.app/images/branding/kings-enterprises-social-preview.webp';
    private const ALT = 'Official Kings Enterprises blue and gold promotional banner.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_homepage_has_the_official_social_preview_metadata(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('<title>'.self::TITLE.'</title>', false);
        $response->assertSee('<meta name="description" content="'.self::DESCRIPTION.'">', false);
        $response->assertSee('<link rel="canonical" href="https://kings-enterprisesss.vercel.app/">', false);
        $response->assertSee('<meta property="og:type" content="website">', false);
        $response->assertSee('<meta property="og:title" content="'.self::TITLE.'">', false);
        $response->assertSee('<meta property="og:description" content="'.self::OG_DESCRIPTION.'">', false);
        $response->assertSee('<meta property="og:url" content="https://kings-enterprisesss.vercel.app/">', false);
        $response->assertSee('<meta property="og:image" content="'.self::IMAGE.'">', false);
        $response->assertSee('<meta property="og:image:type" content="image/webp">', false);
        $response->assertSee('<meta property="og:image:width" content="1344">', false);
        $response->assertSee('<meta property="og:image:height" content="756">', false);
        $response->assertSee('<meta property="og:image:alt" content="'.self::ALT.'">', false);
        $response->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
        $response->assertSee('<meta name="twitter:title" content="'.self::TITLE.'">', false);
        $response->assertSee('<meta name="twitter:description" content="'.self::TWITTER_DESCRIPTION.'">', false);
        $response->assertSee('<meta name="twitter:image" content="'.self::IMAGE.'">', false);

        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, 'property="og:image"'));
        $this->assertSame(1, substr_count($html, 'name="twitter:card"'));
        $this->assertStringNotContainsString('assets/branding/kings-logo.png" property="og:image"', $html);
    }

    public function test_homepage_hero_uses_the_official_banner(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('hero hero--official', false);
        $response->assertSee('/images/branding/kings-enterprises-social-preview.webp', false);
        $response->assertDontSee("hero__bg\" style=\"background-image: url('".asset('assets/images/hero-atelier.jpg'), false);
        $response->assertSee('Explore Our Services');
        $response->assertSee('Request a Quote');
        $response->assertSee('id="petrol-pump-uniforms"', false);
    }

    public function test_other_pages_also_use_the_official_banner(): void
    {
        foreach (['/petrol-pump-uniforms', '/contact-us', '/services'] as $path) {
            $response = $this->get($path);
            $response->assertOk();
            $response->assertSee('<meta property="og:image" content="'.self::IMAGE.'">', false);
            $response->assertSee('<meta property="og:image:type" content="image/webp">', false);
            $response->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
            $response->assertDontSee('assets/branding/kings-logo.png" property="og:image"', false);
        }
    }

    public function test_robots_txt_allows_the_preview_image_folder(): void
    {
        $response = $this->get(route('robots'));

        $response->assertOk();
        $response->assertSee('Allow: /');
        $response->assertDontSee('Disallow: /images');
    }

    public function test_the_official_banner_file_is_present_with_the_right_size(): void
    {
        $path = public_path(config('kings.social_preview.image_path'));

        $this->assertFileExists($path);

        $size = getimagesize($path);
        $this->assertNotFalse($size);
        $this->assertSame(1344, $size[0]);
        $this->assertSame(756, $size[1]);
        $this->assertSame(IMAGETYPE_WEBP, $size[2]);
    }
}
