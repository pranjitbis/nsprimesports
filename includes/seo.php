<?php
/**
 * NS Prime Sports - SEO & GEO (Generative Engine Optimization) Helper Library
 * Provides Schema.org JSON-LD builders, Canonical URL resolution, and live sitemap.xml / llms.txt generation.
 */

if (!function_exists('getSeoBaseUrl')) {
    function getSeoBaseUrl(): string {
        if (function_exists('getLiveSiteUrl')) {
            return rtrim(getLiveSiteUrl(), '/');
        }
        return 'https://nsprimesports.in';
    }
}

if (!function_exists('getCurrentCanonicalUrl')) {
    function getCurrentCanonicalUrl(): string {
        $script = basename($_SERVER['PHP_SELF'] ?? 'index.php');
        $base = getSeoBaseUrl();

        if ($script === 'index.php') {
            return $base . '/';
        }
        if ($script === 'product-details.php' && !empty($_GET['id'])) {
            return $base . '/product-details.php?id=' . (int)$_GET['id'];
        }
        if ($script === 'products.php') {
            if (!empty($_GET['category'])) {
                return $base . '/products.php?category=' . urlencode(trim($_GET['category']));
            }
            if (isset($_GET['featured']) && (int)$_GET['featured'] === 1) {
                return $base . '/products.php?featured=1';
            }
            return $base . '/products.php';
        }
        return $base . '/' . $script;
    }
}

if (!function_exists('getCurrentLiveRequestUrl')) {
    /**
     * Resolve actual runtime request URL (matches Vercel preview domain or live .in domain when shared on WhatsApp).
     */
    function getCurrentLiveRequestUrl(): string {
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ||
                    (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
                    ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host === '') {
            return getCurrentCanonicalUrl();
        }
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        return $protocol . $host . $uri;
    }
}

if (!function_exists('buildOrganizationSchema')) {
    function buildOrganizationSchema(): array {
        $base = getSeoBaseUrl();
        $siteName = getSetting('site_name', 'NS Prime Sports');
        $phone = getSetting('contact_phone', '+91 9899872515 | +91 7678331905');
        $email = getSetting('contact_email', 'support@nsprimesports.in');
        $logoUrl = getBrandLogoUrl();

        return [
            '@context' => 'https://schema.org',
            '@type' => 'SportingGoodsStore',
            'name' => $siteName,
            'legalName' => 'NS Prime Sports Pvt. Ltd.',
            'url' => $base . '/',
            'logo' => $logoUrl,
            'image' => $logoUrl,
            'founder' => [
                ['@type' => 'Person', 'name' => getSetting('founder_name', 'Sagar Gupta')],
                ['@type' => 'Person', 'name' => getSetting('cofounder_name', 'Neha Gupta')]
            ],
            'description' => 'NS Prime Sports Pvt. Ltd. is a cricket equipment manufacturer and sports accessories wholesaler based in Madhuban Bapudham, Ghaziabad, Uttar Pradesh. Founded by Sagar Gupta, offering both offline retail/wholesale in Ghaziabad and online ordering across India and internationally.',
            'telephone' => $phone,
            'email' => $email,
            'vatID' => '09AIZPG1519P2ZF',
            'priceRange' => '₹199 - ₹25,000',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => 'F9/2, Near EWS Flats, Madhuban Bapudham, Govindpuram Opposite Cut, Matiyala',
                'addressLocality' => 'Ghaziabad',
                'addressRegion' => 'Uttar Pradesh',
                'postalCode' => '201002',
                'addressCountry' => 'IN'
            ],
            'openingHoursSpecification' => [
                [
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => ['Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                    'opens' => '11:00',
                    'closes' => '19:30'
                ]
            ]
        ];
    }
}

if (!function_exists('buildWebsiteSchema')) {
    function buildWebsiteSchema(): array {
        $base = getSeoBaseUrl();
        $siteName = getSetting('site_name', 'NS Prime Sports');

        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $siteName,
            'url' => $base . '/',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $base . '/products.php?search={search_term_string}',
                'query-input' => 'required name=search_term_string'
            ]
        ];
    }
}

