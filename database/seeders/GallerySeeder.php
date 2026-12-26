<?php

namespace Database\Seeders;

use App\Models\GalleryItem;
use Illuminate\Database\Seeder;

class GallerySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['Complete school uniform set', 'Blazer, shirt, tie and trousers prepared as one set.', 'School Uniforms', 'assets/images/school-setup.jpg'],
            ['School blazer detail', 'Gold-tone buttons with a clean, structured finish.', 'School Uniforms', 'assets/images/blazer-detail.jpg'],
            ['School uniform essentials', 'Folded blazer, shirt and tie ready for collection.', 'School Uniforms', 'assets/images/school-uniform.jpg'],
            ['Corporate staff uniform', 'Office shirts and formal trousers on the rail.', 'Corporate Uniforms', 'assets/images/corporate-uniform.jpg'],
            ['Fabric selection', 'Fabric swatches for staff uniform programmes.', 'Corporate Uniforms', 'assets/images/fabric-swatches.jpg'],
            ['Hotel concierge detail', 'A waistcoat with gold buttons and braided trim.', 'Hotel Uniforms', 'assets/images/hotel-uniform.jpg'],
            ['Kitchen uniform', 'Chef whites with navy trim and a folded apron.', 'Hotel Uniforms', 'assets/images/chef-uniform.jpg'],
            ['Hospital uniform set', 'Doctor coat and navy scrubs prepared for staff.', 'Hospital Uniforms', 'assets/images/hospital-uniform.jpg'],
            ['Nursing uniform', 'A folded nurse uniform set with a stethoscope.', 'Hospital Uniforms', 'assets/images/nurse-uniform.jpg'],
            ['Bespoke suit lapel', 'Hand-finished pick stitching and a silk pocket square.', 'Custom Suits & Ethnic Wear', 'assets/images/bespoke-suit.jpg'],
            ['Suit rail', 'Navy and charcoal suits ready for fitting.', 'Custom Suits & Ethnic Wear', 'assets/images/suit-rail.jpg'],
            ['Measurement in progress', 'Taking measurements for a fitted jacket.', 'Tailoring Work', 'assets/images/measuring.jpg'],
            ['Our workroom', 'Cutting table, fabric and tools in the workshop.', 'Tailoring Work', 'assets/images/atelier-workshop.jpg'],
            ['The atelier', 'A finished jacket on the stand, ready for fitting.', 'Tailoring Work', 'assets/images/hero-atelier.jpg'],
        ];

        foreach ($items as $index => $item) {
            GalleryItem::updateOrCreate(
                ['title' => $item[0]],
                [
                    'caption' => $item[1],
                    'category' => $item[2],
                    'image_path' => $item[3],
                    'sort_order' => $index + 1,
                    'is_published' => true,
                ]
            );
        }
    }
}
