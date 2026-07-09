<?php
/**
 * includes/data.php
 * Simulated data layer (stand-in for MySQL) for the Moving Medicine
 * pharmacy landing page. In a production build these arrays would be
 * replaced with PDO queries against a `products` / `categories` table.
 */

function get_categories(): array {
    return [
        ['name' => 'Otc Dals',        'icon' => 'fa-pills'],
        ['name' => 'Ayush',           'icon' => 'fa-leaf'],
        ['name' => 'Covid Essentials','icon' => 'fa-shield-virus'],
        ['name' => 'Devices',         'icon' => 'fa-stethoscope'],
        ['name' => 'Diabetes',        'icon' => 'fa-syringe'],
        ['name' => 'Eyewear',         'icon' => 'fa-glasses'],
        ['name' => 'Fitness',         'icon' => 'fa-dumbbell'],
    ];
}

function get_products(): array {
    return [
        [
            'id'        => 1,
            'name'      => 'Water pik irrigador dental',
            'category'  => 'Personal Care, Sexual Wellness',
            'rating'    => 3,
            'price'     => 165.45,
            'old_price' => null,
            'badge'     => null,
            'icon'      => 'fa-shower',
        ],
        [
            'id'        => 2,
            'name'      => 'Waterpik WP-100 Dental Care',
            'category'  => 'Covid Essentials, Devices, Health Conditions',
            'rating'    => 4,
            'price'     => 82.00,
            'old_price' => 118.67,
            'badge'     => '-5% OFF',
            'icon'      => 'fa-tooth',
        ],
        [
            'id'        => 3,
            'name'      => 'Siro Lorastad SP',
            'category'  => 'Personal Care, Sexual Wellness',
            'rating'    => 3,
            'price'     => 140.89,
            'old_price' => null,
            'badge'     => null,
            'icon'      => 'fa-prescription-bottle',
        ],
        [
            'id'        => 4,
            'name'      => 'Organika Salmon Collagen',
            'category'  => 'Diabetes, Fitness, Health Conditions',
            'rating'    => 4,
            'price'     => 74.00,
            'old_price' => 124.68,
            'badge'     => '-40% OFF',
            'icon'      => 'fa-capsules',
        ],
    ];
}

function render_stars(int $rating): string {
    $out = '';
    for ($i = 1; $i <= 5; $i++) {
        $out .= $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
    }
    return $out;
}