if (!function_exists('buildBreadcrumbSchema')) {
    function buildBreadcrumbSchema(array $items): array {
        $list = [];
        $pos = 1;
        foreach ($items as $item) {
            $entry = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'name' => (string)$item['name']
            ];
            if (!empty($item['url'])) {
                $entry['item'] = (string)$item['url'];
            }
            $list[] = $entry;
        }
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list
        ];
    }
}

if (!function_exists('buildFaqSchema')) {
    function buildFaqSchema(array $faqs): array {
        $entities = [];
        foreach ($faqs as $f) {
            $entities[] = [
                '@type' => 'Question',
                'name' => (string)$f['q'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => (string)$f['a']
                ]
            ];
        }
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities
        ];
    }
}

if (!function_exists('regenerateSeoAssets')) {
    /**
     * Dynamically generates sitemap.xml and llms.txt from live database categories & products
     */
    function regenerateSeoAssets(?string $originOverride = null): array {
        $db = getDB();
        $rootDir = realpath(__DIR__ . '/..');
        $base = $originOverride ? rtrim($originOverride, '/') : getSeoBaseUrl();
        $today = date('Y-m-d');

        // Fetch active categories and products
        $cats = $db->query("
            SELECT c.id, c.name, c.slug, COUNT(p.id) as prod_count,
                   MIN(p.sale_price) as min_price, MAX(p.sale_price) as max_price
            FROM categories c
            LEFT JOIN products p ON c.id = p.category_id AND p.status = 'active'
            WHERE c.status = 'active'
            GROUP BY c.id
            ORDER BY c.display_order ASC, c.name ASC
        ")->fetchAll();

        $prods = $db->query("
            SELECT p.id, p.name, p.sku, p.sale_price, p.regular_price, p.short_description, p.stock_quantity, p.updated_at, c.name as category_name
            FROM products p
            JOIN categories c ON p.category_id = c.id
            WHERE p.status = 'active'
            ORDER BY p.featured DESC, p.id DESC
        ")->fetchAll();

        // 1. Build sitemap.xml
        $urls = [
            ['loc' => $base . '/', 'lastmod' => $today, 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => $base . '/products.php', 'lastmod' => $today, 'changefreq' => 'daily', 'priority' => '0.9'],
            ['loc' => $base . '/about.php', 'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => $base . '/contact.php', 'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => $base . '/privacy.php', 'lastmod' => $today, 'changefreq' => 'yearly', 'priority' => '0.4'],
            ['loc' => $base . '/track-order.php', 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '0.6'],
        ];

        foreach ($cats as $c) {
            $urls[] = [
                'loc' => $base . '/products.php?category=' . urlencode($c['slug']),
                'lastmod' => $today,
                'changefreq' => 'weekly',
                'priority' => '0.8'
            ];
        }

        foreach ($prods as $p) {
            $lm = !empty($p['updated_at']) ? date('Y-m-d', strtotime($p['updated_at'])) : $today;
            $urls[] = [
                'loc' => $base . '/product-details.php?id=' . (int)$p['id'],
                'lastmod' => $lm,
                'changefreq' => 'weekly',
                'priority' => '0.8'
            ];
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
            $xml .= "    <lastmod>" . $u['lastmod'] . "</lastmod>\n";
            $xml .= "    <changefreq>" . $u['changefreq'] . "</changefreq>\n";
            $xml .= "    <priority>" . $u['priority'] . "</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>\n";

        $sitemapPath = $rootDir . '/sitemap.xml';
        @file_put_contents($sitemapPath, $xml, LOCK_EX);

        // 2. Build llms.txt (llmstxt.org standard)
        $siteName = getSetting('site_name', 'NS Prime Sports');
        $email = getSetting('contact_email', 'support@nsprimesports.in');
        $phone = getSetting('contact_phone', '+91 9899872515');
        $freeShip = getSetting('free_shipping_threshold', '1999');

        $llms = "# {$siteName}\n\n";
        $llms .= "> NS Prime Sports is a cricket equipment manufacturer and sports accessories wholesaler based in Madhuban Bapudham, Ghaziabad, Uttar Pradesh (GSTIN: 09AIZPG1519P2ZF).\n\n";
        $llms .= "Founded by Sagar Gupta alongside Co-Founder Neha Gupta, {$siteName} offers offline retail and wholesale in Ghaziabad as well as online ordering across India and internationally. Orders include optional bat knocking/oiling, AWB shipment tracking via ShipMarket Express, and free Pan-India delivery above INR {$freeShip}.\n\n";

        $llms .= "## Key Pages\n\n";
        $llms .= "- [Home]({$base}/): Storefront featuring tournament-grade cricket bats, protective gear, buying comparison guide, and FAQs.\n";
        $llms .= "- [All Sports Equipment]({$base}/products.php): Full searchable and filterable catalog of cricket bats, pads, gloves, helmets, balls, and accessories.\n";
        $llms .= "- [About Us]({$base}/about.php): Brand craftsmanship story, Ghaziabad warehouse details, GST compliance, and authenticity guarantees.\n";
        $llms .= "- [Contact Us]({$base}/contact.php): Direct customer support form, phone helplines, and registered office address.\n";
        $llms .= "- [Track Consignment]({$base}/track-order.php): Real-time 5-stage order and AWB shipment tracker powered by ShipMarket Logistics.\n";
        $llms .= "- [Privacy Policy]({$base}/privacy.php): Data protection, cookie preferences, and customer privacy rights.\n\n";

        $llms .= "## Product Departments\n\n";
        foreach ($cats as $c) {
            $range = ((int)$c['prod_count'] > 0 && $c['min_price'] !== null)
                ? " ({$c['prod_count']} items, INR " . number_format((float)$c['min_price'], 0) . " - INR " . number_format((float)$c['max_price'], 0) . ")"
                : "";
            $llms .= "- [{$c['name']}]({$base}/products.php?category=" . urlencode($c['slug']) . "): Authentic {$c['name']}{$range}.\n";
        }
        $llms .= "\n";

        $llms .= "## Featured & Popular Products\n\n";
        foreach (array_slice($prods, 0, 12) as $p) {
            $desc = trim(preg_replace('/\s+/', ' ', strip_tags((string)($p['short_description'] ?? ''))));
            if (strlen($desc) > 120) $desc = substr($desc, 0, 117) . '...';
            $stockLabel = ((int)$p['stock_quantity'] > 0) ? 'In Stock' : 'Out of Stock';
            $llms .= "- [{$p['name']}]({$base}/product-details.php?id=" . (int)$p['id'] . "): {$p['category_name']} | SKU {$p['sku']} | INR " . number_format((float)$p['sale_price'], 2) . " ({$stockLabel})" . ($desc ? " — {$desc}" : "") . "\n";
        }
        $llms .= "\n";

        $llms .= "## Contact & Location\n\n";
        $llms .= "- Founder: Sagar Gupta | Co-Founder: Neha Gupta\n";
        $llms .= "- Email: {$email}\n";
        $llms .= "- Phone: +91 9899872515 | +91 7678331905\n";
        $llms .= "- Location: F9/2, Near EWS Flats, Madhuban Bapudham, Govindpuram Opposite Cut, Matiyala, Ghaziabad, Uttar Pradesh 201002, India\n";
        $llms .= "- GSTIN: 09AIZPG1519P2ZF\n";
        $llms .= "- Service Area: Offline Retail/Wholesale (Ghaziabad) + Online Ordering Across India & International\n";
        $llms .= "- Last Updated: {$today}\n";

        $llmsPath = $rootDir . '/llms.txt';
        @file_put_contents($llmsPath, $llms, LOCK_EX);

        // 3. Keep robots.txt Sitemap URL synced with live domain
        $robotsPath = $rootDir . '/robots.txt';
        if (is_file($robotsPath)) {
            $robotsContent = @file_get_contents($robotsPath);
            if ($robotsContent !== false) {
                $updatedRobots = preg_replace('/^Sitemap:\s*.*$/mi', 'Sitemap: ' . $base . '/sitemap.xml', $robotsContent);
                if ($updatedRobots !== null) {
                    @file_put_contents($robotsPath, $updatedRobots, LOCK_EX);
                }
            }
        }

        return [
            'sitemap_count' => count($urls),
            'products_count' => count($prods),
            'categories_count' => count($cats)
        ];
    }
}
